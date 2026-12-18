<?php

use App\Mail\FeedbackReceived;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(function () {
    config([
        'services.supabase.url' => 'https://project.supabase.test',
        'services.supabase.key' => 'publishable-key',
    ]);

    Http::preventStrayRequests();
    Http::fake(['project.supabase.test/rest/v1/feedback' => Http::response(status: 201)]);
});

it('shows the feedback form', function () {
    $response = $this->get(route('feedback.create'));

    $response->assertOk()
        ->assertSee('Ada yang ingin')
        ->assertSee('kamu sampaikan?')
        ->assertSee('name="message"', false);
});

it('shows a confirmation when feedback is sent successfully', function () {
    $response = $this->withSession([
        'success' => 'Terima kasih—masukanmu sudah terkirim.',
    ])->get(route('feedback.create'));

    $response->assertOk()
        ->assertSee('BERHASIL DIKIRIM')
        ->assertSee('Terima kasih—masukanmu sudah terkirim.')
        ->assertSee('Terima kasih sudah meluangkan waktu untuk berbagi.');
});

it('emails valid feedback to the person who submitted it', function () {
    Mail::fake();

    $response = $this->post(route('feedback.store'), [
        'name' => 'Ayu Pratama',
        'email' => 'ayu@example.com',
        'category' => 'idea',
        'sentiment' => 'great',
        'message' => 'Saya suka alur yang sederhana ini.',
    ]);

    $response->assertRedirect(route('feedback.create'))
        ->assertSessionHas('success', 'Terima kasih—masukanmu sudah terkirim.');

    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->hasHeader('apikey', 'publishable-key')
        && $request->data() === [
            'name' => 'Ayu Pratama',
            'email' => 'ayu@example.com',
            'category' => 'idea',
            'sentiment' => 'great',
            'message' => 'Saya suka alur yang sederhana ini.',
        ]);

    Mail::assertSent(FeedbackReceived::class, function (FeedbackReceived $mail): bool {
        return $mail->hasTo('ayu@example.com')
            && $mail->feedback['name'] === 'Ayu Pratama';
    });
});

it('still saves feedback when the mail server rejects the email', function () {
    Exceptions::fake();
    Mail::shouldReceive('to->send')->once()->andThrow(new TransportException('550 Sending disabled'));

    $response = $this->post(route('feedback.store'), [
        'name' => 'Ayu Pratama',
        'email' => 'ayu@example.com',
        'category' => 'idea',
        'sentiment' => 'great',
        'message' => 'Saya suka alur yang sederhana ini.',
    ]);

    $response->assertRedirect(route('feedback.create'))
        ->assertSessionHas('success', 'Terima kasih—masukanmu sudah terkirim.');

    Http::assertSentCount(1);

    Exceptions::assertReported(TransportException::class);
});

it('keeps the input and shows an error when Supabase cannot save the feedback', function () {
    Exceptions::fake();
    Mail::fake();
    Http::swap(new Factory);
    Http::fake(['project.supabase.test/*' => Http::response(status: 503)]);

    $response = $this->followingRedirects()
        ->from(route('feedback.create'))
        ->post(route('feedback.store'), [
            'name' => 'Ayu Pratama',
            'email' => 'ayu@example.com',
            'category' => 'idea',
            'sentiment' => 'great',
            'message' => 'Saya suka alur yang sederhana ini.',
        ]);

    $response->assertOk()
        ->assertSee('Masukanmu belum terkirim')
        ->assertSee('Saya suka alur yang sederhana ini.')
        ->assertDontSee('BERHASIL DIKIRIM');

    Mail::assertNothingSent();
    Exceptions::assertReported(RequestException::class);
});

it('uploads an attached image and links it to the feedback', function () {
    Mail::fake();
    Http::fake(['project.supabase.test/storage/v1/object/feedback-images/*' => Http::response(['Key' => 'saved'])]);
    $image = UploadedFile::fake()->create('layar.png', 10, 'image/png');

    $response = $this->post(route('feedback.store'), [
        'name' => 'Ayu Pratama',
        'email' => 'ayu@example.com',
        'category' => 'bug',
        'sentiment' => 'rough',
        'message' => 'Tombol kirim tidak bisa diklik.',
        'image' => $image,
    ]);

    $response->assertRedirect(route('feedback.create'))
        ->assertSessionHas('success');

    [$upload, $insert] = Http::recorded()->map(fn (array $pair): Request => $pair[0])->all();
    $imagePath = $insert->data()['image_path'];

    expect($imagePath)->toMatch('/^[0-9a-f-]{36}\.png$/')
        ->and($upload->url())->toEndWith("/storage/v1/object/feedback-images/{$imagePath}")
        ->and($upload->body())->toBe($image->getContent())
        ->and($upload->hasHeader('Content-Type', 'image/png'))->toBeTrue()
        ->and($upload->hasHeader('apikey', 'publishable-key'))->toBeTrue();
});

