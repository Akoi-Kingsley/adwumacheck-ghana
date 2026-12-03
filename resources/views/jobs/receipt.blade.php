<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $job->job_reference }} — AdwumaCheck Ghana</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { size: A4; margin: 16mm; }
        @media print {
            .no-print { display: none !important; }
            body { background: #FFFFFF !important; }
        }
    </style>
</head>
<body class="bg-[#F8FAFC] text-slate-900 antialiased p-4 sm:p-8">
    <div class="max-w-3xl mx-auto">
        <div class="no-print flex flex-wrap items-center justify-between gap-2 mb-5">
            <a href="{{ route('jobs.show', $job) }}" class="text-sm font-bold text-[#166534] hover:underline">
                &larr; Back to Job
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('jobs.receipt', [$job, 'format' => 'pdf']) }}"
                   class="px-4 py-2 rounded-xl bg-[#166534] text-white text-xs sm:text-sm font-bold">
                    Download PDF
                </a>
                <button type="button" onclick="window.print()"
                        class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-800 text-xs sm:text-sm font-bold cursor-pointer">
                    Print
                </button>
            </div>
        </div>

        <article class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-10 shadow-xs space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-200">
                <div class="flex items-center gap-3">
                    <x-logo :size="52" />
                    <span class="text-xl font-extrabold text-[#166534]">AdwumaCheck Ghana</span>
                </div>
                <div class="sm:text-right">
                    <p class="text-xs font-extrabold uppercase tracking-wide text-slate-500">Job Receipt</p>
                    <p class="font-mono text-base font-extrabold text-slate-900">{{ $job->job_reference }}</p>
                    <p class="text-xs text-slate-500">{{ now()->format('d M Y, H:i') }} GMT</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-4 space-y-1">
                    <p class="text-[11px] font-bold uppercase text-slate-500">Customer</p>
                    <p class="font-extrabold text-slate-900">{{ $job->customer->name }}</p>
                    <p class="text-xs text-slate-600">{{ $job->customer->phone }}</p>
                    <p class="text-xs text-slate-700 pt-1">{{ $job->area }} &bull; GPS: <span class="font-mono font-bold">{{ $job->ghanapost_gps }}</span></p>
                </div>
                <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-4 space-y-1">
                    <p class="text-[11px] font-bold uppercase text-slate-500">ID Checked Artisan</p>
                    <p class="font-extrabold text-slate-900">{{ $job->artisan->name }}</p>
                    <p class="text-xs font-bold text-[#166534]">{{ $job->trade }}</p>
                    <p class="text-xs text-slate-600">{{ $job->artisan->phone }} &bull; Ghana Card ID: {{ $job->artisan->artisanProfile?->ghana_card_number ?? 'ID Checked' }}</p>
                </div>
            </div>

            <div>
                <h2 class="text-xs font-extrabold uppercase tracking-wide text-slate-500 mb-2">Safe Payment Hold Summary</h2>
                <table class="w-full text-sm border border-slate-200 rounded-xl overflow-hidden">
                    <tbody class="divide-y divide-slate-200">
                        <tr>
                            <td class="px-4 py-2.5 text-slate-700">Workmanship</td>
                            <td class="px-4 py-2.5 text-right font-bold">GHS {{ number_format((float) $job->quoted_amount_ghs, 2) }}</td>
                        </tr>
                        <tr>
                            <td class="px-4 py-2.5 text-slate-700">Service Fee</td>
                            <td class="px-4 py-2.5 text-right font-semibold">GHS {{ number_format((float) $job->platform_fee_ghs, 2) }}</td>
                        </tr>
                        @if((float) $job->fee_discount_ghs > 0)
                            <tr class="bg-amber-50">
                                <td class="px-4 py-2.5 font-bold text-amber-950">Promo ({{ $job->promo_code }})</td>
                                <td class="px-4 py-2.5 text-right font-bold text-amber-950">- GHS {{ number_format((float) $job->fee_discount_ghs, 2) }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="px-4 py-2.5 text-slate-700">Extra Materials</td>
                            <td class="px-4 py-2.5 text-right font-bold">GHS {{ number_format((float) $job->approvedChangeOrdersTotalGhs(), 2) }}</td>
                        </tr>
                        <tr class="bg-green-50">
                            <td class="px-4 py-3 font-extrabold text-[#166534]">Total Safe Payment Hold</td>
                            <td class="px-4 py-3 text-right font-extrabold text-[#166534]">GHS {{ number_format((float) $job->totalLockedEscrowGhs(), 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @if($job->warranty_expires_at)
                <div class="rounded-xl bg-green-50 border border-green-200 px-4 py-3 text-xs font-bold text-[#166534]">
                    7-Day Workmanship Warranty Active Until: {{ $job->warranty_expires_at->format('d M Y, H:i') }}
                </div>
            @endif

            <div>
                <h2 class="text-xs font-extrabold uppercase tracking-wide text-slate-500 mb-2">Payment History</h2>
                <div class="space-y-2">
                    @foreach($job->escrowTransactions as $tx)
                        @php
                            $txName = match ($tx->type) {
                                'hold' => 'Safe Payment Hold',
                                'release' => 'Paid to Artisan',
                                'refund' => 'Refunded',
                                'callout_fee' => 'Transport Fee (GHS 20)',
                                default => ucfirst(str_replace('_', ' ', $tx->type)),
                            };
                        @endphp
                        <div class="flex items-center justify-between text-xs border border-slate-200 rounded-lg px-3.5 py-2">
                            <span><strong>{{ $txName }}</strong> &bull; <span class="font-mono text-slate-500">{{ $tx->gateway_reference }}</span></span>
                            <span class="font-extrabold">GHS {{ number_format((float) $tx->amount_ghs, 2) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </article>
    </div>
</body>
</html>
