<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\InquiryStatus;
use App\Mail\InquiryAutoReplyMail;
use App\Mail\InquiryNotificationMail;
use App\Models\Inquiry;
use App\Models\Service;
use App\Settings\NotificationSettings;
use App\Support\SafeLogContext;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class InquirySubmissionService
{
    public function __construct(
        private readonly NotificationSettings $notificationSettings,
        private readonly MailConfigManager $mailConfigManager,
    ) {}

    /**
     * @param  array{name: string, phone: string, email?: ?string, service_slug?: ?string, message: string, locale: string}  $payload
     */
    public function submit(array $payload): Inquiry
    {
        $inquiry = Inquiry::query()->create([
            'name' => $payload['name'],
            'phone' => $payload['phone'],
            'email' => $payload['email'] ?? null,
            'service_slug' => $payload['service_slug'] ?? null,
            'message' => $payload['message'],
            'locale' => $payload['locale'],
            'status' => InquiryStatus::New,
            'consent_accepted_at' => now(),
        ]);

        $serviceTitle = null;

        if ($inquiry->service_slug !== null && $inquiry->service_slug !== '') {
            $service = Service::query()->where('slug', $inquiry->service_slug)->first();

            if ($service !== null) {
                $serviceTitle = $service->getTranslation('title', $inquiry->locale, true);
            }
        }

        $this->mailConfigManager->apply($this->notificationSettings);
        $this->dispatchNotification($inquiry, is_string($serviceTitle) && $serviceTitle !== '' ? $serviceTitle : null);
        $this->dispatchAutoReply($inquiry);

        return $inquiry;
    }

    private function dispatchNotification(Inquiry $inquiry, ?string $serviceTitle): void
    {
        $recipient = trim($this->notificationSettings->recipient_email);

        if ($recipient === '') {
            return;
        }

        try {
            $mailer = Mail::to($recipient);
            $cc = array_values(array_filter(
                $this->notificationSettings->cc_emails,
                static fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
            ));

            if ($cc !== []) {
                $mailer->cc($cc);
            }

            $mailer->send(new InquiryNotificationMail($inquiry, $this->notificationSettings, $serviceTitle));

            $inquiry->forceFill([
                'email_sent_at' => now(),
            ])->save();
        } catch (Throwable $exception) {
            // Keep the lead persisted in SQLite and avoid leaking PII or SMTP details in logs.
            Log::warning(
                'Failed to dispatch inquiry notification email.',
                SafeLogContext::exception($exception, ['inquiry_id' => $inquiry->id]),
            );
        }
    }

    private function dispatchAutoReply(Inquiry $inquiry): void
    {
        if (! $this->notificationSettings->send_auto_reply || ! is_string($inquiry->email) || trim($inquiry->email) === '') {
            return;
        }

        try {
            Mail::to(trim($inquiry->email))
                ->send(new InquiryAutoReplyMail($inquiry, $this->notificationSettings));
        } catch (Throwable $exception) {
            Log::warning(
                'Failed to dispatch inquiry auto-reply email.',
                SafeLogContext::exception($exception, ['inquiry_id' => $inquiry->id]),
            );
        }
    }
}
