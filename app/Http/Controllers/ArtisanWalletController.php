<?php

namespace App\Http\Controllers;

use App\Models\WorkerPayout;
use App\Support\GhanaPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ArtisanWalletController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        abort_unless($user->isArtisan() && $user->artisanProfile !== null, 403);

        $payouts = $user->workerPayouts()
            ->with('serviceJob')
            ->latest()
            ->get();

        $pendingTotal = (float) $payouts->where('status', WorkerPayout::STATUS_PENDING)->sum(fn ($p) => (float) $p->amount_ghs);
        $paidOutTotal = (float) $payouts->where('status', WorkerPayout::STATUS_PAID_OUT)->sum(fn ($p) => (float) $p->amount_ghs);

        return view('wallet.show', [
            'profile' => $user->artisanProfile,
            'payouts' => $payouts,
            'providers' => WorkerPayout::PROVIDERS,
            'pendingTotal' => round($pendingTotal, 2),
            'paidOutTotal' => round($paidOutTotal, 2),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isArtisan() && $user->artisanProfile !== null, 403);

        $validated = $request->validate([
            'momo_provider' => ['required', Rule::in(array_keys(WorkerPayout::PROVIDERS))],
            'momo_number' => ['required', 'string', 'max:25'],
            'momo_account_name' => ['required', 'string', 'min:3', 'max:120'],
        ]);

        if (! GhanaPhone::isValid($validated['momo_number'])) {
            throw ValidationException::withMessages([
                'momo_number' => 'Please enter a valid Ghanaian Mobile Money number (e.g. 024 123 4567).',
            ]);
        }

        $normalizedNumber = GhanaPhone::normalize($validated['momo_number']);

        $user->artisanProfile->update([
            'momo_provider' => $validated['momo_provider'],
            'momo_number' => $normalizedNumber,
            'momo_account_name' => trim($validated['momo_account_name']),
        ]);

        // Also backfill any pending payouts that lacked wallet info
        $user->workerPayouts()
            ->where('status', WorkerPayout::STATUS_PENDING)
            ->update([
                'momo_provider' => $validated['momo_provider'],
                'momo_number' => $normalizedNumber,
                'momo_account_name' => trim($validated['momo_account_name']),
            ]);

        return redirect()
            ->route('wallet.show')
            ->with('success', 'Mobile Money payout wallet updated successfully.');
    }
}
