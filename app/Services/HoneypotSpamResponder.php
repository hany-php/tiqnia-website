<?php

declare(strict_types=1);

namespace App\Services;

use Closure;
use Illuminate\Http\Request;
use Spatie\Honeypot\SpamResponder\SpamResponder;
use Symfony\Component\HttpFoundation\Response;

final class HoneypotSpamResponder implements SpamResponder
{
    public function respond(Request $request, Closure $next): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('ui.contact_spam_rejected'),
            ], 422);
        }

        return redirect()
            ->back()
            ->withErrors(['contact_form' => __('ui.contact_spam_rejected')])
            ->withInput();
    }
}
