<?php

declare(strict_types=1);

use App\Services\HoneypotSpamResponder;
use Spatie\Honeypot\SpamProtection;

return [
    'enabled' => (bool) env('HONEYPOT_ENABLED', true),

    'name_field_name' => (string) env('HONEYPOT_NAME', 'company_website'),

    'randomize_name_field_name' => (bool) env('HONEYPOT_RANDOMIZE', true),

    'valid_from_timestamp' => (bool) env('HONEYPOT_VALID_FROM_TIMESTAMP', true),

    'valid_from_field_name' => (string) env('HONEYPOT_VALID_FROM', 'valid_from'),

    'amount_of_seconds' => (int) env('HONEYPOT_SECONDS', 3),

    'respond_to_spam_with' => HoneypotSpamResponder::class,

    'honeypot_fields_required_for_all_forms' => true,

    'spam_protection' => SpamProtection::class,

    'with_csp' => (bool) env('HONEYPOT_WITH_CSP', false),
];
