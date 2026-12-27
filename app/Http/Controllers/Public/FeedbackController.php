<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Mail\FeedbackMail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Throwable;

class FeedbackController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $feedback = $request->validate([
            'name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'email', 'max:254'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ], attributes: [
            'name' => __('Name'),
            'email' => __('Email'),
            'message' => __('Message'),
        ]);

        $unavailable = response()->json([
            'message' => __('We could not send your feedback. Please try again later.'),
        ], 503);

        // Only bots fill the hidden honeypot field.
        // The log mailer accepts messages without delivering them.
        if ($request->filled('contact_reference') || config('mail.default') === 'log') {
            return $unavailable;
        }

        try {
            Mail::to(config('wishly.support_email'))->send(new FeedbackMail($feedback));
        } catch (Throwable $exception) {
            report($exception);

            return $unavailable;
        }

        return response()->json(['message' => __('Thank you! Your feedback has been sent.')]);
    }
}
