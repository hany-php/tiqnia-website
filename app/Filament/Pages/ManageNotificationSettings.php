<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Mail\TestNotificationMail;
use App\Models\User;
use App\Settings\NotificationSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Mail;
use Throwable;
use UnitEnum;

class ManageNotificationSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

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
        return $schema
            ->components([
                Section::make()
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

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTestEmail')
                ->label(__('ui.admin_send_test_email'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('info')
                ->action(function (): void {
                    $settings = app(NotificationSettings::class);

                    try {
                        Mail::to($settings->recipient_email)
                            ->send(new TestNotificationMail(
                                $settings->recipient_email,
                                $settings->email_subject_prefix,
                            ));

                        Notification::make()
                            ->title(__('ui.admin_test_email_sent', ['email' => $settings->recipient_email]))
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
