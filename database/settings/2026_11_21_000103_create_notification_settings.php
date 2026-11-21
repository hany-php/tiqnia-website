<?php

declare(strict_types=1);

use App\Support\TiqniaConfig;
use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $recipient = TiqniaConfig::notificationRecipientEmail();

        $this->migrator->add('notifications.recipient_email', $recipient);
        $this->migrator->add('notifications.cc_emails', []);
        $this->migrator->add('notifications.email_subject_prefix', '[Tiqnia Lead]');
        $this->migrator->add('notifications.send_auto_reply', true);
        $this->migrator->add('notifications.auto_reply_subject_ar', 'تم استلام طلبك بنجاح — تقنية للحلول التقنية');
        $this->migrator->add('notifications.auto_reply_subject_en', 'We received your request — Tiqnia Technology Solutions');
        $this->migrator->add('notifications.auto_reply_body_ar', "شكراً لتواصلك مع شركة تقنية.\nتم تسجيل رسالتك بنجاح وسيتواصل معك فريقنا المختص في أقرب وقت خلال ساعات العمل الرسمية.");
        $this->migrator->add('notifications.auto_reply_body_en', "Thank you for contacting Tiqnia.\nYour inquiry has been received and our team will reach out to you shortly during working hours.");
    }
};
