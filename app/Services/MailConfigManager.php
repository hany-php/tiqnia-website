<?php

declare(strict_types=1);

namespace App\Services;

use App\Settings\NotificationSettings;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;
use Throwable;

final class MailConfigManager
{
    /**
     * Applies admin-managed SMTP settings to Laravel's runtime mail configuration
     * when SMTP is enabled. Leaves `.env` / `config/mail.php` untouched otherwise.
     */
    public function apply(?NotificationSettings $settings = null): bool
    {
        try {
            $settings ??= app(NotificationSettings::class);
        } catch (Throwable) {
            return false;
        }

        $host = trim($settings->smtp_host);

        if (! $settings->smtp_enabled || $host === '') {
            return false;
        }

        $encryption = strtolower(trim($settings->smtp_encryption));
        $scheme = $encryption === 'ssl' ? 'smtps' : 'smtp';
        $port = $settings->smtp_port > 0 ? $settings->smtp_port : ($encryption === 'ssl' ? 465 : 587);
        $username = trim($settings->smtp_username);

        $existingSmtp = config('mail.mailers.smtp', []);
        $smtpConfig = is_array($existingSmtp) ? $existingSmtp : [];

        $smtpConfig['transport'] = 'smtp';
        $smtpConfig['scheme'] = $scheme;
        $smtpConfig['url'] = null;
        $smtpConfig['host'] = $host;
        $smtpConfig['port'] = $port;
        $smtpConfig['username'] = $username !== '' ? $username : null;
        $smtpConfig['password'] = $settings->smtp_password !== '' ? $settings->smtp_password : null;
        $smtpConfig['timeout'] = 15;

        if ($encryption === 'none') {
            $smtpConfig['auto_tls'] = false;
        } else {
            unset($smtpConfig['auto_tls']);
        }

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp' => $smtpConfig,
        ]);

        $fromAddress = trim($settings->mail_from_address);

        if ($fromAddress === '' && $username !== '' && filter_var($username, FILTER_VALIDATE_EMAIL) !== false) {
            $fromAddress = $username;
        }

        if ($fromAddress !== '' && filter_var($fromAddress, FILTER_VALIDATE_EMAIL) !== false) {
            config(['mail.from.address' => $fromAddress]);
        }

        $fromName = trim($settings->mail_from_name);

        if ($fromName !== '') {
            config(['mail.from.name' => $fromName]);
        }

        if (app()->resolved('mail.manager') && ! (Mail::getFacadeRoot() instanceof MailFake)) {
            Mail::purge('smtp');
        }

        return true;
    }
}
