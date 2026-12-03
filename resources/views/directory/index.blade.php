@extends('layouts.app')

@section('title', 'Trusted Local Artisans, Safe Payment')

@section('content')
    {{-- Spacious Hero & Single Search Card --}}
    <section class="bg-gradient-to-b from-emerald-50/60 to-[#F8FAFC] py-12 md:py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto">
                <h1 class="text-3xl md:text-5xl font-bold tracking-tight text-slate-900 leading-[1.12]">
                    {{ \App\Support\UiText::get('hero_title') }}
                </h1>
                <p class="mt-4 text-base md:text-lg text-slate-600 max-w-xl mx-auto leading-relaxed">
                    {{ \App\Support\UiText::get('hero_sub') }}
                </p>
            </div>

            {{-- Single Sleek Search Card (Zero-Reload AJAX Live Filter) --}}
            <form id="directory-filter-form" method="GET" action="{{ route('home') }}" class="mt-8 max-w-4xl mx-auto">
                <div class="bg-white shadow-lg border border-slate-200/80 rounded-2xl p-3">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
                        <div class="md:col-span-5 min-w-0">
                            <label for="location" class="block text-xs font-semibold text-slate-500 px-1 mb-1">
                                {{ \App\Support\UiText::get('service_area') }}
                            </label>
                            <select id="location" name="location"
                                    class="live-filter-input w-full min-h-[48px] rounded-xl bg-[#F8FAFC] border border-slate-200 px-3.5 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:border-[#166534] focus:ring-2 focus:ring-emerald-200 focus:outline-none transition">
                                <option value="">All Areas in Ghana</option>
                                @foreach($corridors as $corridorName => $areas)
                                    <optgroup label="{{ $corridorName }}">
                                        <option value="corridor:{{ $corridorName }}" @selected($selectedLocation === 'corridor:' . $corridorName)>
                                            All of {{ $corridorName }}
                                        </option>
                                        @foreach($areas as $areaName)
                                            <option value="{{ $areaName }}" @selected($selectedLocation === $areaName)>
                                                {{ $areaName }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-5 min-w-0">
                            <label for="trade" class="block text-xs font-semibold text-slate-500 px-1 mb-1">
                                {{ \App\Support\UiText::get('trade_category') }}
                            </label>
                            <select id="trade" name="trade"
                                    class="live-filter-input w-full min-h-[48px] rounded-xl bg-[#F8FAFC] border border-slate-200 px-3.5 py-2.5 text-sm font-medium text-slate-900 focus:bg-white focus:border-[#166534] focus:ring-2 focus:ring-emerald-200 focus:outline-none transition">
                                <option value="">All Trades</option>
                                @foreach(array_keys($trades) as $tradeName)
                                    <option value="{{ $tradeName }}" @selected($selectedTrade === $tradeName)>
                                        {{ $tradeName }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-2 min-w-0">
                            <button type="submit"
                                    class="w-full min-h-[48px] px-5 py-2.5 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-semibold shadow-xs transition cursor-pointer">
                                {{ \App\Support\UiText::get('filter') }}
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Lightweight Inline Filter Pill Underneath --}}
                <div class="mt-3.5 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 text-sm">
                    <label class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-slate-200/90 shadow-xs font-medium text-slate-700 hover:border-[#166534]/50 has-[:checked]:bg-emerald-50 has-[:checked]:border-[#166534] has-[:checked]:text-[#166534] cursor-pointer select-none transition">
                        <input type="checkbox"
                               name="available_now"
                               value="1"
                               @checked($availableOnly)
                               class="live-filter-input w-4 h-4 rounded border-slate-300 text-[#166534] focus:ring-[#166534]">
                        <span>{{ \App\Support\UiText::get('available_now') }}</span>
                    </label>

                    <a href="{{ route('home') }}"
                       id="directory-reset-link"
                       class="text-sm font-semibold text-[#166534] hover:underline {{ ($selectedLocation !== '' || $selectedTrade !== '' || $availableOnly) ? '' : 'hidden' }}">
                        {{ \App\Support\UiText::get('reset') }}
                    </a>

                    <span id="live-search-status" class="text-xs font-semibold text-[#166534] hidden">Updating...</span>
                </div>
            </form>
        </div>
    </section>

    {{-- Clean Artisan Directory Grid (Live Fetch Target) --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-2 pb-14">
        @include('directory._grid')
    </section>

    {{-- Calm 3-Step "How Safe Payment Works" Strip --}}
    <section class="bg-white border-t border-slate-200/70 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-center text-lg sm:text-xl font-bold text-slate-900 mb-9">
                How Safe Payment Works
            </h2>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-5xl mx-auto">
                <div class="text-center px-2">
                    <div class="w-11 h-11 rounded-full bg-emerald-50 border border-emerald-200/80 text-[#166534] flex items-center justify-center mx-auto mb-3.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Choose an ID-Checked Artisan</h3>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                        Every artisan&apos;s Ghana Card is checked before they appear here.
                    </p>
                </div>

                <div class="text-center px-2">
                    <div class="w-11 h-11 rounded-full bg-emerald-50 border border-emerald-200/80 text-[#166534] flex items-center justify-center mx-auto mb-3.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Money Held Safely</h3>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                        Your payment stays locked in safe hold&mdash;never paid upfront before work starts.
                    </p>
                </div>

                <div class="text-center px-2">
                    <div class="w-11 h-11 rounded-full bg-emerald-50 border border-emerald-200/80 text-[#166534] flex items-center justify-center mx-auto mb-3.5">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                    </div>
                    <h3 class="text-sm sm:text-base font-bold text-slate-900">Give Your 4-Digit Finish Code</h3>
                    <p class="mt-1.5 text-sm text-slate-600 leading-relaxed">
                        Inspect the completed job first, then share your 4-digit code to release payment.
                    </p>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (function () {
            const form = document.getElementById('directory-filter-form');
            const statusEl = document.getElementById('live-search-status');
            const resetLink = document.getElementById('directory-reset-link');

            async function runLiveFilter() {
                if (!form) return;
                const params = new URLSearchParams(new FormData(form));
                const cleanParams = new URLSearchParams();
                for (const [key, val] of params.entries()) {
                    if (String(val).trim() !== '') {
                        cleanParams.set(key, String(val).trim());
                    }
                }

                const queryStr = cleanParams.toString();
                const displayUrl = queryStr ? ('/?' + queryStr) : '/';
                const fetchUrl = queryStr ? ('/?partial=1&' + queryStr) : '/?partial=1';

                if (resetLink) {
                    resetLink.classList.toggle('hidden', queryStr === '');
                }

                statusEl?.classList.remove('hidden');

                try {
                    const response = await fetch(fetchUrl, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    if (!response.ok) return;
                    const html = await response.text();
                    const gridContainer = document.getElementById('artisan-directory-grid');
                    if (gridContainer) {
                        gridContainer.outerHTML = html;
                    }
                    window.history.replaceState({}, '', displayUrl);
                } catch (e) {
                } finally {
                    statusEl?.classList.add('hidden');
                }
            }

            form?.querySelectorAll('.live-filter-input').forEach(function (el) {
                el.addEventListener('change', runLiveFilter);
            });

            form?.addEventListener('submit', function (e) {
                e.preventDefault();
                runLiveFilter();
            });
        })();
    </script>
@endpush
