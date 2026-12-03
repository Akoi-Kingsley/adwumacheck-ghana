@extends('layouts.app')

@section('title', $user->isArtisan() ? 'My Jobs' : 'My Bookings')

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">
                    @if($user->isAdmin())
                        All Bookings
                    @elseif($user->isArtisan())
                        My Jobs
                    @else
                        My Bookings
                    @endif
                </h1>
                <p class="text-sm text-slate-600 mt-1">
                    Follow your bookings, safety codes, and 7-day warranty here.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($user->isCustomer())
                    <a href="{{ route('addresses.index') }}"
                       class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-800 hover:bg-slate-50 text-sm font-bold transition">
                        My Addresses
                    </a>
                @endif
                @if($user->isArtisan())
                    <a href="{{ route('wallet.show') }}"
                       class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 hover:bg-amber-100 text-sm font-bold transition">
                        MoMo Wallet
                    </a>
                @endif
                <a href="{{ route('home') }}"
                   class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold shadow-xs transition">
                    Find Artisans
                </a>
            </div>
        </div>

        @if($user->isArtisan() && $user->artisanProfile && ! $user->artisanProfile->isVerified())
            <div class="rounded-2xl bg-amber-50 border border-amber-200 p-4 text-sm text-amber-950">
                <strong>{{ $user->artisanProfile->vetting_status === 'pending' ? 'ID Under Review' : 'ID Declined' }}:</strong>
                We are checking your Ghana Card ID ({{ $user->artisanProfile->ghana_card_number }}) before showing your profile to customers.
            </div>
        @endif

        {{-- One-Tap "Available for Jobs Today" Toggle for Artisans --}}
        @if($user->isArtisan() && $user->artisanProfile)
            @php $isAvailableToday = (bool) $user->artisanProfile->is_available; @endphp
            <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full {{ $isAvailableToday ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900">Available for Jobs Today</h2>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $isAvailableToday ? 'bg-emerald-50 text-[#166534] border border-emerald-200' : 'bg-slate-100 text-slate-600' }}">
                            {{ $isAvailableToday ? 'ON' : 'OFF' }}
                        </span>
                    </div>
                    <p class="text-xs sm:text-sm text-slate-600 mt-1">
                        {{ $isAvailableToday ? 'Customers filtering by Available Today can find and book you right now.' : 'You are currently hidden from Available Today searches. Tap to go available.' }}
                    </p>
                </div>

                <form method="POST" action="{{ route('artisan.availability.toggle') }}" class="shrink-0">
                    @csrf
                    <input type="hidden" name="is_available" value="{{ $isAvailableToday ? '0' : '1' }}">
                    <button type="submit"
                            role="switch"
                            aria-checked="{{ $isAvailableToday ? 'true' : 'false' }}"
                            aria-label="Toggle Available for Jobs Today"
                            class="inline-flex items-center gap-3 px-4 py-2.5 min-h-[44px] rounded-xl border text-xs sm:text-sm font-bold transition cursor-pointer {{ $isAvailableToday ? 'bg-[#166534] border-[#166534] text-white hover:bg-[#14532d]' : 'bg-[#F8FAFC] border-slate-300 text-slate-800 hover:bg-slate-100' }}">
                        <span class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition {{ $isAvailableToday ? 'bg-emerald-400/50' : 'bg-slate-300' }}">
                            <span class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow-xs transition {{ $isAvailableToday ? 'translate-x-4.5' : 'translate-x-1' }}"></span>
                        </span>
                        <span>{{ $isAvailableToday ? 'Turn Off' : 'Turn On' }}</span>
                    </button>
                </form>
            </div>
        @endif

        {{-- My Saved Artisans --}}
        @if($user->isCustomer() && $favoriteArtisans->isNotEmpty())
            <section class="space-y-3">
                <h2 class="text-lg font-extrabold text-slate-900">My Saved Artisans ({{ $favoriteArtisans->count() }})</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($favoriteArtisans as $fav)
                        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-xs flex flex-col justify-between gap-3">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-base font-extrabold text-slate-900">{{ $fav->user->name }}</h3>
                                    <form method="POST" action="{{ route('favorites.toggle', $fav) }}">
                                        @csrf
                                        <button type="submit" class="text-xs font-bold text-slate-400 hover:text-red-600 cursor-pointer">
                                            Remove
                                        </button>
                                    </form>
                                </div>
                                <p class="text-xs font-bold text-[#166534] mt-0.5">{{ $fav->trade }}</p>
                                <p class="text-xs text-slate-600 mt-1">{{ $fav->primary_area }} • GHS {{ number_format((float) $fav->starting_price_ghs, 0) }}–{{ number_format((float) $fav->max_estimate_ghs, 0) }}</p>
                            </div>
                            <a href="{{ route('book.create', $fav) }}"
                               class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-xs font-bold transition">
                                Book Now
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Jobs List --}}
        @if($jobs->isEmpty())
            <div class="bg-white border border-slate-200 rounded-2xl p-10 text-center">
                <p class="text-base font-bold text-slate-900">No bookings yet.</p>
                <p class="text-sm text-slate-600 mt-1">
                    @if($user->isArtisan())
                        New customer jobs will show up right here once booked.
                    @else
                        Pick an ID Checked artisan near you to start your first booking.
                    @endif
                </p>
                @if(! $user->isArtisan())
                    <a href="{{ route('home') }}"
                       class="inline-flex items-center justify-center mt-5 px-5 py-2.5 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold transition">
                        Find Artisans
                    </a>
                @endif
            </div>
        @else
            <div class="space-y-5">
                @foreach($jobs as $job)
                    @php
                        $step = $job->progressStep();
                        $isQuotePhase = $job->isQuotePhase();
                        $isFundedActive = $job->isFundedOrActive();
                        $isClosedSpecial = in_array($job->status, ['cancelled', 'disputed'], true);
                        $steps = [
                            1 => '1. Safe Payment Hold',
                            2 => '2. On The Way (Gate Code)',
                            3 => '3. Work in Progress',
                            4 => '4. Give 4-Digit Finish Code',
                        ];
                    @endphp
                    <div class="bg-white border border-slate-200 hover:border-[#166534] rounded-2xl p-5 shadow-xs transition space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-extrabold text-slate-500">{{ $job->job_reference }}</span>
                                    @if($job->preferred_window)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                            {{ $job->preferred_window }}
                                        </span>
                                    @endif
                                    @if($job->isWarrantyActive())
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-green-100 text-[#166534] border border-green-200">
                                            7-Day Workmanship Warranty Active
                                        </span>
                                    @elseif($isQuotePhase)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                            {{ $job->statusLabel() }}
                                        </span>
                                    @elseif($isClosedSpecial)
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $job->status === 'disputed' ? 'bg-red-100 text-red-800' : 'bg-slate-200 text-slate-700' }}">
                                            {{ $job->statusLabel() }}
                                        </span>
                                    @endif
                                </div>
                                <h2 class="text-base sm:text-lg font-extrabold text-slate-900 mt-1">
                                    {{ $job->trade }} — {{ $job->area }}
                                </h2>
                                <p class="text-xs sm:text-sm text-slate-600 mt-1 line-clamp-2">
                                    {{ $job->problem_description }}
                                </p>
                                <p class="text-xs text-slate-500 mt-2">
                                    {{ $job->customer->name }} &bull; {{ $job->artisan->name }} &bull; <span class="font-mono">{{ $job->ghanapost_gps }}</span>
                                </p>
                            </div>

                            <div class="sm:text-right shrink-0 flex flex-col sm:items-end gap-2">
                                @if($job->status === 'quote_requested')
                                    <p class="text-sm font-extrabold text-amber-900">Awaiting Custom Price</p>
                                @elseif($job->status === 'quote_sent')
                                    <p class="text-lg font-extrabold text-[#166534]">
                                        GHS {{ number_format((float) $job->quoted_amount_ghs, 2) }}
                                    </p>
                                @else
                                    <p class="text-lg font-extrabold text-[#166534]">
                                        GHS {{ number_format((float) $job->totalLockedEscrowGhs(), 2) }}
                                    </p>
                                @endif

                                <div class="flex flex-wrap items-center gap-2">
                                    @if($user->isCustomer() && $isFundedActive)
                                        @if(! empty($job->artisan->phone))
                                            <a href="tel:{{ $job->artisan->phone }}"
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-[#166534] text-[#166534] hover:bg-emerald-50 text-xs font-bold transition">
                                                Call Artisan
                                            </a>
                                        @endif
                                        <a href="{{ $job->whatsappShareUrl() }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="px-3 py-1.5 rounded-lg bg-green-50 border border-green-200 text-[#166534] hover:bg-green-100 text-xs font-bold transition">
                                            Share on WhatsApp
                                        </a>
                                        <a href="{{ route('jobs.show', $job) }}#need-help"
                                           class="px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-amber-950 hover:bg-amber-100 text-xs font-bold transition">
                                            Need Help?
                                        </a>
                                    @elseif($isFundedActive)
                                        <a href="{{ $job->whatsappShareUrl() }}"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="px-3 py-1.5 rounded-lg bg-green-50 border border-green-200 text-[#166534] hover:bg-green-100 text-xs font-bold transition">
                                            Share on WhatsApp
                                        </a>
                                    @endif

                                    @if($user->isCustomer() && $job->status === 'completed' && $job->artisan->artisanProfile?->isVerified())
                                        <a href="{{ route('book.create', ['artisan' => $job->artisan->artisanProfile, 'rebook' => $job->id]) }}"
                                           class="px-3.5 py-1.5 rounded-lg bg-amber-50 border border-amber-300 text-amber-950 hover:bg-amber-100 text-xs font-extrabold transition">
                                            Book Again
                                        </a>
                                    @endif
                                    <a href="{{ route('jobs.show', $job) }}"
                                       class="px-3.5 py-1.5 rounded-lg bg-[#166534] hover:bg-[#14532d] text-white text-xs font-bold transition">
                                        Open Job
                                    </a>
                                </div>
                            </div>
                        </div>

                        {{-- Artisan Inline Custom Quote Entry --}}
                        @if($user->isArtisan() && $isQuotePhase)
                            <div class="pt-3 border-t border-slate-100">
                                <form method="POST" action="{{ route('jobs.quote.store', $job) }}" class="flex flex-col sm:flex-row sm:items-center gap-2.5 bg-amber-50/70 border border-amber-200 rounded-xl p-3">
                                    @csrf
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-bold text-amber-950">
                                            {{ $job->status === 'quote_sent' ? 'Update Custom Price Quote (GHS)' : 'Enter Your Custom Price (GHS)' }}
                                        </p>
                                        <p class="text-[11px] text-slate-600">Customer will review and lock this amount in Safe Payment Hold.</p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <input type="number"
                                               step="0.01"
                                               min="20"
                                               max="50000"
                                               name="quoted_amount_ghs"
                                               required
                                               value="{{ $job->quoted_amount_ghs > 0 ? number_format((float) $job->quoted_amount_ghs, 2, '.', '') : '' }}"
                                               placeholder="e.g. 650"
                                               class="w-32 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm font-bold text-slate-900 focus:border-[#166534] focus:outline-none">
                                        <button type="submit"
                                                class="px-4 py-2 rounded-lg bg-[#166534] hover:bg-[#14532d] text-white text-xs font-bold transition cursor-pointer">
                                            Send Price
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @endif

                        {{-- Customer One-Click Safe Payment Hold Lock for Custom Price --}}
                        @if($user->isCustomer() && $job->status === 'quote_sent')
                            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-emerald-50/70 border border-emerald-200 rounded-xl p-3.5">
                                <div class="min-w-0">
                                    <p class="text-xs sm:text-sm font-bold text-[#166534]">
                                        Custom Price Ready: GHS {{ number_format((float) $job->quoted_amount_ghs, 2) }}
                                    </p>
                                    <p class="text-xs text-slate-700 mt-0.5">
                                        {{ $job->nextStepGuidance() }}
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('jobs.quote.accept', $job) }}" class="shrink-0">
                                    @csrf
                                    <button type="submit"
                                            class="px-4 py-2.5 min-h-[44px] rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-xs sm:text-sm font-bold transition cursor-pointer">
                                        Lock GHS {{ number_format((float) $job->customerBaseDepositGhs(), 2) }} in Safe Hold
                                    </button>
                                </form>
                            </div>
                        @endif

                        {{-- 4-Step Visual Progress Bar --}}
                        @if(! $isClosedSpecial && ! $isQuotePhase)
                            <div class="pt-3 border-t border-slate-100 space-y-2.5">
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                    @foreach($steps as $num => $label)
                                        @php
                                            $reached = $step >= $num;
                                            $current = $step === $num;
                                        @endphp
                                        <div class="rounded-xl px-3 py-2 border text-xs font-bold leading-snug
                                            {{ $reached ? 'bg-green-50 border-green-300 text-[#166534]' : 'bg-[#F8FAFC] border-slate-200 text-slate-400' }}
                                            {{ $current ? 'ring-1 ring-[#166534]' : '' }}">
                                            {{ $label }}
                                        </div>
                                    @endforeach
                                </div>
                                <p class="text-xs font-medium text-slate-600">
                                    {{ $job->nextStepGuidance() }}
                                </p>
                            </div>
                        @elseif($isQuotePhase && ! ($user->isCustomer() && $job->status === 'quote_sent'))
                            <p class="pt-2 border-t border-slate-100 text-xs font-medium text-slate-600">
                                {{ $job->nextStepGuidance() }}
                            </p>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
