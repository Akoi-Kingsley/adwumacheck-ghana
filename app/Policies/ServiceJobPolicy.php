<?php

namespace App\Policies;

use App\Models\ServiceJob;
use App\Models\User;

class ServiceJobPolicy
{
    public function view(User $user, ServiceJob $serviceJob): bool
    {
        return $user->isAdmin()
            || $serviceJob->customer_id === $user->id
            || $serviceJob->artisan_id === $user->id;
    }

    public function viewPrivateFile(User $user, ServiceJob $serviceJob): bool
    {
        return $this->view($user, $serviceJob);
    }

    public function downloadReceipt(User $user, ServiceJob $serviceJob): bool
    {
        return $this->view($user, $serviceJob);
    }

    public function markInTransit(User $user, ServiceJob $serviceJob): bool
    {
        return $serviceJob->artisan_id === $user->id;
    }

    public function verifyArrival(User $user, ServiceJob $serviceJob): bool
    {
        return $serviceJob->artisan_id === $user->id;
    }

    public function uploadProof(User $user, ServiceJob $serviceJob): bool
    {
        return $serviceJob->artisan_id === $user->id;
    }

    public function complete(User $user, ServiceJob $serviceJob): bool
    {
        return $serviceJob->artisan_id === $user->id;
    }

    public function createChangeOrder(User $user, ServiceJob $serviceJob): bool
    {
        return $serviceJob->artisan_id === $user->id;
    }

    public function respondChangeOrder(User $user, ServiceJob $serviceJob): bool
    {
        return $serviceJob->customer_id === $user->id;
    }

    public function claimWarranty(User $user, ServiceJob $serviceJob): bool
    {
        return $serviceJob->customer_id === $user->id;
    }

    public function review(User $user, ServiceJob $serviceJob): bool
    {
        return $serviceJob->customer_id === $user->id;
    }

    public function submitQuote(User $user, ServiceJob $serviceJob): bool
    {
        return $serviceJob->artisan_id === $user->id;
    }

    public function acceptQuote(User $user, ServiceJob $serviceJob): bool
    {
        return $serviceJob->customer_id === $user->id;
    }

    public function cancel(User $user, ServiceJob $serviceJob): bool
    {
        return $user->isAdmin()
            || $serviceJob->customer_id === $user->id
            || $serviceJob->artisan_id === $user->id;
    }

    public function dispute(User $user, ServiceJob $serviceJob): bool
    {
        return $serviceJob->customer_id === $user->id
            || $serviceJob->artisan_id === $user->id;
    }
}
