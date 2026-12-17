<?php

declare(strict_types=1);

namespace App\Policies;

use App\Policies\Concerns\AuthorizesAdminCrud;

class ShippingZonePolicy
{
    use AuthorizesAdminCrud;

    protected function permissionPrefix(): string
    {
        return 'shipping_zones';
    }
}
