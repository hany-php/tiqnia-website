<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

trait AuthorizesAdminCrud
{
    public function viewAny(User $user): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function create(User $user): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function deleteAny(User $user): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    public function reorder(User $user): bool
    {
        return $this->isAuthorizedAdmin($user);
    }

    protected function isAuthorizedAdmin(User $user): bool
    {
        if (! $user->exists) {
            return false;
        }

        return $user->canAccessPanel(Filament::getPanel('admin'));
    }
}
