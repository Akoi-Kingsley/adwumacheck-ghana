@extends('layouts.app')

@section('title', 'Job ' . $job->job_reference)

@push('styles')
    @if($job->latitude && $job->longitude)
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
        <style>
            #job-location-map {
                height: 230px;
                width: 100%;
                z-index: 1;
            }
        </style>
    @endif
@endpush

@section('content')
    @php
        $step = $job->progressStep();
        $isQuotePhase = $job->isQuotePhase();
        $isActiveJob = $job->isFundedOrActive();
        $steps = [
            1 => '1. Safe Payment Hold',
            2 => '2. On The Way (Gate Code)',
            3 => '3. Work in Progress',
            4 => '4. Give 4-Digit Finish Code',
        ];
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-24 md:pb-8">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('jobs.index') }}" class="text-sm font-semibold text-[#166534] hover:underline">
                &larr; Back to Bookings
            </a>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('jobs.receipt', $job) }}"
                   class="px-3 py-1.5 rounded-lg bg-white border border-slate-300 text-slate-800 hover:bg-slate-50 text-xs font-bold transition">
                    View Receipt
                </a>
                <a href="{{ route('jobs.receipt', [$job, 'format' => 'pdf']) }}"
                   class="px-3 py-1.5 rounded-lg bg-green-50 border border-green-200 text-[#166534] hover:bg-green-100 text-xs font-bold transition">
                    Download PDF
                </a>
                @if($isCustomer && $job->status === 'completed' && $job->artisan->artisanProfile?->isVerified())
                    <a href="{{ route('book.create', ['artisan' => $job->artisan->artisanProfile, 'rebook' => $job->id]) }}"
                       class="px-3.5 py-1.5 rounded-lg bg-amber-50 border border-amber-300 text-amber-950 hover:bg-amber-100 text-xs font-extrabold transition">
                        Book Again
                    </a>
                @endif
                <span class="font-mono text-xs font-bold px-3 py-1 rounded-full bg-white border border-slate-200 text-slate-700">
                    {{ $job->job_reference }}
                </span>
            </div>
        </div>

        {{-- 4-Step Visual Progress Bar --}}
        <div class="bg-white border border-slate-200 rounded-2xl p-5 mb-6 shadow-xs space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach($steps as $num => $label)
                    @php
                        $reached = ! in_array($job->status, ['cancelled', 'disputed'], true) && $step >= $num;
                        $current = ! in_array($job->status, ['cancelled', 'disputed'], true) && $step === $num;
                    @endphp
                    <div class="rounded-xl p-3 border flex items-center gap-2.5
                        {{ $reached ? 'bg-green-50 border-green-300 text-[#166534]' : 'bg-[#F8FAFC] border-slate-200 text-slate-400' }}
                        {{ $current ? 'ring-2 ring-[#166534]/30' : '' }}">
                        <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-extrabold shrink-0
                            {{ $reached ? 'bg-[#166534] text-white' : 'bg-slate-200 text-slate-500' }}">
                            {{ $reached && ($step > $num || $job->status === 'completed') ? '✓' : $num }}
                        </span>
                        <span class="text-xs font-extrabold leading-snug">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
            <p class="text-xs sm:text-sm font-medium text-slate-700 pt-1">
                {{ $job->nextStepGuidance() }}
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left Column --}}
            <div class="lg:col-span-7 space-y-6 min-w-0">
                {{-- Job Overview Card --}}
                <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs">
                    <div class="flex flex-wrap items-start justify-between gap-3 pb-4 border-b border-slate-200">
                        <div>
                            <h1 class="text-xl font-extrabold text-slate-900">{{ $job->trade }}</h1>
                            <p class="text-sm font-semibold text-slate-600 mt-0.5">
                                {{ $job->area }} &bull; GPS: <span class="font-mono text-slate-900">{{ $job->ghanapost_gps }}</span>
                            </p>
                            @if($job->preferred_window)
                                <p class="mt-1.5 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                    Preferred Time: {{ $job->preferred_window }}
                                </p>
                            @endif
                        </div>
                        @if($isActiveJob)
                            <div class="flex flex-wrap items-center gap-2">
                                @if($isCustomer && ! empty($job->artisan->phone))
                                    <a href="tel:{{ $job->artisan->phone }}"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-xs font-extrabold transition">
                                        Call Artisan
                                    </a>
                                @endif
                                <a href="{{ $job->whatsappShareUrl() }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-green-50 border border-green-300 text-[#166534] hover:bg-green-100 text-xs font-extrabold transition">
                                    Share Artisan Details on WhatsApp
                                </a>
                                @if($isCustomer)
                                    <a href="#need-help"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 hover:bg-amber-100 text-xs font-extrabold transition">
                                        Need Help?
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>

                    @if($job->is_third_party_booking)
                        <div class="mt-4 rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs sm:text-sm text-amber-950">
                            <strong>Booking for Someone Else:</strong> {{ $job->onsite_contact_name }} ({{ $job->onsite_contact_phone }}) has the 4-digit gate code, while only you hold the 4-digit finish code.
                        </div>
                    @endif

                    @if($job->status === 'disputed')
                        <div class="mt-4 rounded-xl bg-red-50 border border-red-200 p-3.5 text-xs sm:text-sm text-red-900">
                            <strong>24-Hour Support Check:</strong> {{ $job->dispute_reason }}
                        </div>
                    @endif

                    @if($job->status === 'cancelled' && $job->cancellation_reason)
                        <div class="mt-4 rounded-xl bg-slate-100 border border-slate-300 p-3.5 text-xs sm:text-sm text-slate-800">
                            <strong>Cancelled:</strong> {{ $job->cancellation_reason }}
                        </div>
                    @endif

                    <div class="mt-4 space-y-4">
                        <div>
                            <h2 class="text-xs font-bold uppercase tracking-wide text-slate-500 mb-1">What needs fixing</h2>
                            <p class="text-sm text-slate-800 leading-relaxed bg-[#F8FAFC] border border-slate-200 rounded-xl p-3.5">
                                {{ $job->problem_description }}
                            </p>
                        </div>

                        @if($job->voice_note_path)
                            <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5">
                                <p class="text-xs font-bold text-slate-700 mb-2">Voice Note</p>
                                <audio controls class="w-full h-10" src="{{ route('jobs.voice-note.show', $job) }}">
                                    Your browser does not support audio playback.
                                </audio>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5">
                                <span class="block text-[11px] font-bold uppercase text-slate-500">Customer</span>
                                <span class="block font-bold text-slate-900 mt-0.5">{{ $job->customer->name }}</span>
                                <span class="block text-xs text-slate-600">{{ $job->customer->phone }}</span>
                            </div>
                            <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5">
                                <span class="block text-[11px] font-bold uppercase text-slate-500">ID Checked Artisan</span>
                                <span class="block font-bold text-slate-900 mt-0.5">{{ $job->artisan->name }}</span>
                                <span class="block text-xs text-slate-600">
                                    {{ $isQuotePhase ? 'Phone revealed once payment is locked' : $job->artisan->phone }}
                                </span>
                            </div>
                        </div>

                        @if($job->latitude && $job->longitude)
                            <div class="rounded-xl overflow-hidden border border-slate-200">
                                <div id="job-location-map"></div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Custom Price Quote Workflow Card --}}
                @if($isQuotePhase)
                    <div class="bg-white border border-amber-300 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-base font-extrabold text-slate-900">{{ $job->statusLabel() }}</h2>
                            @if($job->status === 'quote_sent')
                                <span class="text-lg font-extrabold text-[#166534]">
                                    GHS {{ number_format((float) $job->quoted_amount_ghs, 2) }}
                                </span>
                            @endif
                        </div>

                        @if($isArtisan)
                            <p class="text-xs sm:text-sm text-slate-600">
                                Enter your exact GHS workmanship price for this job. Once you send it, {{ $job->customer->name }} can lock the payment into Safe Payment Hold in one click.
                            </p>
                            <form method="POST" action="{{ route('jobs.quote.store', $job) }}" class="flex flex-col sm:flex-row sm:items-center gap-3">
                                @csrf
                                <div class="relative flex-1">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-extrabold text-slate-500">GHS</span>
                                    <input type="number"
                                           step="0.01"
                                           min="20"
                                           max="50000"
                                           name="quoted_amount_ghs"
                                           required
                                           value="{{ old('quoted_amount_ghs', $job->quoted_amount_ghs > 0 ? number_format((float) $job->quoted_amount_ghs, 2, '.', '') : '') }}"
                                           placeholder="e.g. 650.00"
                                           class="w-full rounded-xl border border-slate-300 bg-white pl-12 pr-3 py-2.5 text-sm font-bold text-slate-900 focus:border-[#166534] focus:outline-none">
                                </div>
                                <button type="submit"
                                        class="px-5 py-2.5 min-h-[44px] rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold transition cursor-pointer shrink-0">
                                    {{ $job->status === 'quote_sent' ? 'Update Price Quote' : 'Send Price Quote' }}
                                </button>
                            </form>
                        @elseif($isCustomer && $job->status === 'quote_sent')
                            <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                                {{ $job->artisan->name }} quoted <strong>GHS {{ number_format((float) $job->quoted_amount_ghs, 2) }}</strong> for workmanship. Lock this amount into Safe Payment Hold to confirm your booking and get your 4-digit codes.
                            </p>
                            <form method="POST" action="{{ route('jobs.quote.accept', $job) }}">
                                @csrf
                                <button type="submit"
                                        class="w-full sm:w-auto px-5 py-3 min-h-[48px] rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-extrabold shadow-xs transition cursor-pointer">
                                    Lock GHS {{ number_format((float) $job->customerBaseDepositGhs(), 2) }} in Safe Payment Hold
                                </button>
                            </form>
                        @else
                            <p class="text-xs sm:text-sm text-slate-600">
                                Your free quote request has been sent. No money is locked yet — we will notify you as soon as {{ $job->artisan->name }} enters a price.
                            </p>
                        @endif
                    </div>
                @endif

                {{-- Simple 1–5 Star Rating & One-Line Review After Completion --}}
                @if($job->status === 'completed')
                    <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-base font-extrabold text-slate-900">
                                {{ $job->rating ? 'Customer Rating' : 'Rate ' . $job->artisan->name }}
                            </h2>
                            @if($job->rating)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                    {{ $job->rating }}.0 ★
                                </span>
                            @endif
                        </div>

                        @if($job->rating)
                            <div class="space-y-1.5">
                                <div class="flex items-center gap-1 text-amber-500 text-lg leading-none" aria-label="{{ $job->rating }} out of 5 stars">
                                    @for($star = 1; $star <= 5; $star++)
                                        <span class="{{ $star <= $job->rating ? 'text-amber-500' : 'text-slate-200' }}">★</span>
                                    @endfor
                                </div>
                                @if($job->review_comment)
                                    <p class="text-sm text-slate-700 leading-relaxed">{{ $job->review_comment }}</p>
                                @else
                                    <p class="text-xs text-slate-500">Rated {{ $job->rating }} out of 5 stars.</p>
                                @endif
                            </div>
                        @elseif($isCustomer)
                            <p class="text-xs sm:text-sm text-slate-600">
                                How did {{ $job->artisan->name }} do? Tap a star and add a short note if you like.
                            </p>
                            <form method="POST" action="{{ route('jobs.review.store', $job) }}" class="space-y-3">
                                @csrf
                                <div class="flex flex-wrap items-center gap-2" role="radiogroup" aria-label="Star rating">
                                    @for($star = 1; $star <= 5; $star++)
                                        <label class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-[#F8FAFC] hover:border-amber-300 hover:bg-amber-50/70 has-[:checked]:border-[#166534] has-[:checked]:bg-emerald-50 has-[:checked]:text-[#166534] text-xs sm:text-sm font-bold text-slate-700 cursor-pointer transition">
                                            <input type="radio" name="rating" value="{{ $star }}" @checked((int) old('rating', 5) === $star) required class="sr-only">
                                            <span class="text-amber-500">★</span>
                                            <span>{{ $star }}</span>
                                        </label>
                                    @endfor
                                </div>
                                @error('rating')
                                    <p class="text-xs font-semibold text-red-700">{{ $message }}</p>
                                @enderror

                                <input type="text"
                                       name="review_comment"
                                       maxlength="250"
                                       value="{{ old('review_comment') }}"
                                       placeholder="Short one-line review (optional, e.g. Neat work and arrived on time)"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-xs sm:text-sm text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:outline-none">
                                @error('review_comment')
                                    <p class="text-xs font-semibold text-red-700">{{ $message }}</p>
                                @enderror

                                <button type="submit"
                                        class="px-4 py-2.5 min-h-[44px] rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-xs sm:text-sm font-bold transition cursor-pointer">
                                    Submit Rating
                                </button>
                            </form>
                        @else
                            <p class="text-xs text-slate-500">Customer has not left a rating yet.</p>
                        @endif
                    </div>
                @endif

                {{-- 7-Day Workmanship Warranty --}}
                @if($job->status === 'completed')
                    <div class="bg-white border border-green-300 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-base font-extrabold text-slate-900">7-Day Workmanship Warranty</h2>
                            @if($job->isWarrantyActive())
                                <span class="px-3 py-1 rounded-full text-xs font-extrabold bg-green-100 text-[#166534] border border-green-300">
                                    7-Day Workmanship Warranty Active
                                </span>
                            @endif
                        </div>

                        @if($job->warranty_claimed_at)
                            <div class="rounded-xl bg-amber-50 border border-amber-200 p-3.5 text-xs sm:text-sm text-amber-950">
                                <strong>Free Re-Visit Requested:</strong> {{ $job->warranty_claim_reason }}
                            </div>
                        @elseif($isCustomer && $job->isWarrantyActive())
                            <form method="POST" action="{{ route('jobs.warranty.claim', $job) }}" class="space-y-3">
                                @csrf
                                <textarea id="warranty_claim_reason" name="warranty_claim_reason" rows="2" required
                                          placeholder="Tell us what needs a free follow-up check..."
                                          class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 focus:border-[#166534] focus:outline-none"></textarea>
                                <button type="submit"
                                        class="px-4 py-2.5 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-xs sm:text-sm font-bold transition cursor-pointer">
                                    Report Follow-Up Issue (Free Re-Visit)
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                {{-- Customer Safety Codes (Shown ONLY to Paying Customer after funding) --}}
                @if($isCustomer && ! $isQuotePhase)
                    <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
                        <h2 class="text-lg font-extrabold text-slate-900">Your Two 4-Digit Codes</h2>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="rounded-xl bg-green-50 border border-green-200 p-4">
                                <span class="block text-xs font-extrabold uppercase tracking-wide text-[#166534]">
                                    1. 4-Digit Gate Code
                                </span>
                                <p class="mt-2 font-mono text-3xl font-extrabold tracking-[0.25em] text-[#166534]">
                                    {{ $job->arrival_pin }}
                                </p>
                                <p class="mt-2 text-xs text-slate-700 leading-relaxed">
                                    @if($job->arrival_verified_at)
                                        Checked on {{ $job->arrival_verified_at->format('d M Y, H:i') }}.
                                    @else
                                        Give this 4-digit gate code at your door when {{ $job->artisan->name }} arrives.
                                    @endif
                                </p>
                            </div>

                            <div class="rounded-xl bg-amber-50 border border-amber-300 p-4">
                                <span class="block text-xs font-extrabold uppercase tracking-wide text-amber-900">
                                    2. 4-Digit Finish Code
                                </span>
                                <p class="mt-2 font-mono text-3xl font-extrabold tracking-[0.25em] text-amber-950">
                                    {{ $job->handover_otp }}
                                </p>
                                <p class="mt-2 text-xs text-amber-950 leading-relaxed">
                                    @if($job->completed_at)
                                        Used on {{ $job->completed_at->format('d M Y, H:i') }} to pay your artisan.
                                    @else
                                        Share this 4-digit code with your artisan only after you inspect and approve the finished work.
                                    @endif
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Before & After Photos --}}
                <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-extrabold text-slate-900">Before &amp; After Photos</h2>
                        @if($job->hasRequiredProofPhotos())
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-green-50 text-[#166534] border border-green-200">
                                ✓ Photos Ready
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-3">
                            <p class="text-xs font-bold text-slate-600 mb-2">Before</p>
                            @if($job->before_photo_path)
                                <img src="{{ route('jobs.proof.show', [$job, 'before']) }}"
                                     alt="Before work photo"
                                     class="w-full h-40 object-cover rounded-lg border border-slate-200">
                            @else
                                <div class="h-40 rounded-lg border border-dashed border-slate-300 flex items-center justify-center text-xs text-slate-500">
                                    No photo yet
                                </div>
                            @endif
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-3">
                            <p class="text-xs font-bold text-slate-600 mb-2">After</p>
                            @if($job->after_photo_path)
                                <img src="{{ route('jobs.proof.show', [$job, 'after']) }}"
                                     alt="After work done photo"
                                     class="w-full h-40 object-cover rounded-lg border border-slate-200">
                            @else
                                <div class="h-40 rounded-lg border border-dashed border-slate-300 flex items-center justify-center text-xs text-slate-500">
                                    No photo yet
                                </div>
                            @endif
                        </div>
                    </div>

                    @if($isArtisan && $job->status === 'in_progress')
                        <form method="POST" action="{{ route('jobs.proof.store', $job) }}" enctype="multipart/form-data" class="pt-3 border-t border-slate-200 space-y-3">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="before_photo" class="block text-xs font-bold text-slate-700 mb-1">Before Photo</label>
                                    <input type="file" id="before_photo" name="before_photo" accept="image/*"
                                           class="w-full text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-green-50 file:text-[#166534] file:font-bold">
                                </div>
                                <div>
                                    <label for="after_photo" class="block text-xs font-bold text-slate-700 mb-1">After Photo</label>
                                    <input type="file" id="after_photo" name="after_photo" accept="image/*"
                                           class="w-full text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-green-50 file:text-[#166534] file:font-bold">
                                </div>
                            </div>
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-xs sm:text-sm font-bold transition cursor-pointer">
                                Save Photos
                            </button>
                        </form>
                    @endif
                </div>

                {{-- Extra Materials Request --}}
                <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs space-y-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Extra Materials Request</h2>
                        <p class="text-xs text-slate-600 mt-0.5">
                            Extra spare parts are added to your Safe Payment Hold only when you approve them.
                        </p>
                    </div>

                    @if($job->changeOrders->isEmpty())
                        <p class="text-xs text-slate-500 bg-[#F8FAFC] border border-slate-200 rounded-xl p-3.5">
                            No extra materials requested.
                        </p>
                    @else
                        <div class="space-y-3">
                            @foreach($job->changeOrders as $order)
                                <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-bold
                                                @if($order->status === 'approved') bg-green-100 text-[#166534]
                                                @elseif($order->status === 'rejected') bg-red-100 text-red-800
                                                @else bg-amber-100 text-amber-900 @endif">
                                                {{ ucfirst($order->status) }}
                                            </span>
                                            <span class="text-sm font-extrabold text-slate-900">
                                                GHS {{ number_format((float) $order->amount_ghs, 2) }}
                                            </span>
                                        </div>
                                        <p class="text-xs sm:text-sm text-slate-700 mt-1">{{ $order->description }}</p>
                                    </div>

                                    @if($isCustomer && $order->isPending() && $job->status === 'in_progress')
                                        <div class="flex items-center gap-2 shrink-0">
                                            <form method="POST" action="{{ route('jobs.change-orders.approve', [$job, $order]) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="px-3.5 py-2 rounded-lg bg-[#166534] hover:bg-[#14532d] text-white text-xs font-bold transition cursor-pointer">
                                                    Approve GHS {{ number_format((float) $order->amount_ghs, 0) }}
                                                </button>
                                            </form>
                                            <form method="POST" action="{{ route('jobs.change-orders.reject', [$job, $order]) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="px-3 py-2 rounded-lg bg-white border border-red-300 text-red-700 hover:bg-red-50 text-xs font-bold transition cursor-pointer">
                                                    Decline
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($isArtisan && $job->status === 'in_progress')
                        <form method="POST" action="{{ route('jobs.change-orders.store', $job) }}" class="pt-3 border-t border-slate-200 space-y-3">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="sm:col-span-2">
                                    <input type="text" name="description" required placeholder="Spare part needed (e.g. Brass float valve)"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
                                </div>
                                <div>
                                    <input type="number" step="0.01" min="5" name="amount_ghs" required placeholder="Cost (GHS)"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm font-bold text-slate-900 focus:border-[#166534] focus:outline-none">
                                </div>
                            </div>
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-white border border-[#166534] text-[#166534] hover:bg-green-50 text-xs sm:text-sm font-bold transition cursor-pointer">
                                Send Request
                            </button>
                        </form>
                    @endif
                </div>

                {{-- Artisan Code Check-In & Finish Form (Never shows PIN/OTP values) --}}
                @if($isArtisan && $isActiveJob)
                    <div id="artisan-milestone-panel" class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs space-y-5">
                        <h2 class="text-lg font-extrabold text-slate-900">Enter Customer Code</h2>

                        @if(in_array($job->status, ['funded', 'in_transit'], true))
                            @if($job->status === 'funded')
                                <form method="POST" action="{{ route('jobs.in-transit', $job) }}" class="pb-4 border-b border-slate-200">
                                    @csrf
                                    <p class="text-xs text-slate-600 mb-2">Tap below when you set off so your Transport Fee (GHS {{ number_format($calloutFeeGhs, 0) }}) is protected.</p>
                                    <button type="submit"
                                            class="px-4 py-2 rounded-xl bg-white border border-[#166534] text-[#166534] hover:bg-green-50 text-sm font-bold transition cursor-pointer">
                                        On The Way
                                    </button>
                                </form>
                            @endif

                            <form method="POST" action="{{ route('jobs.verify-arrival', $job) }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="arrival_pin" class="block text-sm font-bold text-slate-900 mb-1">
                                        4-Digit Gate Code
                                    </label>
                                    <p class="text-xs text-slate-600 mb-2">
                                        Ask {{ $job->is_third_party_booking ? $job->onsite_contact_name : $job->customer->name }} for the 4-digit gate code to start work.
                                    </p>
                                    <input type="text"
                                           id="arrival_pin"
                                           name="arrival_pin"
                                           data-numeric-pin
                                           inputmode="numeric"
                                           maxlength="4"
                                           required
                                           placeholder="4 digits"
                                           class="w-full sm:w-56 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-lg font-mono tracking-[0.25em] text-slate-900 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
                                    @error('arrival_pin')
                                        <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                                <button type="submit"
                                        class="px-5 py-2.5 min-h-[44px] rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold shadow-xs transition cursor-pointer">
                                    Check Code
                                </button>
                            </form>
                        @elseif($job->status === 'in_progress')
                            <form method="POST" action="{{ route('jobs.complete', $job) }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label for="handover_otp" class="block text-sm font-bold text-slate-900 mb-1">
                                        4-Digit Finish Code
                                    </label>
                                    @if(! $job->hasRequiredProofPhotos())
                                        <p class="mb-2 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs font-semibold text-amber-900">
                                            Upload both Before and After photos above before entering the finish code.
                                        </p>
                                    @endif
                                    <p class="text-xs text-slate-600 mb-2">
                                        Enter {{ $job->customer->name }}&apos;s 4-digit finish code to release your GHS {{ number_format((float) $job->netWorkmanshipGhs(), 2) }} payout.
                                    </p>
                                    <input type="text"
                                           id="handover_otp"
                                           name="handover_otp"
                                           data-numeric-pin
                                           inputmode="numeric"
                                           maxlength="4"
                                           required
                                           placeholder="4 digits"
                                           class="w-full sm:w-56 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-lg font-mono tracking-[0.25em] text-slate-900 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
                                    @error('handover_otp')
                                        <p class="mt-1 text-xs font-semibold text-red-700">{{ $message }}</p>
                                    @enderror
                                </div>
                                <button type="submit"
                                        class="px-5 py-2.5 min-h-[44px] rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold shadow-xs transition cursor-pointer">
                                    Release Pay
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Right Column --}}
            <aside class="lg:col-span-5 space-y-6 min-w-0">
                <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs">
                    <h2 class="text-base font-extrabold text-slate-900 mb-4">Safe Payment Hold</h2>
                    <dl class="space-y-2.5 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-600">Workmanship</dt>
                            <dd class="font-bold text-slate-900">GHS {{ number_format((float) $job->quoted_amount_ghs, 2) }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-600">Service Fee</dt>
                            <dd class="font-semibold text-slate-700">GHS {{ number_format((float) $job->platform_fee_ghs, 2) }}</dd>
                        </div>
                        @if((float) $job->fee_discount_ghs > 0)
                            <div class="flex items-center justify-between text-amber-900 font-bold">
                                <dt>Promo ({{ $job->promo_code }})</dt>
                                <dd>- GHS {{ number_format((float) $job->fee_discount_ghs, 2) }}</dd>
                            </div>
                        @endif
                        <div class="flex items-center justify-between">
                            <dt class="text-slate-600">Extra Materials</dt>
                            <dd class="font-bold text-slate-900">GHS {{ number_format((float) $job->approvedChangeOrdersTotalGhs(), 2) }}</dd>
                        </div>
                        <div class="flex items-center justify-between pt-2.5 border-t border-slate-200">
                            <dt class="font-bold text-[#166534]">Artisan Take-Home Pay</dt>
                            <dd class="font-extrabold text-[#166534]">GHS {{ number_format((float) $job->netWorkmanshipGhs(), 2) }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- Payment History --}}
                <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs">
                    <h2 class="text-base font-extrabold text-slate-900 mb-3">Payment History</h2>
                    <div class="space-y-3">
                        @foreach($job->escrowTransactions as $tx)
                            @php
                                $txDisplay = match ($tx->type) {
                                    'hold' => 'Safe Payment Hold',
                                    'release' => 'Paid to Artisan',
                                    'refund' => 'Refunded',
                                    'callout_fee' => 'Transport Fee (GHS 20)',
                                    default => ucfirst(str_replace('_', ' ', $tx->type)),
                                };
                            @endphp
                            <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold
                                        @if($tx->type === 'release') bg-green-100 text-[#166534]
                                        @elseif($tx->type === 'refund') bg-blue-100 text-blue-900
                                        @elseif($tx->type === 'callout_fee') bg-amber-100 text-amber-950
                                        @else bg-slate-200 text-slate-800 @endif">
                                        {{ $txDisplay }}
                                    </span>
                                    <span class="text-sm font-extrabold text-slate-900">
                                        GHS {{ number_format((float) $tx->amount_ghs, 2) }}
                                    </span>
                                </div>
                                @if($tx->gateway_reference)
                                    <p class="mt-1 font-mono text-[11px] text-slate-500 break-all">
                                        Ref: {{ $tx->gateway_reference }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Cancel & Need Help? --}}
                @if($isActiveJob && ($isCustomer || $isArtisan || $isAdmin))
                    <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs space-y-5">
                        <form method="POST" action="{{ route('jobs.cancel', $job) }}" class="space-y-2.5">
                            @csrf
                            <h3 class="text-sm font-extrabold text-slate-900">Cancel Job</h3>
                            <p class="text-xs text-slate-600">
                                @if($job->status === 'funded')
                                    Cancelling now gives you a 100% refund.
                                @else
                                    Cancelling now pays a Transport Fee (GHS {{ number_format($calloutFeeGhs, 0) }}) to the artisan and refunds the rest.
                                @endif
                            </p>
                            <input type="text" name="cancellation_reason" placeholder="Why are you cancelling? (optional)"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#166534] focus:outline-none">
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl bg-white border border-red-300 text-red-700 hover:bg-red-50 text-xs font-bold transition cursor-pointer">
                                Cancel Job
                            </button>
                        </form>

                        @if($isCustomer || $isArtisan)
                            <form id="need-help" method="POST" action="{{ route('jobs.dispute', $job) }}" class="pt-4 border-t border-slate-200 space-y-2.5 scroll-mt-24">
                                @csrf
                                <h3 class="text-sm font-extrabold text-slate-900">24-Hour Support Check</h3>
                                <textarea name="dispute_reason" rows="2" required placeholder="Tell us what went wrong so we can help within 24 hours..."
                                          class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-[#166534] focus:outline-none"></textarea>
                                <button type="submit"
                                        class="px-4 py-2 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 hover:bg-amber-100 text-xs font-bold transition cursor-pointer">
                                    Need Help?
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </aside>
        </div>
    </div>

    {{-- Sticky Mobile Bottom Action Bar --}}
    @if($isActiveJob)
        <div class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-slate-200 px-3 py-3 shadow-lg flex items-center justify-between gap-2">
            @if($isCustomer)
                @if(! empty($job->artisan->phone))
                    <a href="tel:{{ $job->artisan->phone }}"
                       class="flex-1 min-h-[48px] inline-flex items-center justify-center px-2.5 rounded-xl bg-[#166534] text-white text-xs font-extrabold text-center">
                        Call Artisan
                    </a>
                @endif
                <a href="{{ $job->whatsappShareUrl() }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="flex-1 min-h-[48px] inline-flex items-center justify-center px-2.5 rounded-xl bg-green-50 border border-green-300 text-[#166534] text-xs font-extrabold text-center">
                    WhatsApp
                </a>
                <a href="#need-help"
                   class="min-h-[48px] inline-flex items-center justify-center px-3 rounded-xl bg-amber-50 border border-amber-300 text-amber-950 text-xs font-bold shrink-0">
                    Need Help?
                </a>
            @elseif($isArtisan)
                <a href="#artisan-milestone-panel"
                   class="w-full min-h-[48px] inline-flex items-center justify-center px-4 rounded-xl bg-[#166534] text-white text-sm font-extrabold">
                    {{ $job->status === 'in_progress' ? 'Enter Finish Code' : 'Enter Gate Code' }}
                </a>
            @endif
        </div>
    @endif
@endsection

@push('scripts')
    @if($job->latitude && $job->longitude)
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
        <script>
            (function () {
                if (typeof L !== 'undefined' && document.getElementById('job-location-map')) {
                    const lat = {{ json_encode((float) $job->latitude) }};
                    const lng = {{ json_encode((float) $job->longitude) }};
                    const map = L.map('job-location-map').setView([lat, lng], 15);
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                        attribution: '&copy; OpenStreetMap contributors'
                    }).addTo(map);
                    L.marker([lat, lng]).addTo(map).bindPopup(@json($job->ghanapost_gps . ' — ' . $job->area)).openPopup();
                }
            })();
        </script>
    @endif
@endpush
