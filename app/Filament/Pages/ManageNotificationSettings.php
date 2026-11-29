<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Mail\TestNotificationMail;
use App\Models\User;
use App\Services\MailConfigManager;
use App\Settings\NotificationSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Mail;
use Throwable;
use UnitEnum;

class ManageNotificationSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 12;

    protected static string $settings = NotificationSettings::class;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->hasPermission(AdminPermission::SettingsNotificationsManage);
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_notification_settings_nav');
    }

    public function getTitle(): string|Htmlable
    {
        return __('ui.admin_notification_settings_title');
    }

    public function form(Schema $schema): Schema
    {
        $hasSavedPassword = app(NotificationSettings::class)->smtp_password !== '';

        return $schema
            ->components([
                Section::make(__('ui.admin_smtp_section_heading'))
                    ->description(__('ui.admin_smtp_section_description'))
                    ->icon(Heroicon::OutlinedServerStack)
                    ->columns(2)
                    ->schema([
                        Toggle::make('smtp_enabled')
                            ->label(__('ui.admin_smtp_enabled'))
                            ->helperText(__('ui.admin_smtp_enabled_help'))
                            ->live()
                            ->columnSpanFull(),
                        TextInput::make('smtp_host')
                            ->label(__('ui.admin_smtp_host'))
                            ->placeholder('smtp.gmail.com')
                            ->maxLength(190)
                            ->required(static fn (Get $get): bool => (bool) $get('smtp_enabled'))
                            ->disabled(static fn (Get $get): bool => ! (bool) $get('smtp_enabled')),
                        TextInput::make('smtp_port')
                            ->label(__('ui.admin_smtp_port'))
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(65535)
                            ->default(587)
                            ->required(static fn (Get $get): bool => (bool) $get('smtp_enabled'))
                            ->disabled(static fn (Get $get): bool => ! (bool) $get('smtp_enabled')),
                        Select::make('smtp_encryption')
                            ->label(__('ui.admin_smtp_encryption'))
                            ->options([
                                'tls' => __('ui.admin_smtp_encryption_tls'),
                                'ssl' => __('ui.admin_smtp_encryption_ssl'),
                                'none' => __('ui.admin_smtp_encryption_none'),
                            ])
                            ->default('tls')
                            ->required(static fn (Get $get): bool => (bool) $get('smtp_enabled'))
                            ->disabled(static fn (Get $get): bool => ! (bool) $get('smtp_enabled')),
                        TextInput::make('smtp_username')
                            ->label(__('ui.admin_smtp_username'))
                            ->placeholder('info@tiqnia.com')
                            ->maxLength(190)
                            ->autocomplete('off')
                            ->disabled(static fn (Get $get): bool => ! (bool) $get('smtp_enabled')),
                        TextInput::make('smtp_password')
                            ->label(__('ui.admin_smtp_password'))
                            ->password()
                            ->revealable()
                            ->maxLength(255)
                            ->autocomplete('new-password')
                            ->placeholder($hasSavedPassword ? '••••••••••••' : '')
                            ->helperText($hasSavedPassword
                                ? __('ui.admin_smtp_password_saved_help')
                                : __('ui.admin_smtp_password_empty_help'))
                            ->disabled(static fn (Get $get): bool => ! (bool) $get('smtp_enabled')),
                        TextInput::make('mail_from_address')
                            ->label(__('ui.admin_mail_from_address'))
                            ->email()
                            ->placeholder('no-reply@tiqnia.com')
                            ->maxLength(150)
                            ->helperText(__('ui.admin_mail_from_address_help'))
                            ->disabled(static fn (Get $get): bool => ! (bool) $get('smtp_enabled')),
                        TextInput::make('mail_from_name')
                            ->label(__('ui.admin_mail_from_name'))
                            ->placeholder('Tiqnia Technology Solutions')
                            ->maxLength(120)
                            ->helperText(__('ui.admin_mail_from_name_help'))
                            ->disabled(static fn (Get $get): bool => ! (bool) $get('smtp_enabled'))
                            ->columnSpanFull(),
                    ]),
                Section::make(__('ui.admin_notification_section_heading'))
                    ->icon(Heroicon::OutlinedBellAlert)
                    ->columns(2)
                    ->schema([
                        TextInput::make('recipient_email')
                            ->label(__('ui.admin_notification_recipient_email'))
                            ->email()
                            ->required()
                            ->maxLength(150),
                        TextInput::make('email_subject_prefix')
                            ->label(__('ui.admin_notification_subject_prefix'))
                            ->required()
                            ->maxLength(60),
                        TagsInput::make('cc_emails')
                            ->label(__('ui.admin_notification_cc_emails'))
                            ->nestedRecursiveRules(['email', 'max:150'])
                            ->columnSpanFull(),
                        Toggle::make('send_auto_reply')
                            ->label(__('ui.admin_notification_send_auto_reply'))
                            ->default(true)
                            ->columnSpanFull(),
                        TextInput::make('auto_reply_subject_ar')
                            ->label(__('ui.admin_notification_auto_reply_subject_ar'))
                            ->required()
                            ->maxLength(180),
                        TextInput::make('auto_reply_subject_en')
                            ->label(__('ui.admin_notification_auto_reply_subject_en'))
                            ->required()
                            ->maxLength(180),
                        Textarea::make('auto_reply_body_ar')
                            ->label(__('ui.admin_notification_auto_reply_body_ar'))
                            ->required()
                            ->rows(4),
                        Textarea::make('auto_reply_body_en')
                            ->label(__('ui.admin_notification_auto_reply_body_en'))
                            ->required()
                            ->rows(4),
                    ]),
            ]);
    }

    /**
     * Never leak the decrypted SMTP password back into the browser Livewire snapshot.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['smtp_password'] = '';

        return $data;
    }

    /**
     * Preserve the existing encrypted SMTP password when the password field is left blank.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $current = app(NotificationSettings::class);

        $data['smtp_enabled'] = (bool) ($data['smtp_enabled'] ?? false);
        $data['smtp_host'] = trim((string) ($data['smtp_host'] ?? $current->smtp_host));
        $data['smtp_port'] = (int) ($data['smtp_port'] ?? $current->smtp_port);
        $data['smtp_encryption'] = trim((string) ($data['smtp_encryption'] ?? $current->smtp_encryption));
        $data['smtp_username'] = trim((string) ($data['smtp_username'] ?? $current->smtp_username));
        $data['mail_from_address'] = trim((string) ($data['mail_from_address'] ?? $current->mail_from_address));
        $data['mail_from_name'] = trim((string) ($data['mail_from_name'] ?? $current->mail_from_name));

        $incomingPassword = isset($data['smtp_password']) ? (string) $data['smtp_password'] : '';
        $data['smtp_password'] = $incomingPassword !== '' ? $incomingPassword : $current->smtp_password;

        return $data;
    }

    protected function afterSave(): void
    {
        app(MailConfigManager::class)->apply(app(NotificationSettings::class));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTestEmail')
                ->label(__('ui.admin_send_test_email'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('info')
                ->modalHeading(__('ui.admin_send_test_email'))
                ->modalDescription(__('ui.admin_test_email_modal_description'))
                ->modalSubmitActionLabel(__('ui.admin_send_test_email_confirm'))
                ->schema([
                    TextInput::make('test_recipient_email')
                        ->label(__('ui.admin_test_email_recipient'))
                        ->email()
                        ->required()
                        ->maxLength(150)
                        ->default(static fn (): string => app(NotificationSettings::class)->recipient_email),
                ])
                ->action(function (array $data): void {
                    $settings = app(NotificationSettings::class);
                    app(MailConfigManager::class)->apply($settings);

                    $targetEmail = trim((string) ($data['test_recipient_email'] ?? ''));
                    if ($targetEmail === '') {
                        $targetEmail = $settings->recipient_email;
                    }

                    try {
                        Mail::to($targetEmail)
                            ->send(new TestNotificationMail(
                                $targetEmail,
                                $settings->email_subject_prefix,
                            ));

                        Notification::make()
                            ->title(__('ui.admin_test_email_sent', ['email' => $targetEmail]))
                            ->success()
                            ->send();
                    } catch (Throwable $exception) {
                        Notification::make()
                            ->title(__('ui.admin_test_email_failed', ['error' => $exception->getMessage()]))
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }
}
