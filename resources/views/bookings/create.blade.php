@extends('layouts.app')

@section('title', 'Book ' . $artisan->user->name)

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <style>
        #booking-map {
            height: 290px;
            width: 100%;
            z-index: 1;
        }
    </style>
@endpush

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 pb-24 md:pb-8">
        <div class="mb-5">
            <a href="{{ route('home') }}" class="text-sm font-semibold text-[#166534] hover:underline">
                &larr; Back to Artisans
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Booking Form (Left 8 cols) --}}
            <div class="lg:col-span-8 bg-white border border-slate-200 rounded-2xl p-5 sm:p-7 shadow-xs min-w-0">
                <div class="border-b border-slate-200 pb-4 mb-6">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                        Book {{ $artisan->user->name }}
                    </h1>
                    <p class="text-sm text-slate-600 mt-1">
                        {{ $artisan->trade }} — your money is held safely until the work is done.
                    </p>
                </div>

                @if($rebookJob)
                    <div class="mb-5 rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-xs sm:text-sm text-amber-950">
                        Details copied from your past booking <span class="font-mono font-bold">{{ $rebookJob->job_reference }}</span> — edit anything if needed.
                    </div>
                @endif

                <div id="draft-restored-banner" class="hidden mb-5 rounded-xl bg-green-50 border border-green-200 px-4 py-2.5 text-xs font-semibold text-[#166534]">
                    Your unfinished booking details were restored.
                </div>

                @if($errors->any())
                    <div class="mb-6 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form id="booking-form" method="POST" action="{{ route('book.store', $artisan) }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    {{-- Guest Quick-Book Details --}}
                    @guest
                        <div class="rounded-xl bg-green-50/70 border border-green-200 p-4 sm:p-5 space-y-4">
                            <div>
                                <h2 class="text-sm font-extrabold text-[#166534]">Your Contact Details</h2>
                                <p class="text-xs text-slate-700 mt-0.5">
                                    We will create your account automatically and SMS your login and safety codes.
                                    <a href="{{ route('login') }}" class="font-bold text-[#166534] underline">Sign in instead</a>
                                </p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="guest_name" class="block text-xs font-bold text-slate-800 mb-1.5">
                                        Your Full Name *
                                    </label>
                                    <input type="text"
                                           id="guest_name"
                                           name="guest_name"
                                           value="{{ old('guest_name') }}"
                                           required
                                           placeholder="e.g. Akua Mansa"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
                                </div>

                                <div>
                                    <label for="guest_phone" class="block text-xs font-bold text-slate-800 mb-1.5">
                                        Phone Number (MoMo) *
                                    </label>
                                    <input type="tel"
                                           inputmode="tel"
                                           id="guest_phone"
                                           name="guest_phone"
                                           value="{{ old('guest_phone') }}"
                                           required
                                           placeholder="024 123 4567"
                                           class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
                                </div>
                            </div>

                            <div>
                                <label for="guest_email" class="block text-xs font-bold text-slate-800 mb-1.5">
                                    Email <span class="font-normal text-slate-500">(Optional)</span>
                                </label>
                                <input type="email"
                                       id="guest_email"
                                       name="guest_email"
                                       value="{{ old('guest_email') }}"
                                       placeholder="Leave blank if you only use SMS"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
                            </div>
                        </div>
                    @endguest

                    {{-- Common Faults Quick Chips + Problem Description --}}
                    <div>
                        <label for="problem_description" class="block text-sm font-bold text-slate-900 mb-2">
                            What needs fixing?
                        </label>

                        @if(count($commonFaults) > 0)
                            <div class="flex flex-wrap gap-2 mb-3" id="common-fault-chips">
                                @foreach($commonFaults as $fault)
                                    <button type="button"
                                            data-fault="{{ $fault }}"
                                            class="fault-chip px-3 py-1.5 rounded-full text-xs font-bold border border-slate-300 bg-[#F8FAFC] text-slate-800 hover:border-[#166534] hover:bg-green-50 hover:text-[#166534] transition cursor-pointer text-left">
                                        + {{ $fault }}
                                    </button>
                                @endforeach
                            </div>
                        @endif

                        <textarea id="problem_description"
                                  name="problem_description"
                                  rows="3"
                                  required
                                  placeholder="Tell the artisan what is wrong..."
                                  class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">{{ old('problem_description', $rebookJob?->problem_description) }}</textarea>

                        {{-- Optional Voice Note --}}
                        <div class="mt-3 rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5">
                            <label for="voice_note" class="block text-xs font-bold text-slate-800 mb-1">
                                Voice Note (Optional, up to 30 seconds in English or Twi)
                            </label>
                            <input type="file"
                                   id="voice_note"
                                   name="voice_note"
                                   accept="audio/*"
                                   class="w-full text-xs text-slate-700 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-green-50 file:text-[#166534] file:font-bold">
                        </div>
                    </div>

                    {{-- Saved Addresses Quick Pick --}}
                    @if($savedAddresses->isNotEmpty())
                        <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-4">
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <span class="text-xs font-bold text-slate-700">Pick a Saved Address</span>
                                <a href="{{ route('addresses.index') }}" class="text-xs font-bold text-[#166534] hover:underline">Manage</a>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach($savedAddresses as $addr)
                                    <button type="button"
                                            class="saved-address-btn px-3 py-1.5 rounded-lg bg-white border border-slate-300 hover:border-[#166534] hover:bg-green-50 text-xs font-bold text-slate-800 transition cursor-pointer"
                                            data-area="{{ $addr->area }}"
                                            data-gps="{{ $addr->ghanapost_gps }}"
                                            data-lat="{{ $addr->latitude ?? '' }}"
                                            data-lng="{{ $addr->longitude ?? '' }}">
                                        {{ $addr->label }} ({{ $addr->area }} • {{ $addr->ghanapost_gps }})
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Area & GhanaPostGPS --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="area" class="block text-sm font-bold text-slate-900 mb-1.5">
                                Your Area
                            </label>
                            <select id="area"
                                    name="area"
                                    required
                                    class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-900 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
                                @foreach($corridors as $corridorName => $areas)
                                    <optgroup label="{{ $corridorName }}">
                                        @foreach($areas as $areaName)
                                            <option value="{{ $areaName }}" @selected(old('area', $rebookJob?->area ?? $artisan->primary_area) === $areaName)>
                                                {{ $areaName }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="ghanapost_gps" class="block text-sm font-bold text-slate-900 mb-1.5">
                                Where do you live? (GhanaPostGPS)
                            </label>
                            <input type="text"
                                   id="ghanapost_gps"
                                   name="ghanapost_gps"
                                   data-ghana-gps
                                   value="{{ old('ghanapost_gps', $rebookJob?->ghanapost_gps) }}"
                                   required
                                   placeholder="e.g. {{ $gpsExample }} or GA-183-8164"
                                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-mono uppercase text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
                        </div>
                    </div>

                    {{-- Book for Someone Else Toggle --}}
                    <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-4 space-y-3">
                        <label class="inline-flex items-start gap-2.5 cursor-pointer">
                            <input type="checkbox"
                                   id="is_third_party_booking"
                                   name="is_third_party_booking"
                                   value="1"
                                   @checked(old('is_third_party_booking'))
                                   class="mt-0.5 rounded border-slate-300 text-[#166534] focus:ring-[#166534]">
                            <span>
                                <span class="block text-sm font-bold text-slate-900">Booking for Someone Else? (Tenant / Caretaker)</span>
                                <span class="block text-xs text-slate-600 mt-0.5">
                                    We will send the 4-digit gate code to them while only you keep the 4-digit finish code.
                                </span>
                            </span>
                        </label>

                        <div id="third-party-fields" class="{{ old('is_third_party_booking') ? '' : 'hidden' }} grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-200">
                            <div>
                                <label for="onsite_contact_name" class="block text-xs font-bold text-slate-700 mb-1">
                                    Person at House Name
                                </label>
                                <input type="text"
                                       id="onsite_contact_name"
                                       name="onsite_contact_name"
                                       value="{{ old('onsite_contact_name') }}"
                                       placeholder="e.g. Uncle Kwabena"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
                            </div>
                            <div>
                                <label for="onsite_contact_phone" class="block text-xs font-bold text-slate-700 mb-1">
                                    Their Phone Number
                                </label>
                                <input type="tel"
                                       inputmode="tel"
                                       id="onsite_contact_phone"
                                       name="onsite_contact_phone"
                                       value="{{ old('onsite_contact_phone') }}"
                                       placeholder="055 234 5678"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
                            </div>
                        </div>
                    </div>

                    {{-- Save Address Option --}}
                    <div class="rounded-xl bg-[#F8FAFC] border border-slate-200 p-3.5 flex flex-col sm:flex-row sm:items-center gap-3">
                        <label class="inline-flex items-center gap-2 text-xs sm:text-sm font-semibold text-slate-800 cursor-pointer shrink-0">
                            <input type="checkbox"
                                   id="save_address"
                                   name="save_address"
                                   value="1"
                                   @checked(old('save_address'))
                                   class="rounded border-slate-300 text-[#166534] focus:ring-[#166534]">
                            Save this address
                        </label>
                        <input type="text"
                               id="address_label"
                               name="address_label"
                               value="{{ old('address_label') }}"
                               placeholder="Name it (e.g. Home, Hostel, Shop)"
                               class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs sm:text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
                    </div>

                    {{-- Leaflet Map Pin --}}
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <label class="block text-sm font-bold text-slate-900">
                                Pin Your Gate on the Map
                            </label>
                            <button type="button"
                                    id="locate-me-btn"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-green-50 border border-green-200 text-xs font-bold text-[#166534] hover:bg-green-100 transition cursor-pointer">
                                Use My Current GPS Location
                            </button>
                        </div>

                        <div id="map-datasaver-placeholder" class="hidden rounded-xl border border-dashed border-slate-300 bg-[#F8FAFC] p-6 text-center space-y-2">
                            <p class="text-xs font-bold text-slate-800">Data Saver is ON — tap below only if you want to load the map.</p>
                            <button type="button" id="load-map-now-btn"
                                    class="px-4 py-2 rounded-lg bg-[#166534] text-white text-xs font-bold cursor-pointer">
                                Load Map
                            </button>
                        </div>

                        <div id="booking-map-wrapper" class="rounded-xl overflow-hidden border border-slate-300 bg-slate-100">
                            <div id="booking-map"></div>
                        </div>

                        <div class="grid grid-cols-2 gap-3 mt-2.5">
                            <div>
                                <label for="latitude" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Latitude</label>
                                <input type="text" id="latitude" name="latitude" readonly
                                       value="{{ old('latitude', number_format($defaultCoords['lat'], 6, '.', '')) }}"
                                       class="w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-1.5 text-xs font-mono text-slate-700">
                            </div>
                            <div>
                                <label for="longitude" class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Longitude</label>
                                <input type="text" id="longitude" name="longitude" readonly
                                       value="{{ old('longitude', number_format($defaultCoords['lng'], 6, '.', '')) }}"
                                       class="w-full rounded-lg border border-slate-200 bg-[#F8FAFC] px-3 py-1.5 text-xs font-mono text-slate-700">
                            </div>
                        </div>
                    </div>

                    {{-- Simple Tap-Friendly Time-Window Pills --}}
                    <div>
                        <span class="block text-sm font-bold text-slate-900 mb-2">
                            When should {{ $artisan->user->name }} come?
                        </span>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5" role="radiogroup" aria-label="Preferred arrival window">
                            @foreach($preferredWindows as $window)
                                <label class="relative flex items-center gap-2.5 px-3.5 py-3 rounded-xl border border-slate-300 bg-white hover:border-[#166534]/60 has-[:checked]:border-[#166534] has-[:checked]:bg-emerald-50/70 has-[:checked]:text-[#166534] text-xs sm:text-sm font-semibold text-slate-800 cursor-pointer transition">
                                    <input type="radio"
                                           name="preferred_window"
                                           value="{{ $window }}"
                                           @checked(old('preferred_window', $rebookJob?->preferred_window ?? $preferredWindows[0]) === $window)
                                           class="text-[#166534] focus:ring-[#166534]">
                                    <span>{{ $window }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    {{-- Pricing Mode Toggle: Standard Rate vs Ask for Custom Price --}}
                    <div class="space-y-4">
                        <div>
                            <span class="block text-sm font-bold text-slate-900 mb-2">
                                How would you like to price this job?
                            </span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" role="radiogroup" aria-label="Booking pricing mode">
                                <label class="relative flex items-start gap-2.5 p-3.5 rounded-xl border border-slate-300 bg-white hover:border-[#166534]/60 has-[:checked]:border-[#166534] has-[:checked]:bg-emerald-50/70 cursor-pointer transition">
                                    <input type="radio"
                                           name="booking_mode"
                                           value="standard"
                                           @checked(old('booking_mode', 'standard') === 'standard')
                                           class="booking-mode-radio mt-0.5 text-[#166534] focus:ring-[#166534]">
                                    <span>
                                        <span class="block text-sm font-bold text-slate-900">Standard Rate</span>
                                        <span class="block text-xs text-slate-600 mt-0.5">Lock GHS {{ number_format((float) $artisan->starting_price_ghs, 0) }}+ now and book right away.</span>
                                    </span>
                                </label>

                                <label class="relative flex items-start gap-2.5 p-3.5 rounded-xl border border-slate-300 bg-white hover:border-[#166534]/60 has-[:checked]:border-[#166534] has-[:checked]:bg-emerald-50/70 cursor-pointer transition">
                                    <input type="radio"
                                           name="booking_mode"
                                           value="custom_quote"
                                           @checked(old('booking_mode') === 'custom_quote')
                                           class="booking-mode-radio mt-0.5 text-[#166534] focus:ring-[#166534]">
                                    <span>
                                        <span class="block text-sm font-bold text-slate-900">Ask for Custom Price</span>
                                        <span class="block text-xs text-slate-600 mt-0.5">Bigger project? Get an exact price first before paying.</span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        {{-- Price & Promo Code (Standard Rate) --}}
                        <div id="standard-pricing-fields" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="quoted_amount_ghs" class="block text-sm font-bold text-slate-900 mb-1.5">
                                    Workmanship Price (GHS)
                                </label>
                                <div class="relative">
                                    <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-extrabold text-slate-500">GHS</span>
                                    <input type="number"
                                           step="0.01"
                                           min="20"
                                           max="50000"
                                           id="quoted_amount_ghs"
                                           name="quoted_amount_ghs"
                                           required
                                           value="{{ old('quoted_amount_ghs', number_format((float) ($rebookJob?->quoted_amount_ghs ?: $artisan->starting_price_ghs), 2, '.', '')) }}"
                                           class="w-full rounded-xl border border-slate-300 bg-white pl-12 pr-3 py-2.5 text-sm font-bold text-slate-900 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
                                </div>
                            </div>

                            <div>
                                <label for="promo_code" class="block text-sm font-bold text-slate-900 mb-1.5">
                                    Promo Code
                                </label>
                                <input type="text"
                                       id="promo_code"
                                       name="promo_code"
                                       value="{{ old('promo_code') }}"
                                       placeholder="{{ $isFirstBookingEligible ? 'ADWUMAFREE' : 'Optional' }}"
                                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-mono uppercase text-slate-900 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
                                @if($isFirstBookingEligible)
                                    <p class="mt-1 text-[11px] font-semibold text-[#166534]">Use <strong>ADWUMAFREE</strong> for 0% fee on your 1st job.</p>
                                @endif
                            </div>
                        </div>

                        {{-- Custom Quote Info Box --}}
                        <div id="custom-quote-info" class="hidden rounded-xl bg-emerald-50/70 border border-emerald-200 p-4 space-y-1.5 text-sm">
                            <p class="font-bold text-[#166534]">Free Custom Price Request — GHS 0.00 Due Today</p>
                            <p class="text-xs sm:text-sm text-slate-700 leading-relaxed">
                                {{ $artisan->user->name }} will read your job details and send an exact GHS price. Nothing is locked until you review and approve that price in one click.
                            </p>
                        </div>

                        {{-- Safe Payment Hold Summary (Standard Rate) --}}
                        <div id="standard-payment-summary" class="rounded-xl bg-green-50/70 border border-green-200 p-4 space-y-2 text-sm">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-slate-700">Workmanship Price</span>
                                <span class="font-bold text-slate-900" id="summary-gross">GHS {{ number_format((float) $artisan->starting_price_ghs, 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-slate-600">
                                <span>Service Fee ({{ (int) ($platformFeeRate * 100) }}%)</span>
                                <span id="summary-fee">GHS {{ number_format((float) $artisan->starting_price_ghs * $platformFeeRate, 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-xs font-bold text-amber-800 hidden" id="summary-discount-row">
                                <span>ADWUMAFREE First-Job Discount</span>
                                <span id="summary-discount">- GHS 0.00</span>
                            </div>
                            <div class="flex items-center justify-between text-sm font-extrabold text-slate-900 pt-2 border-t border-green-200">
                                <span>Safe Payment Hold Today</span>
                                <span id="summary-payable">GHS {{ number_format((float) $artisan->starting_price_ghs, 2) }}</span>
                            </div>
                            <div class="flex items-center justify-between text-xs font-bold text-[#166534]">
                                <span>Artisan Take-Home Pay</span>
                                <span id="summary-net">GHS {{ number_format((float) $artisan->starting_price_ghs * (1 - $platformFeeRate), 2) }}</span>
                            </div>
                            <div class="mt-2 rounded-lg bg-white border border-green-200/90 px-3.5 py-2.5 text-xs text-slate-700 leading-relaxed">
                                This quote covers labor &amp; workmanship. If spare parts are needed on-site, your artisan will send an Extra Materials Request for your approval first.
                            </div>
                        </div>
                    </div>

                    <button type="submit"
                            id="desktop-book-submit"
                            class="w-full py-3.5 px-6 min-h-[48px] rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-base font-extrabold shadow-sm transition cursor-pointer">
                        Book Now
                    </button>
                </form>
            </div>

            {{-- Artisan Summary Sidebar --}}
            <aside class="lg:col-span-4 space-y-5 min-w-0">
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-lg font-extrabold text-slate-900">{{ $artisan->user->name }}</h2>
                            <p class="text-sm font-bold text-[#166534]">{{ $artisan->trade }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-xs font-extrabold">
                            ★ {{ number_format((float) $artisan->user->reliability_score, 1) }}%
                        </span>
                    </div>

                    <p class="mt-2 text-xs font-semibold text-slate-600">
                        {{ $artisan->primary_area }} • {{ $artisan->corridor }}
                    </p>

                    <div class="mt-4 pt-4 border-t border-slate-200">
                        <h3 class="text-xs font-extrabold uppercase tracking-wide text-slate-800 mb-2">
                            Price Guide &amp; What&apos;s Included
                        </h3>
                        <p class="text-sm font-extrabold text-[#166534] mb-2.5">
                            GHS {{ number_format((float) $artisan->starting_price_ghs, 0) }} – GHS {{ number_format((float) $artisan->max_estimate_ghs, 0) }}
                        </p>
                        <ul class="space-y-1.5">
                            @foreach((array) $artisan->whats_included as $item)
                                <li class="flex items-start gap-2 text-xs text-slate-700">
                                    <span class="text-[#166534] font-bold">✓</span>
                                    <span>{{ $item }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <p class="mt-3 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs font-medium text-amber-950">
                            Spare parts cost extra only if you approve an Extra Materials Request.
                        </p>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    {{-- Sticky Mobile Bottom Action Bar --}}
    <div class="md:hidden fixed bottom-0 inset-x-0 z-30 bg-white border-t border-slate-200 px-4 py-3 shadow-lg flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-[11px] font-bold text-slate-500" id="mobile-bar-label">Safe Payment Hold</p>
            <p class="text-base font-extrabold text-[#166534] truncate" id="mobile-bar-payable">
                GHS {{ number_format((float) $artisan->starting_price_ghs, 2) }}
            </p>
        </div>
        <button type="button"
                id="mobile-book-submit"
                onclick="document.getElementById('booking-form').requestSubmit()"
                class="min-h-[48px] px-5 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-extrabold shadow-xs shrink-0 cursor-pointer">
            Book Now
        </button>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        (function () {
            const artisanId = {{ json_encode($artisan->id) }};
            const draftKey = 'adwuma_booking_draft_' + artisanId;

            const textarea = document.getElementById('problem_description');
            document.querySelectorAll('.fault-chip').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    const faultText = chip.getAttribute('data-fault') || '';
                    const current = (textarea.value || '').trim();
                    if (current === '') {
                        textarea.value = faultText;
                    } else if (!current.toLowerCase().includes(faultText.toLowerCase())) {
                        textarea.value = current + (current.endsWith('.') ? ' ' : '; ') + faultText;
                    }
                    chip.classList.add('bg-[#166534]', 'text-white', 'border-[#166534]');
                    chip.classList.remove('bg-[#F8FAFC]', 'text-slate-800', 'border-slate-300');
                    textarea.dispatchEvent(new Event('input'));
                    textarea.focus();
                });
            });

            const thirdPartyToggle = document.getElementById('is_third_party_booking');
            const thirdPartyFields = document.getElementById('third-party-fields');
            thirdPartyToggle?.addEventListener('change', function () {
                thirdPartyFields?.classList.toggle('hidden', !thirdPartyToggle.checked);
            });

            const quoteInput = document.getElementById('quoted_amount_ghs');
            const promoInput = document.getElementById('promo_code');
            const standardPricingFields = document.getElementById('standard-pricing-fields');
            const standardSummary = document.getElementById('standard-payment-summary');
            const customQuoteInfo = document.getElementById('custom-quote-info');
            const desktopSubmitBtn = document.getElementById('desktop-book-submit');
            const mobileSubmitBtn = document.getElementById('mobile-book-submit');
            const mobileBarLabel = document.getElementById('mobile-bar-label');
            const feeRate = {{ json_encode($platformFeeRate) }};
            const firstEligible = {{ json_encode($isFirstBookingEligible) }};

            function isCustomQuoteMode() {
                const checked = document.querySelector('.booking-mode-radio:checked');
                return checked && checked.value === 'custom_quote';
            }

            function syncBookingMode() {
                const custom = isCustomQuoteMode();
                standardPricingFields?.classList.toggle('hidden', custom);
                standardSummary?.classList.toggle('hidden', custom);
                customQuoteInfo?.classList.toggle('hidden', !custom);
                if (quoteInput) quoteInput.required = !custom;

                if (desktopSubmitBtn) desktopSubmitBtn.textContent = custom ? 'Request Free Quote' : 'Book Now';
                if (mobileSubmitBtn) mobileSubmitBtn.textContent = custom ? 'Request Free Quote' : 'Book Now';
                if (mobileBarLabel) mobileBarLabel.textContent = custom ? 'Free Quote Request' : 'Safe Payment Hold';

                updateEscrowSummary();
            }

            function updateEscrowSummary() {
                const mobilePayable = document.getElementById('mobile-bar-payable');
                if (isCustomQuoteMode()) {
                    if (mobilePayable) mobilePayable.textContent = 'GHS 0.00 Today';
                    return;
                }

                const gross = Math.max(0, parseFloat(quoteInput?.value || '0') || 0);
                const fee = Math.round(gross * feeRate * 100) / 100;
                const promoVal = (promoInput?.value || '').trim().toUpperCase();
                const discount = (promoVal === 'ADWUMAFREE' && firstEligible) ? fee : 0;
                const payable = Math.max(0, Math.round((gross - discount) * 100) / 100);
                const net = Math.max(0, Math.round((gross - fee) * 100) / 100);

                document.getElementById('summary-gross').textContent = 'GHS ' + gross.toFixed(2);
                document.getElementById('summary-fee').textContent = 'GHS ' + fee.toFixed(2);
                document.getElementById('summary-discount').textContent = '- GHS ' + discount.toFixed(2);
                document.getElementById('summary-discount-row')?.classList.toggle('hidden', discount <= 0);
                document.getElementById('summary-payable').textContent = 'GHS ' + payable.toFixed(2);
                document.getElementById('summary-net').textContent = 'GHS ' + net.toFixed(2);
                if (mobilePayable) mobilePayable.textContent = 'GHS ' + payable.toFixed(2);
            }

            document.querySelectorAll('.booking-mode-radio').forEach(function (radio) {
                radio.addEventListener('change', syncBookingMode);
            });
            quoteInput?.addEventListener('input', updateEscrowSummary);
            promoInput?.addEventListener('input', updateEscrowSummary);
            syncBookingMode();

            const areaCoords = @json($areaCoordinates);
            const latInput = document.getElementById('latitude');
            const lngInput = document.getElementById('longitude');
            const areaSelect = document.getElementById('area');
            const gpsInput = document.getElementById('ghanapost_gps');
            const mapWrapper = document.getElementById('booking-map-wrapper');
            const mapPlaceholder = document.getElementById('map-datasaver-placeholder');

            let map = null;
            let marker = null;

            function syncCoordinates(lat, lng) {
                if (latInput) latInput.value = Number(lat).toFixed(6);
                if (lngInput) lngInput.value = Number(lng).toFixed(6);
                if (map && marker) {
                    map.setView([lat, lng], 15);
                    marker.setLatLng([lat, lng]);
                }
            }

            function initMap() {
                if (map || typeof L === 'undefined' || !document.getElementById('booking-map')) return;
                mapPlaceholder?.classList.add('hidden');
                mapWrapper?.classList.remove('hidden');

                const initialLat = parseFloat(latInput?.value || '{{ $defaultCoords['lat'] }}');
                const initialLng = parseFloat(lngInput?.value || '{{ $defaultCoords['lng'] }}');

                map = L.map('booking-map').setView([initialLat, initialLng], 14);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                marker = L.marker([initialLat, initialLng], { draggable: true }).addTo(map);

                marker.on('dragend', function (e) {
                    const pos = e.target.getLatLng();
                    if (latInput) latInput.value = Number(pos.lat).toFixed(6);
                    if (lngInput) lngInput.value = Number(pos.lng).toFixed(6);
                });

                map.on('click', function (e) {
                    marker.setLatLng(e.latlng);
                    if (latInput) latInput.value = Number(e.latlng.lat).toFixed(6);
                    if (lngInput) lngInput.value = Number(e.latlng.lng).toFixed(6);
                });
            }

            if (window.AdwumaDataSaver && window.AdwumaDataSaver.isEnabled()) {
                mapWrapper?.classList.add('hidden');
                mapPlaceholder?.classList.remove('hidden');
            } else {
                initMap();
            }

            document.getElementById('load-map-now-btn')?.addEventListener('click', initMap);

            areaSelect?.addEventListener('change', function () {
                const coords = areaCoords[areaSelect.value];
                if (coords) syncCoordinates(coords.lat, coords.lng);
            });

            document.getElementById('locate-me-btn')?.addEventListener('click', function () {
                if (!navigator.geolocation) return;
                navigator.geolocation.getCurrentPosition(function (position) {
                    syncCoordinates(position.coords.latitude, position.coords.longitude);
                });
            });

            document.querySelectorAll('.saved-address-btn').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const area = btn.getAttribute('data-area') || '';
                    const gps = btn.getAttribute('data-gps') || '';
                    const lat = parseFloat(btn.getAttribute('data-lat') || '');
                    const lng = parseFloat(btn.getAttribute('data-lng') || '');

                    if (areaSelect && area) areaSelect.value = area;
                    if (gpsInput && gps) gpsInput.value = gps;

                    if (!isNaN(lat) && !isNaN(lng)) {
                        syncCoordinates(lat, lng);
                    } else if (area && areaCoords[area]) {
                        syncCoordinates(areaCoords[area].lat, areaCoords[area].lng);
                    }
                });
            });

            const draftFieldIds = ['problem_description', 'ghanapost_gps', 'quoted_amount_ghs', 'promo_code', 'guest_name', 'guest_phone', 'guest_email'];
            const bookingForm = document.getElementById('booking-form');

            try {
                const saved = JSON.parse(localStorage.getItem(draftKey) || 'null');
                if (saved && !textarea.value.trim()) {
                    let restoredAny = false;
                    draftFieldIds.forEach(function (id) {
                        const el = document.getElementById(id);
                        if (el && !el.value && saved[id]) {
                            el.value = saved[id];
                            restoredAny = true;
                        }
                    });
                    if (restoredAny) {
                        document.getElementById('draft-restored-banner')?.classList.remove('hidden');
                        updateEscrowSummary();
                    }
                }
            } catch (e) {}

            draftFieldIds.forEach(function (id) {
                const el = document.getElementById(id);
                el?.addEventListener('input', function () {
                    const payload = {};
                    draftFieldIds.forEach(function (fid) {
                        const field = document.getElementById(fid);
                        if (field) payload[fid] = field.value;
                    });
                    try { localStorage.setItem(draftKey, JSON.stringify(payload)); } catch (e) {}
                });
            });

            bookingForm?.addEventListener('submit', function () {
                try { localStorage.removeItem(draftKey); } catch (e) {}
            });
        })();
    </script>
@endpush
