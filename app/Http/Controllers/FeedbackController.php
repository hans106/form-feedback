<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeedbackRequest;
use App\Mail\FeedbackReceived;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class FeedbackController extends Controller
{
    public function create(): View
    {
        return view('welcome');
    }

    public function store(StoreFeedbackRequest $request): RedirectResponse
    {
        $feedback = $request->safe()->only([
            'name',
            'email',
            'category',
            'sentiment',
            'message',
        ]);

        try {
            $image = $request->file('image');
            $imagePath = $image ? ['image_path' => $this->uploadImage($image)] : [];

            $this->supabase()
                ->withHeader('Prefer', 'return=minimal')
                ->post('/rest/v1/feedback', [...$feedback, ...$imagePath])
                ->throw();
        } catch (ConnectionException|RequestException $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with('error', 'Masukanmu belum terkirim karena server sedang bermasalah. Coba lagi sebentar, ya.');
        }

        // Feedback sudah tersimpan, jadi email yang gagal cukup dicatat di log.
        try {
            Mail::to($feedback['email'])
                ->send(new FeedbackReceived($feedback));
        } catch (TransportExceptionInterface $exception) {
            report($exception);
        }

        return to_route('feedback.create')->with('success', 'Terima kasih—masukanmu sudah terkirim.');
    }

    private function uploadImage(UploadedFile $image): string
    {
        $path = Str::uuid().'.'.$image->extension();

        $this->supabase()
            ->withBody($image->getContent(), $image->getMimeType())
            ->post("/storage/v1/object/feedback-images/{$path}")
            ->throw();

        return $path;
    }

    private function supabase(): PendingRequest
    {
        return Http::baseUrl(config('services.supabase.url'))
            ->withHeader('apikey', config('services.supabase.key'))
            ->connectTimeout(3)
            ->timeout(10);
    }
}
