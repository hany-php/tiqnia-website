<?php

declare(strict_types=1);

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('notifications.smtp_enabled', false);
        $this->migrator->add('notifications.smtp_host', '');
        $this->migrator->add('notifications.smtp_port', 587);
        $this->migrator->add('notifications.smtp_encryption', 'tls');
        $this->migrator->add('notifications.smtp_username', '');
        $this->migrator->addEncrypted('notifications.smtp_password', '');
        $this->migrator->add('notifications.mail_from_address', '');
        $this->migrator->add('notifications.mail_from_name', '');
    }
};
