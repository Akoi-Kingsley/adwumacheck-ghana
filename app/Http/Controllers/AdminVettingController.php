<?php

namespace App\Http\Controllers;

use App\Exceptions\EscrowException;
use App\Models\ArtisanProfile;
use App\Models\EscrowTransaction;
use App\Models\ServiceJob;
use App\Models\WorkerPayout;
use App\Services\EscrowService;
use App\Services\PaystackService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminVettingController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', ArtisanProfile::STATUS_PENDING);
        $allowedFilters = [
            ArtisanProfile::STATUS_PENDING,
            ArtisanProfile::STATUS_VERIFIED,
            ArtisanProfile::STATUS_REJECTED,
            'all',
        ];

        if (! in_array($statusFilter, $allowedFilters, true)) {
            $statusFilter = ArtisanProfile::STATUS_PENDING;
        }

        $query = ArtisanProfile::query()
            ->with('user')
            ->orderByRaw("CASE vetting_status WHEN 'pending' THEN 1 WHEN 'verified' THEN 2 ELSE 3 END")
            ->latest();

        if ($statusFilter !== 'all') {
            $query->where('vetting_status', $statusFilter);
        }

        $totalHeldGhs = (float) EscrowTransaction::query()
            ->where('type', EscrowTransaction::TYPE_HOLD)
            ->sum('amount_ghs');
        $totalReleasedGhs = (float) EscrowTransaction::query()
            ->where('type', EscrowTransaction::TYPE_RELEASE)
            ->sum('amount_ghs');
        $totalRefundedGhs = (float) EscrowTransaction::query()
            ->where('type', EscrowTransaction::TYPE_REFUND)
            ->sum('amount_ghs');
        $totalCalloutGhs = (float) EscrowTransaction::query()
            ->where('type', EscrowTransaction::TYPE_CALLOUT_FEE)
            ->sum('amount_ghs');

        $recentTransactions = EscrowTransaction::query()
            ->with(['serviceJob.customer', 'serviceJob.artisan'])
            ->latest()
            ->limit(25)
            ->get();

        $disputedJobs = ServiceJob::query()
            ->with(['customer', 'artisan'])
            ->where('status', ServiceJob::STATUS_DISPUTED)
            ->orderBy('disputed_at')
            ->get();

        $warrantyClaimJobs = ServiceJob::query()
            ->with(['customer', 'artisan'])
            ->whereNotNull('warranty_claimed_at')
            ->latest('warranty_claimed_at')
            ->get();

        $workerPayouts = WorkerPayout::query()
            ->with(['artisan.artisanProfile', 'serviceJob'])
            ->orderByRaw("CASE status WHEN 'pending_payout' THEN 1 ELSE 2 END")
            ->latest()
            ->limit(25)
            ->get();

        $slaBreachedCount = $disputedJobs->filter(fn (ServiceJob $job) => $job->isDisputeSlaBreached())->count();

        return view('admin.index', [
            'profiles' => $query->get(),
            'statusFilter' => $statusFilter,
            'counts' => [
                'pending' => ArtisanProfile::query()->where('vetting_status', ArtisanProfile::STATUS_PENDING)->count(),
                'verified' => ArtisanProfile::query()->where('vetting_status', ArtisanProfile::STATUS_VERIFIED)->count(),
                'rejected' => ArtisanProfile::query()->where('vetting_status', ArtisanProfile::STATUS_REJECTED)->count(),
                'jobs' => ServiceJob::query()->count(),
                'disputes' => $disputedJobs->count(),
                'warranty_claims' => $warrantyClaimJobs->count(),
                'sla_breached' => $slaBreachedCount,
                'pending_payouts' => WorkerPayout::query()->where('status', WorkerPayout::STATUS_PENDING)->count(),
            ],
            'ledger' => [
                'held' => round($totalHeldGhs, 2),
                'released' => round($totalReleasedGhs, 2),
                'refunded' => round($totalRefundedGhs, 2),
                'callout' => round($totalCalloutGhs, 2),
            ],
            'recentTransactions' => $recentTransactions,
            'disputedJobs' => $disputedJobs,
            'warrantyClaimJobs' => $warrantyClaimJobs,
            'workerPayouts' => $workerPayouts,
            'disputeSlaHours' => (int) config('adwuma.dispute_sla_hours', 24),
        ]);
    }

    public function reconcilePayout(
        Request $request,
        WorkerPayout $workerPayout,
        EscrowService $escrowService,
        PaystackService $paystackService
    ): RedirectResponse {
        Gate::authorize('reconcile', $workerPayout);

        $validated = $request->validate([
            'payout_reference' => ['nullable', 'string', 'max:64'],
        ]);

        try {
            $disbursement = $paystackService->disburseToArtisanMomo(
                $workerPayout,
                $validated['payout_reference'] ?? null
            );

            $reconciled = $escrowService->reconcileWorkerPayout(
                $workerPayout,
                $request->user(),
                $disbursement['reference']
            );
        } catch (EscrowException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $modeNote = $disbursement['mode'] === 'paystack' ? 'sent via Paystack MoMo' : 'marked paid';

        return redirect()
            ->route('admin.index')
            ->with('success', "MoMo payout of GHS {$reconciled->amount_ghs} {$modeNote} (Ref: {$reconciled->payout_reference}).");
    }

    public function exportCsv(): StreamedResponse
    {
        $filename = 'adwumacheck-escrow-settlement-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Transaction ID',
                'Job Reference',
                'Trade',
                'Area',
                'Customer',
                'Artisan',
                'Type',
                'Amount (GHS)',
                'Promo Code',
                'Fee Discount (GHS)',
                'Gateway Reference',
                'Job Status',
                'Recorded At',
                'Notes',
            ]);

            EscrowTransaction::query()
                ->with(['serviceJob.customer', 'serviceJob.artisan'])
                ->orderBy('id')
                ->chunk(200, function ($transactions) use ($handle): void {
                    foreach ($transactions as $tx) {
                        fputcsv($handle, [
                            $tx->id,
                            $tx->serviceJob?->job_reference,
                            $tx->serviceJob?->trade,
                            $tx->serviceJob?->area,
                            $tx->serviceJob?->customer?->name,
                            $tx->serviceJob?->artisan?->name,
                            $tx->type,
                            number_format((float) $tx->amount_ghs, 2, '.', ''),
                            $tx->promo_code,
                            number_format((float) $tx->fee_discount_ghs, 2, '.', ''),
                            $tx->gateway_reference,
                            $tx->serviceJob?->status,
                            $tx->created_at?->toDateTimeString(),
                            $tx->notes,
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function approve(ArtisanProfile $artisanProfile): RedirectResponse
    {
        $artisanProfile->update([
            'vetting_status' => ArtisanProfile::STATUS_VERIFIED,
        ]);

        return redirect()
            ->route('admin.index', ['status' => request()->query('status', ArtisanProfile::STATUS_PENDING)])
            ->with('success', "{$artisanProfile->user->name} ({$artisanProfile->ghana_card_number}) has been approved and is now live in the verified directory.");
    }

    public function reject(ArtisanProfile $artisanProfile): RedirectResponse
    {
        $artisanProfile->update([
            'vetting_status' => ArtisanProfile::STATUS_REJECTED,
        ]);

        return redirect()
            ->route('admin.index', ['status' => request()->query('status', ArtisanProfile::STATUS_PENDING)])
            ->with('success', "{$artisanProfile->user->name}'s Ghana Card application has been rejected.");
    }
}
