<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Analytics\PrivacyFirstTracker;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

final class AnalyticsEventController extends Controller
{
    public function store(Request $request, PrivacyFirstTracker $tracker): Response
    {
        $originHeader = trim((string) ($request->headers->get('origin') ?? $request->headers->get('referer') ?? ''));
        if ($originHeader !== '') {
            $originHost = strtolower((string) parse_url($originHeader, PHP_URL_HOST));
            $appHost = strtolower((string) $request->getHost());
            if ($originHost !== '' && $originHost !== $appHost) {
                return response()->noContent(403);
            }
        }

        $validated = $request->validate([
            'event_name' => ['required', 'string', Rule::in(PrivacyFirstTracker::ALLOWED_EVENTS)],
            'locale' => ['nullable', 'string', Rule::in(['ar', 'en'])],
        ]);

        $tracker->recordConversionEvent(
            $request,
            (string) $validated['event_name'],
            (string) ($validated['locale'] ?? 'ar'),
        );

        return response()->noContent();
    }
}
