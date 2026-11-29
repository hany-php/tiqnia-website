<?php

declare(strict_types=1);

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class NotificationSettings extends Settings
{
    public string $recipient_email;

    /** @var list<string> */
    public array $cc_emails;

    public string $email_subject_prefix;

    public bool $send_auto_reply;

    public string $auto_reply_subject_ar;

    public string $auto_reply_subject_en;

    public string $auto_reply_body_ar;

    public string $auto_reply_body_en;

    public bool $smtp_enabled;

    public string $smtp_host;

    public int $smtp_port;

    public string $smtp_encryption;

    public string $smtp_username;

    public string $smtp_password;

    public string $mail_from_address;

    public string $mail_from_name;

    public static function group(): string
    {
        return 'notifications';
    }

    /**
     * @return list<string>
     */
    public static function encrypted(): array
    {
        return [
            'smtp_password',
        ];
    }
}
