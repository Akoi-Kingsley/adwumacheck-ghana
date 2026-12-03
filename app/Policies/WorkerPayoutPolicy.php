<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkerPayout;

class WorkerPayoutPolicy
{
    public function view(User $user, WorkerPayout $payout): bool
    {
        return $user->isAdmin() || $payout->artisan_id === $user->id;
    }

    public function reconcile(User $user, WorkerPayout $payout): bool
    {
        return $user->isAdmin();
    }
}
