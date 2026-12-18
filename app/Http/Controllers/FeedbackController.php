<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeedbackRequest;
use App\Mail\FeedbackReceived;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;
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

        $feedbackCreate = Feedback::create($feedback);

        // Feedback sudah tersimpan, jadi email yang gagal cukup dicatat di log.
        try {
            Mail::to($feedbackCreate->email)
                ->send(new FeedbackReceived($feedback));
        } catch (TransportExceptionInterface $exception) {
            report($exception);
        }

        return to_route('feedback.create')->with('success', 'Terima kasih—masukanmu sudah terkirim.');
    }
}