it('does not save feedback when the image upload fails', function () {
    Exceptions::fake();
    Mail::fake();
    Http::fake(['project.supabase.test/storage/*' => Http::response(status: 503)]);

    $response = $this->from(route('feedback.create'))
        ->post(route('feedback.store'), [
            'name' => 'Ayu Pratama',
            'email' => 'ayu@example.com',
            'category' => 'bug',
            'sentiment' => 'rough',
            'message' => 'Tombol kirim tidak bisa diklik.',
            'image' => UploadedFile::fake()->create('layar.png', 10, 'image/png'),
        ]);

    $response->assertRedirect(route('feedback.create'))
        ->assertSessionHas('error');

    Http::assertSentCount(1);
    Http::assertNotSent(fn (Request $request): bool => str_contains($request->url(), '/rest/v1/feedback'));
    Mail::assertNothingSent();
});

it('rejects invalid attachments', function (Closure $makeFile, string $message) {
    Mail::fake();

    $response = $this->from(route('feedback.create'))
        ->post(route('feedback.store'), [
            'name' => 'Ayu Pratama',
            'email' => 'ayu@example.com',
            'category' => 'bug',
            'sentiment' => 'rough',
            'message' => 'Tombol kirim tidak bisa diklik.',
            'image' => $makeFile(),
        ]);

    $response->assertRedirect(route('feedback.create'))
        ->assertSessionHasErrors(['image' => $message]);

    Http::assertNothingSent();
    Mail::assertNothingSent();
})->with([
    'not an image' => [fn () => UploadedFile::fake()->create('tugas.pdf', 10, 'application/pdf'), 'File harus berupa gambar JPG, PNG, atau WebP.'],
    'unsupported image type' => [fn () => UploadedFile::fake()->create('animasi.gif', 10, 'image/gif'), 'File harus berupa gambar JPG, PNG, atau WebP.'],
    'larger than 2 MB' => [fn () => UploadedFile::fake()->create('besar.jpg', 2049, 'image/jpeg'), 'Ukuran gambar maksimal 2 MB.'],
]);

it('shows the account pages', function (string $routeName, string $text) {
    $this->get(route($routeName))
        ->assertOk()
        ->assertSee($text)
        ->assertSee('data-supabase-url="https://project.supabase.test"', false);
})->with([
    ['login', 'Belum punya akun?'],
    ['register', 'Sudah punya akun?'],
    ['dashboard', 'Feedback masuk'],
]);

it('does not send incomplete feedback', function () {
    Mail::fake();

    $response = $this->from(route('feedback.create'))
        ->post(route('feedback.store'), []);

    $response->assertRedirect(route('feedback.create'))
        ->assertSessionHasErrors([
            'name' => 'Nama perlu diisi.',
            'email' => 'Email perlu diisi.',
            'category' => 'Pilih jenis masukan terlebih dahulu.',
            'sentiment' => 'Pilih bagaimana pengalamanmu.',
            'message' => 'Ceritakan sedikit tentang masukanmu.',
        ]);

    Http::assertNothingSent();

    Mail::assertNothingSent();
});

it('renders a branded feedback email layout', function () {
    $mail = new FeedbackReceived([
        'name' => 'Ayu Pratama',
        'email' => 'ayu@example.com',
        'category' => 'idea',
        'sentiment' => 'great',
        'message' => 'Saya suka alur yang sederhana ini.',
    ]);

    $html = $mail->render();

    expect($html)
        ->toContain('FORM FEEDBACK')
        ->toContain('Masukan baru masuk')
        ->toContain('.email-hero')
        ->toContain('background-color: #193b34')
        ->toContain('Email untuk dibalas')
        ->toContain('Ide fitur')
        ->toContain('Cerita');
});

it('escapes user supplied content in the feedback email', function () {
    $mail = new FeedbackReceived([
        'name' => '<script>alert(1)</script>',
        'email' => 'ayu@example.com',
        'category' => 'question',
        'sentiment' => 'okay',
        'message' => '<img src=x onerror=alert(1)>',
    ]);

    $html = $mail->render();

    expect($html)
        ->toContain('&lt;script&gt;')
        ->toContain('&lt;img')
        ->not->toContain('<script>alert(1)</script>')
        ->not->toContain('<img src=x onerror=alert(1)>');
});
