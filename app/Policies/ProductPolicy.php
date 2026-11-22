<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\AuthorizesAdminCrud;

// Target path in repo: app/Policies/ProductPolicy.php
// Pattern copied from App\Policies\ProjectCategoryPolicy (trait only).
// Public visitors never go through this policy: the shop reads products
// with the published() scope only. This policy guards the Filament admin.
// Reordering is allowed for authorised admins via the trait.

class ProductPolicy
{
    use AuthorizesAdminCrud;
}
