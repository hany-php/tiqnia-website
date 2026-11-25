<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\AdminNavigationGroup;
use App\Enums\AdminPermission;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 14;

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return AdminNavigationGroup::Settings;
    }

    public static function getNavigationLabel(): string
    {
        return __('ui.admin_users_label');
    }

    public static function getModelLabel(): string
    {
        return __('ui.admin_user_singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('ui.admin_users_label');
    }

    public static function form(Schema $schema): Schema
    {
        $moduleSections = [];

        foreach (AdminPermission::modules() as $moduleKey => $definition) {
            $moduleSections[] = Section::make(__($definition['labelKey']))
                ->compact()
                ->schema([
                    CheckboxList::make("perm_groups.{$moduleKey}")
                        ->hiddenLabel()
                        ->options(static function () use ($moduleKey): array {
                            $options = AdminPermission::optionsForModule($moduleKey);
                            $actor = auth()->user();

                            if (! $actor instanceof User || $actor->is_super_admin) {
                                return $options;
                            }

                            $allowed = array_fill_keys($actor->normalizedPermissions(), true);

                            return array_intersect_key($options, $allowed);
                        })
                        ->bulkToggleable()
                        ->columns(2),
                ]);
        }

        return $schema
            ->components([
                Section::make(__('ui.admin_user_account_section'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('ui.admin_user_name'))
                            ->required()
                            ->maxLength(120),
                        TextInput::make('email')
                            ->label(__('ui.admin_user_email'))
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(150),
                        TextInput::make('password')
                            ->label(__('ui.admin_user_password'))
                            ->password()
                            ->revealable()
                            ->required(static fn (string $operation): bool => $operation === 'create')
                            ->minLength(8)
                            ->maxLength(120)
                            ->helperText(static fn (string $operation): ?string => $operation === 'edit' ? __('ui.admin_user_password_edit_helper') : null)
                            ->dehydrated(static fn (mixed $state): bool => is_string($state) && $state !== ''),
                        TextInput::make('password_confirmation')
                            ->label(__('ui.admin_user_password_confirm'))
                            ->password()
                            ->revealable()
                            ->requiredWith('password')
                            ->same('password')
                            ->dehydrated(false),
                        Toggle::make('is_active')
                            ->label(__('ui.admin_user_is_active'))
                            ->helperText(__('ui.admin_user_is_active_helper'))
                            ->default(true)
                            ->disabled(static function (?User $record): bool {
                                if ($record === null) {
                                    return false;
                                }

                                $actor = auth()->user();

                                return ($actor instanceof User && $record->getKey() === $actor->getKey())
                                    || $record->isLastActiveSuperAdmin();
                            }),
                        Toggle::make('is_super_admin')
                            ->label(__('ui.admin_user_is_super_admin'))
                            ->helperText(__('ui.admin_user_is_super_admin_helper'))
                            ->default(false)
                            ->live()
                            ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->is_super_admin)
                            ->disabled(static fn (?User $record): bool => $record !== null && $record->isLastActiveSuperAdmin()),
                    ])
                    ->columnSpanFull(),

                Section::make(__('ui.admin_user_permissions_section'))
                    ->description(__('ui.admin_user_permissions_helper'))
                    ->hidden(static fn (Get $get): bool => (bool) $get('is_super_admin'))
                    ->schema([
                        Select::make('permission_preset')
                            ->label(__('ui.admin_user_preset_label'))
                            ->placeholder(__('ui.admin_user_preset_placeholder'))
                            ->options(static fn (): array => array_merge(
                                ['all' => __('ui.admin_user_preset_all'), 'none' => __('ui.admin_user_preset_none')],
                                AdminPermission::presetOptions(),
                            ))
                            ->live()
                            ->dehydrated(false)
                            ->afterStateUpdated(static function (?string $state, Set $set): void {
                                if ($state === null || $state === '') {
                                    return;
                                }

                                $actor = auth()->user();
                                $targetList = match ($state) {
                                    'all' => AdminPermission::values(),
                                    'none' => [],
                                    default => AdminPermission::presets()[$state] ?? [],
                                };

                                if ($actor instanceof User && ! $actor->is_super_admin) {
                                    $targetList = array_values(array_intersect($targetList, $actor->normalizedPermissions()));
                                }

                                $grouped = self::groupPermissionsByModule($targetList);

                                foreach ($grouped as $moduleKey => $perms) {
                                    $set("perm_groups.{$moduleKey}", $perms);
                                }
                            }),
                        Grid::make(['default' => 1, 'lg' => 2])
                            ->schema($moduleSections),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('name')
                    ->label(__('ui.admin_user_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('ui.admin_user_email'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('is_super_admin')
                    ->label(__('ui.admin_user_role_column'))
                    ->badge()
                    ->color(static fn (bool $state): string => $state ? 'primary' : 'info')
                    ->formatStateUsing(static fn (bool $state): string => $state
                        ? __('ui.admin_user_role_super_admin')
                        : __('ui.admin_user_role_custom')),
                TextColumn::make('permissions_summary')
                    ->label(__('ui.admin_user_permissions_count'))
                    ->badge()
                    ->color('gray')
                    ->getStateUsing(static function (User $record): string {
                        if ($record->is_super_admin) {
                            return __('ui.admin_user_permissions_all');
                        }

                        return __('ui.admin_user_permissions_count_value', [
                            'count' => count($record->normalizedPermissions()),
                        ]);
                    }),
                ToggleColumn::make('is_active')
                    ->label(__('ui.admin_user_is_active'))
                    ->disabled(static function (User $record): bool {
                        $actor = auth()->user();

                        if (! $actor instanceof User || ! $actor->can('update', $record)) {
                            return true;
                        }

                        return $record->getKey() === $actor->getKey() || $record->isLastActiveSuperAdmin();
                    }),
                TextColumn::make('created_at')
                    ->label(__('ui.admin_created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('ui.admin_user_is_active')),
                TernaryFilter::make('is_super_admin')
                    ->label(__('ui.admin_user_is_super_admin')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('deleteSelectedUsers')
                        ->label(__('ui.admin_delete_selected'))
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(static fn (): bool => auth()->user() instanceof User && auth()->user()->hasPermission(AdminPermission::UsersDelete))
                        ->action(static function (Collection $records): void {
                            $actor = auth()->user();

                            if (! $actor instanceof User) {
                                return;
                            }

                            foreach ($records as $record) {
                                if ($record instanceof User && $actor->can('delete', $record)) {
                                    $record->delete();
                                }
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    /**
     * Splits a flat list of permission strings into module-keyed arrays for the form checkboxes.
     *
     * @param  list<string>  $permissions
     * @return array<string, list<string>>
     */
    public static function groupPermissionsByModule(array $permissions): array
    {
        $lookup = array_fill_keys(AdminPermission::sanitize($permissions), true);
        $grouped = [];

        foreach (AdminPermission::modules() as $moduleKey => $definition) {
            $selected = [];

            foreach ($definition['permissions'] as $permission) {
                if (isset($lookup[$permission->value])) {
                    $selected[] = $permission->value;
                }
            }

            $grouped[$moduleKey] = $selected;
        }

        return $grouped;
    }

    /**
     * Flattens module checkboxes, sanitizes permissions, and enforces anti-escalation & lockout guards.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function preparePayloadForSave(array $data, ?User $record = null): array
    {
        $actor = auth()->user();
        $flattened = [];

        if (isset($data['perm_groups']) && is_array($data['perm_groups'])) {
            foreach ($data['perm_groups'] as $groupValues) {
                if (is_array($groupValues)) {
                    foreach ($groupValues as $value) {
                        $flattened[] = $value;
                    }
                }
            }
        } elseif (isset($data['permissions']) && is_array($data['permissions'])) {
            $flattened = $data['permissions'];
        }

        unset($data['perm_groups'], $data['permission_preset'], $data['password_confirmation']);

        $sanitized = AdminPermission::sanitize($flattened);

        $isSuperAdmin = (bool) ($data['is_super_admin'] ?? ($record !== null ? $record->is_super_admin : false));
        $isActive = (bool) ($data['is_active'] ?? ($record !== null ? $record->is_active : true));

        // Anti-escalation: non-super-admins cannot grant super-admin status or permissions they don't hold.
        if ($actor instanceof User && ! $actor->is_super_admin) {
            $isSuperAdmin = false;
            $sanitized = array_values(array_intersect($sanitized, $actor->normalizedPermissions()));
        }

        // Prevent self-deactivation.
        if ($record !== null && $actor instanceof User && $record->getKey() === $actor->getKey()) {
            $isActive = true;
        }

        // Prevent demoting or deactivating the last active super-admin.
        if ($record !== null && $record->isLastActiveSuperAdmin()) {
            $isActive = true;
            $isSuperAdmin = true;
        }

        $data['is_active'] = $isActive;
        $data['is_super_admin'] = $isSuperAdmin;
        $data['permissions'] = $isSuperAdmin ? [] : $sanitized;

        if ($record !== null && (! isset($data['password']) || ! is_string($data['password']) || $data['password'] === '')) {
            unset($data['password']);
        }

        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
