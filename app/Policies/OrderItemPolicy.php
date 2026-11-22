<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesAdminCrud;

// Target path in repo: app/Policies/OrderItemPolicy.php
//
// Order items are snapshots written by OrderPlacementService only.
// An admin views/edits them through the parent Order resource, never
// directly — so create/delete/reorder are all denied here.

class OrderItemPolicy
{
    use AuthorizesAdminCrud;

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, \Illuminate\Database\Eloquent\Model $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }
}
