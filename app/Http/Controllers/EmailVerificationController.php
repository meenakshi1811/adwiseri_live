<?php

namespace App\Http\Controllers;

use App\Services\EmailVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** "✴ Verify" on the profile and the 7-day reminder: email a code, then check it. */
class EmailVerificationController extends Controller
{
    public function send(Request $request, EmailVerificationService $service): JsonResponse
    {
        [$result, $wait] = $service->sendCode($request->user());

        return match ($result) {
            EmailVerificationService::SENT => response()->json([
                'ok' => true,
                'message' => 'We have sent a 6-digit code to ' . $request->user()->email . '. It is valid for '
                    . EmailVerificationService::CODE_TTL_MINUTES . ' minutes.',
            ]),
            EmailVerificationService::ALREADY => response()->json(['ok' => true, 'verified' => true, 'message' => 'Your email is already verified.']),
            EmailVerificationService::COOLDOWN => response()->json([
                'ok' => true,
                'message' => 'A code was sent a moment ago. You can request a new one in ' . $wait . ' seconds.',
            ]),
            // Nothing is held back after a failure (no cooldown is set), so the user can retry at once.
            default => response()->json([
                'ok' => false,
                'retry' => true,
                'message' => 'We could not send the code to ' . $request->user()->email . '. Please press Try Again.',
            ], 503),
        };
    }

    public function confirm(Request $request, EmailVerificationService $service): JsonResponse
    {
        $request->validate(['code' => 'required|string|max:12']);

        $result = $service->confirm($request->user(), (string) $request->input('code'));

        return match ($result) {
            EmailVerificationService::OK, EmailVerificationService::ALREADY => response()->json([
                'ok' => true,
                'message' => 'Thank you! Your email address is verified.',
            ]),
            EmailVerificationService::WRONG => response()->json(['ok' => false, 'message' => 'That code is not correct. Please check the email and try again.'], 422),
            EmailVerificationService::TOO_MANY => response()->json(['ok' => false, 'restart' => true, 'message' => 'Too many incorrect attempts. Please request a new code.'], 422),
            default => response()->json(['ok' => false, 'restart' => true, 'message' => 'This code has expired. Please request a new one.'], 422),
        };
    }
}
