<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AdminPermission;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'is_active', 'is_super_admin', 'permissions'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use InteractsWithAppAuthentication;
    use InteractsWithAppAuthenticationRecovery;
    use Notifiable;

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'is_super_admin' => 'boolean',
        'permissions' => 'array',
    ];

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->exists && (bool) $this->is_active;
    }

    public function hasPermission(AdminPermission|string $permission): bool
    {
        if (! $this->exists || ! $this->is_active) {
            return false;
        }

        if ($this->is_super_admin) {
            return true;
        }

        $key = $permission instanceof AdminPermission ? $permission->value : $permission;

        return in_array($key, $this->normalizedPermissions(), true);
    }

    /**
     * @param  list<AdminPermission|string>  $permissions
     */
    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function normalizedPermissions(): array
    {
        return AdminPermission::sanitize($this->permissions);
    }

    public function isLastActiveSuperAdmin(): bool
    {
        if (! $this->exists || ! $this->is_super_admin || ! $this->is_active) {
            return false;
        }

        return ! self::query()
            ->where('is_super_admin', true)
            ->where('is_active', true)
            ->whereKeyNot($this->getKey())
            ->exists();
    }

    /**
     * Local inline SVG initials avatar so the admin panel makes zero external
     * requests to ui-avatars.com and stays 100% compliant with strict CSP.
     */
    public function getFilamentAvatarUrl(): string
    {
        $initial = mb_strtoupper(mb_substr(trim($this->name) ?: 'A', 0, 1));
        $safeInitial = htmlspecialchars($initial, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" rx="32" fill="#3D4199"/>'
            .'<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" '
            .'fill="#FFFFFF" font-family="system-ui, -apple-system, sans-serif" '
            .'font-size="28" font-weight="700">'.$safeInitial.'</text></svg>';

        return 'data:image/svg+xml;charset=UTF-8,'.rawurlencode($svg);
    }
}
