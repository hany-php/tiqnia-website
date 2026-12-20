<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\AuthorizesAdminCrud;

class ProductBundlePolicy
{
    use AuthorizesAdminCrud;

    protected function permissionPrefix(): string
    {
        return 'product_bundles';
    }
}
