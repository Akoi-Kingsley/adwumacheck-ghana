@extends('layouts.admin')

@section('title', 'Operations Dashboard')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7 space-y-8 min-w-0">
        {{-- Overview Header --}}
        <div id="overview" class="scroll-mt-20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <h1 class="text-2xl font-extrabold text-slate-900">Operations Dashboard</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Review new artisan IDs, handle 24-hour support checks or warranty claims, and pay out MoMo earnings.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('admin.escrow.export') }}"
                   class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold shadow-xs transition">
                    Export CSV
                </a>
                <a href="{{ route('jobs.index') }}"
                   class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-white border border-slate-300 text-sm font-bold text-slate-800 hover:bg-slate-50 transition">
                    All Jobs ({{ $counts['jobs'] }})
                </a>
            </div>
        </div>

        {{-- New Artisan Applications --}}
        <section id="vetting-queue" class="scroll-mt-20 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-lg font-extrabold text-slate-900">New Artisan Applications</h2>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach(['pending' => 'ID Under Review (' . $counts['pending'] . ')', 'verified' => 'ID Checked (' . $counts['verified'] . ')', 'rejected' => 'Declined (' . $counts['rejected'] . ')', 'all' => 'All'] as $key => $label)
                        <a href="{{ route('admin.index', ['status' => $key]) }}"
                           class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold transition {{ $statusFilter === $key ? 'bg-[#166534] text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if($profiles->isEmpty())
                <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center">
                    <p class="text-sm font-bold text-slate-900">No applications here right now.</p>
                </div>
            @else
                <div class="space-y-4">
                    @foreach($profiles as $profile)
                        <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs">
                            <div class="flex flex-col xl:flex-row xl:items-start justify-between gap-5">
                                <div class="space-y-2.5 min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <h3 class="text-lg font-extrabold text-slate-900">{{ $profile->user->name }}</h3>

                                        @if($profile->vetting_status === 'verified')
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-50 text-[#166534] border border-green-200">
                                                ✓ ID Checked
                                            </span>
                                        @elseif($profile->vetting_status === 'pending')
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                                ID Under Review
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-50 text-red-800 border border-red-200">
                                                Declined
                                            </span>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-sm">
                                        <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 px-3.5 py-2.5">
                                            <span class="block text-[11px] font-bold text-slate-500">Ghana Card ID</span>
                                            <span class="block font-mono font-extrabold text-slate-900 mt-0.5">{{ $profile->ghana_card_number }}</span>
                                        </div>
                                        <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 px-3.5 py-2.5">
                                            <span class="block text-[11px] font-bold text-slate-500">Trade &amp; Rate</span>
                                            <span class="block font-bold text-[#166534] mt-0.5">{{ $profile->trade }}</span>
                                            <span class="block text-xs text-slate-600">GHS {{ number_format((float) $profile->starting_price_ghs, 0) }} – {{ number_format((float) $profile->max_estimate_ghs, 0) }}</span>
                                        </div>
                                        <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 px-3.5 py-2.5">
                                            <span class="block text-[11px] font-bold text-slate-500">Area &amp; Phone</span>
                                            <span class="block font-bold text-slate-900 mt-0.5">{{ $profile->primary_area }}</span>
                                            <span class="block text-xs text-slate-600">{{ $profile->user->phone }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-wrap xl:flex-col items-stretch gap-2.5 shrink-0 xl:w-40">
                                    @if($profile->vetting_status !== 'verified')
                                        <form method="POST" action="{{ route('admin.artisans.approve', ['artisanProfile' => $profile, 'status' => $statusFilter]) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="w-full px-4 py-2.5 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold shadow-xs transition cursor-pointer">
                                                Approve ID
                                            </button>
                                        </form>
                                    @endif

                                    @if($profile->vetting_status !== 'rejected')
                                        <form method="POST" action="{{ route('admin.artisans.reject', ['artisanProfile' => $profile, 'status' => $statusFilter]) }}">
                                            @csrf
                                            <button type="submit"
                                                    class="w-full px-4 py-2.5 rounded-xl bg-white border border-red-300 text-red-700 hover:bg-red-50 text-sm font-bold transition cursor-pointer">
                                                Decline
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Safe Payment Holds --}}
        <section id="escrow-ledger" class="scroll-mt-20 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-extrabold text-slate-900">Safe Payment Holds</h2>
                <a href="{{ route('admin.escrow.export') }}" class="text-xs font-bold text-[#166534] hover:underline">
                    Export CSV &darr;
                </a>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs">
                    <p class="text-xs font-bold text-slate-600">Held Safely</p>
                    <p class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-1">GHS {{ number_format($ledger['held'], 2) }}</p>
                </div>
                <div class="bg-white border border-green-200 rounded-2xl p-4 shadow-xs">
                    <p class="text-xs font-bold text-[#166534]">Paid to Artisans</p>
                    <p class="text-xl sm:text-2xl font-extrabold text-[#166534] mt-1">GHS {{ number_format($ledger['released'], 2) }}</p>
                </div>
                <div class="bg-white border border-blue-200 rounded-2xl p-4 shadow-xs">
                    <p class="text-xs font-bold text-blue-900">Refunded</p>
                    <p class="text-xl sm:text-2xl font-extrabold text-blue-900 mt-1">GHS {{ number_format($ledger['refunded'], 2) }}</p>
                </div>
                <div class="bg-white border border-amber-200 rounded-2xl p-4 shadow-xs">
                    <p class="text-xs font-bold text-amber-900">Transport Fees (GHS 20)</p>
                    <p class="text-xl sm:text-2xl font-extrabold text-amber-950 mt-1">GHS {{ number_format($ledger['callout'], 2) }}</p>
                </div>
            </div>

            @if($recentTransactions->isNotEmpty())
                <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs sm:text-sm">
                            <thead class="bg-[#F8FAFC] border-b border-slate-200 text-[11px] uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Job Ref</th>
                                    <th class="px-4 py-3 font-bold">Activity</th>
                                    <th class="px-4 py-3 font-bold">Amount</th>
                                    <th class="px-4 py-3 font-bold">Date</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($recentTransactions as $tx)
                                    @php
                                        $txLabel = match ($tx->type) {
                                            'hold' => 'Safe Payment Hold',
                                            'release' => 'Paid to Artisan',
                                            'refund' => 'Refunded',
                                            'callout_fee' => 'Transport Fee (GHS 20)',
                                            default => ucfirst(str_replace('_', ' ', $tx->type)),
                                        };
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                            {{ $tx->serviceJob?->job_reference ?? '—' }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold
                                                @if($tx->type === 'release') bg-green-100 text-[#166534]
                                                @elseif($tx->type === 'refund') bg-blue-100 text-blue-900
                                                @elseif($tx->type === 'callout_fee') bg-amber-100 text-amber-950
                                                @else bg-slate-100 text-slate-800 @endif">
                                                {{ $txLabel }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 font-extrabold text-slate-900 whitespace-nowrap">
                                            GHS {{ number_format((float) $tx->amount_ghs, 2) }}
                                        </td>
                                        <td class="px-4 py-3 text-xs text-slate-500 whitespace-nowrap">
                                            {{ $tx->created_at?->format('d M Y H:i') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>

        {{-- 24-Hour Support Check & 7-Day Warranty Claims --}}
        <section id="disputes" class="scroll-mt-20 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-extrabold text-slate-900">24-Hour Support &amp; Warranty</h2>
                @if($counts['sla_breached'] > 0)
                    <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-red-600 text-white">
                        {{ $counts['sla_breached'] }} Overdue (&ge; {{ $disputeSlaHours }}h)
                    </span>
                @endif
            </div>

            @if($disputedJobs->isEmpty() && $warrantyClaimJobs->isEmpty())
                <div class="bg-white border border-slate-200 rounded-2xl p-6 text-center text-sm text-slate-600">
                    No open support issues or warranty claims right now.
                </div>
            @else
                <div class="space-y-3">
                    @foreach($disputedJobs as $disputedJob)
                        @php $breached = $disputedJob->isDisputeSlaBreached(); @endphp
                        <div class="bg-white border {{ $breached ? 'border-red-300' : 'border-amber-200' }} rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-extrabold text-slate-700">{{ $disputedJob->job_reference }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold {{ $breached ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-900' }}">
                                        {{ $breached ? 'Overdue (24-Hour Support Check)' : '24-Hour Support Check' }}
                                    </span>
                                </div>
                                <p class="text-sm font-bold text-slate-900 mt-1">
                                    {{ $disputedJob->trade }} ({{ $disputedJob->area }}) — {{ $disputedJob->customer->name }} &amp; {{ $disputedJob->artisan->name }}
                                </p>
                                <p class="text-xs text-slate-600 mt-0.5">{{ $disputedJob->dispute_reason }}</p>
                            </div>
                            <a href="{{ route('jobs.show', $disputedJob) }}"
                               class="px-3.5 py-2 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-xs font-bold shrink-0 text-center">
                                Open Job
                            </a>
                        </div>
                    @endforeach

                    @foreach($warrantyClaimJobs as $warrantyJob)
                        <div class="bg-white border border-green-200 rounded-2xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-extrabold text-slate-700">{{ $warrantyJob->job_reference }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold bg-green-100 text-[#166534]">
                                        7-Day Warranty
                                    </span>
                                </div>
                                <p class="text-sm font-bold text-slate-900 mt-1">
                                    {{ $warrantyJob->trade }} ({{ $warrantyJob->area }}) — {{ $warrantyJob->customer->name }}
                                </p>
                                <p class="text-xs text-slate-600 mt-0.5">{{ $warrantyJob->warranty_claim_reason }}</p>
                            </div>
                            <a href="{{ route('jobs.show', $warrantyJob) }}"
                               class="px-3.5 py-2 rounded-xl bg-white border border-[#166534] text-[#166534] hover:bg-green-50 text-xs font-bold shrink-0 text-center">
                                Open Job
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Artisan MoMo Payouts --}}
        <section id="payouts" class="scroll-mt-20 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-extrabold text-slate-900">Artisan MoMo Payouts</h2>
                <span class="px-3 py-1 rounded-full text-xs font-extrabold {{ $counts['pending_payouts'] > 0 ? 'bg-amber-100 text-amber-950' : 'bg-green-50 text-[#166534]' }}">
                    {{ $counts['pending_payouts'] }} Ready to Pay
                </span>
            </div>

            @if($workerPayouts->isEmpty())
                <div class="bg-white border border-slate-200 rounded-2xl p-6 text-center text-sm text-slate-600">
                    Completed jobs ready for MoMo payout will show up here.
                </div>
            @else
                <div class="bg-white border border-slate-200 rounded-2xl shadow-xs overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs sm:text-sm">
                            <thead class="bg-[#F8FAFC] border-b border-slate-200 text-[11px] uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-4 py-3 font-bold">Job Ref</th>
                                    <th class="px-4 py-3 font-bold">Artisan &amp; MoMo</th>
                                    <th class="px-4 py-3 font-bold">Amount</th>
                                    <th class="px-4 py-3 font-bold">Status</th>
                                    <th class="px-4 py-3 font-bold">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($workerPayouts as $payout)
                                    <tr>
                                        <td class="px-4 py-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                            {{ $payout->serviceJob?->job_reference ?? '—' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="font-bold text-slate-900">{{ $payout->artisan?->name }}</p>
                                            <p class="text-xs text-slate-600">
                                                {{ $payout->providerLabel() }} &bull; <span class="font-mono">{{ $payout->momo_number ?: 'No MoMo yet' }}</span>
                                            </p>
                                        </td>
                                        <td class="px-4 py-3 font-extrabold text-[#166534] whitespace-nowrap">
                                            GHS {{ number_format((float) $payout->amount_ghs, 2) }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold
                                                {{ $payout->status === 'paid_out' ? 'bg-green-100 text-[#166534]' : 'bg-amber-100 text-amber-900' }}">
                                                {{ $payout->status === 'paid_out' ? 'Paid to MoMo' : 'Waiting' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            @if($payout->status === 'pending_payout')
                                                <form method="POST" action="{{ route('admin.payouts.reconcile', $payout) }}" class="flex items-center gap-2">
                                                    @csrf
                                                    <input type="text" name="payout_reference" placeholder="MoMo Ref (opt.)"
                                                           class="w-32 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-mono">
                                                    <button type="submit"
                                                            class="px-3 py-1.5 rounded-lg bg-[#166534] hover:bg-[#14532d] text-white text-xs font-bold cursor-pointer">
                                                        Pay Worker
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-xs font-semibold text-slate-500">Paid {{ $payout->paid_out_at?->format('d M Y') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </section>
    </div>
@endsection
