@extends('layouts.app')

@section('title', 'MoMo Wallet')

@section('content')
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">Your MoMo Wallet</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Save your MoMo number and track your take-home pay from finished jobs.
                </p>
            </div>
            <a href="{{ route('jobs.index') }}"
               class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-white border border-slate-300 text-slate-800 text-sm font-bold shrink-0">
                &larr; My Jobs
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="bg-white border border-amber-200 rounded-2xl p-5 shadow-xs">
                <p class="text-xs font-bold text-amber-900">Waiting for Payout</p>
                <p class="text-2xl font-extrabold text-slate-900 mt-1">GHS {{ number_format($pendingTotal, 2) }}</p>
            </div>
            <div class="bg-white border border-green-200 rounded-2xl p-5 shadow-xs">
                <p class="text-xs font-bold text-[#166534]">Total Paid to MoMo</p>
                <p class="text-2xl font-extrabold text-[#166534] mt-1">GHS {{ number_format($paidOutTotal, 2) }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs">
                <h2 class="text-base font-extrabold text-slate-900 mb-4">Your Mobile Money Number</h2>

                @if($errors->any())
                    <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-3 text-xs text-red-800">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('wallet.update') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="momo_provider" class="block text-xs font-bold text-slate-700 mb-1.5">Network</label>
                        <select id="momo_provider" name="momo_provider" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-900 focus:border-[#166534] focus:outline-none">
                            <option value="">Choose network...</option>
                            @foreach($providers as $key => $label)
                                <option value="{{ $key }}" @selected(old('momo_provider', $profile->momo_provider) === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="momo_number" class="block text-xs font-bold text-slate-700 mb-1.5">Phone Number (MoMo)</label>
                        <input type="tel" inputmode="tel" id="momo_number" name="momo_number" value="{{ old('momo_number', $profile->momo_number) }}" required placeholder="024 123 4567"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
                    </div>

                    <div>
                        <label for="momo_account_name" class="block text-xs font-bold text-slate-700 mb-1.5">Name on MoMo Account</label>
                        <input type="text" id="momo_account_name" name="momo_account_name" value="{{ old('momo_account_name', $profile->momo_account_name) }}" required placeholder="Name on your MoMo SIM"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold shadow-xs transition cursor-pointer">
                        Save Wallet
                    </button>
                </form>
            </div>

            <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
                <h2 class="text-base font-extrabold text-slate-900">Your Earnings</h2>
                @if($payouts->isEmpty())
                    <p class="text-sm text-slate-600 bg-[#F8FAFC] border border-slate-200 rounded-xl p-6 text-center">
                        Your finished job payouts will show up here.
                    </p>
                @else
                    <div class="space-y-3">
                        @foreach($payouts as $payout)
                            <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-extrabold text-slate-700">{{ $payout->serviceJob?->job_reference }}</span>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $payout->status === 'paid_out' ? 'bg-green-100 text-[#166534]' : 'bg-amber-100 text-amber-900' }}">
                                            {{ $payout->status === 'paid_out' ? 'Paid to MoMo' : 'Waiting' }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-600 mt-1">{{ $payout->providerLabel() }} &bull; {{ $payout->momo_number ?: 'Add MoMo number' }}</p>
                                </div>
                                <p class="text-lg font-extrabold text-[#166534] shrink-0">GHS {{ number_format((float) $payout->amount_ghs, 2) }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
