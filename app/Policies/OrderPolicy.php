<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Policies\Concerns\AuthorizesAdminCrud;

// Target path in repo: app/Policies/OrderPolicy.php
//
// create() is intentionally NOT overridden here: the trait's create()
// returns isAuthorizedAdmin($user), so a panel admin CAN create an
// order from the panel (manual phone / walk-in orders, decided with
// Hany 22 Nov 2026 18:29). The public checkout does not go through
// this policy at all — OrderPlacementService writes the model directly
// without a Gate check, same as InquirySubmissionService does for
// inquiries. delete() stays admin-only via the trait: an order is
// normally cancelled (status), not deleted, so history is kept.

class OrderPolicy
{
    use AuthorizesAdminCrud;

    public function reorder(User $user): bool
    {
        return false;
    }
}
