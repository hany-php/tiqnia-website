<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Policies\Concerns\AuthorizesAdminCrud;

// Target path in repo: app/Policies/ProductCategoryPolicy.php
// Pattern copied from App\Policies\ProjectCategoryPolicy (trait only;
// the trait's methods already cover viewAny/view/create/update/delete).

class ProductCategoryPolicy
{
    use AuthorizesAdminCrud;
}
