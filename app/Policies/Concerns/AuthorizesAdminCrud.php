<?php

declare(strict_types=1);

namespace App\Policies\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

trait AuthorizesAdminCrud
{
    abstract protected function permissionPrefix(): string;

    public function viewAny(User $user): bool
    {
        return $this->allowsPermission($user, 'view');
    }

    public function view(User $user, Model $model): bool
    {
        return $this->allowsPermission($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->allowsPermission($user, 'create');
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allowsPermission($user, 'update');
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allowsPermission($user, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return $this->allowsPermission($user, 'delete');
    }

    public function reorder(User $user): bool
    {
        return $this->allowsPermission($user, 'reorder');
    }

    protected function allowsPermission(User $user, string $action): bool
    {
        return $user->hasPermission($this->permissionPrefix().'.'.$action);
    }
}
