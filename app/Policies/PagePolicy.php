<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Page;
use App\Models\User;
use App\Policies\Concerns\AuthorizesAdminCrud;
use Illuminate\Database\Eloquent\Model;

class PagePolicy
{
    use AuthorizesAdminCrud;

    protected function permissionPrefix(): string
    {
        return 'pages';
    }

    public function delete(User $user, Model $model): bool
    {
        if ($model instanceof Page && ($model->is_system || $model->is_homepage)) {
            return false;
        }

        return $this->allowsPermission($user, 'delete');
    }
}
