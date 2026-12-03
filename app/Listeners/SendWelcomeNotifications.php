<?php

namespace App\Listeners;

use App\Jobs\SendBookingNotificationJob;
use App\Mail\WelcomeCustomerMail;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Mail;

class SendWelcomeNotifications
{
    public function handle(Registered $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        $firstName = explode(' ', trim($user->name))[0] ?: 'Friend';
        $smsMessage = "Akwaaba {$firstName}! Welcome to AdwumaCheck Ghana. Hire Ghana Card vetted artisans with escrow safety. Keep your 4-digit Finish Code private.";

        if (mb_strlen($smsMessage) >= 160) {
            $smsMessage = mb_substr($smsMessage, 0, 156).'...';
        }

        $canEmail = ! empty($user->email) && ! $user->hasPlaceholderGuestEmail();

        if (app()->environment('local')) {
            if (! empty($user->phone)) {
                SendBookingNotificationJob::dispatchSync($user->phone, $smsMessage, 'welcome');
            }

            if ($canEmail) {
                Mail::to($user->email)->send(new WelcomeCustomerMail($user));
            }

            return;
        }

        if (! empty($user->phone)) {
            SendBookingNotificationJob::dispatch($user->phone, $smsMessage, 'welcome');
        }

        if ($canEmail) {
            Mail::to($user->email)->send(new WelcomeCustomerMail($user));
        }
    }
}
