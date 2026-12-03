<!DOCTYPE html>
<html lang="{{ session('adwuma_locale', 'en') === 'tw' ? 'ak' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#166534">
    <title>@hasSection('title')@yield('title') — @endif AdwumaCheck Ghana</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-900 antialiased flex flex-col overflow-x-hidden">
    @php
        $uiLang = session('adwuma_locale', 'en');
    @endphp

    {{-- Minimal, Uncluttered Top Navigation Bar --}}
    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur-xs border-b border-slate-200/80">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-3">
                {{-- Brand Mark: Circular SVG Logo + Title ONLY (no sub-badge) --}}
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 min-w-0 shrink-0 focus:outline-none">
                    <x-logo :size="40" />
                    <span class="text-base sm:text-lg font-extrabold tracking-tight text-[#166534] truncate">
                        AdwumaCheck Ghana
                    </span>
                </a>

                {{-- Desktop Navigation: Max 3 Clean Actions --}}
                <nav class="hidden md:flex items-center gap-3 shrink-0" aria-label="Main navigation">
                    {{-- 1. EN | Twi Switcher --}}
                    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-[#F8FAFC] p-0.5 text-xs font-bold" role="group" aria-label="Language switcher">
                        <form method="POST" action="{{ route('locale.switch', 'en') }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-md transition cursor-pointer {{ $uiLang === 'en' ? 'bg-[#166534] text-white' : 'text-slate-600 hover:text-slate-900' }}">EN</button>
                        </form>
                        <form method="POST" action="{{ route('locale.switch', 'tw') }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-md transition cursor-pointer {{ $uiLang === 'tw' ? 'bg-[#166534] text-white' : 'text-slate-600 hover:text-slate-900' }}">Twi</button>
                        </form>
                    </div>

                    @auth
                        {{-- 2. My Jobs --}}
                        <a href="{{ route('jobs.index') }}"
                           class="px-3.5 py-2 rounded-xl text-sm font-semibold transition {{ request()->routeIs('jobs.*') ? 'bg-emerald-50 text-[#166534]' : 'text-slate-700 hover:bg-slate-100' }}">
                            {{ \App\Support\UiText::get('my_jobs') }}
                        </a>

                        {{-- 3. Compact User Menu --}}
                        <div class="relative" id="user-menu-wrapper">
                            <button type="button"
                                    id="user-menu-toggle"
                                    aria-haspopup="true"
                                    aria-expanded="false"
                                    class="inline-flex items-center gap-2 pl-1.5 pr-3 py-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 transition cursor-pointer">
                                @php
                                    $userParts = preg_split('/\s+/', trim(auth()->user()->name)) ?: [];
                                    $userInitials = strtoupper(substr($userParts[0] ?? 'U', 0, 1) . substr($userParts[1] ?? '', 0, 1));
                                @endphp
                                <span class="w-7 h-7 rounded-full bg-emerald-50 border border-emerald-200 text-[#166534] text-xs font-bold flex items-center justify-center shrink-0">
                                    {{ $userInitials }}
                                </span>
                                <span class="text-sm font-semibold text-slate-800 max-w-[110px] truncate">{{ auth()->user()->name }}</span>
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div id="user-menu-dropdown"
                                 class="hidden absolute right-0 mt-2 w-56 rounded-2xl bg-white border border-slate-200 shadow-lg py-2 z-50">
                                <div class="px-4 py-2 border-b border-slate-100">
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                                    <p class="text-xs text-slate-500 capitalize">{{ auth()->user()->role }}</p>
                                </div>

                                <div class="py-1">
                                    <a href="{{ route('jobs.index') }}" class="block px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 hover:text-[#166534]">
                                        {{ \App\Support\UiText::get('my_jobs') }}
                                    </a>
                                    @if(auth()->user()->isCustomer())
                                        <a href="{{ route('addresses.index') }}" class="block px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 hover:text-[#166534]">
                                            {{ \App\Support\UiText::get('saved_addresses') }}
                                        </a>
                                    @endif
                                    @if(auth()->user()->isArtisan())
                                        <a href="{{ route('wallet.show') }}" class="block px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 hover:text-[#166534]">
                                            {{ \App\Support\UiText::get('momo_wallet') }}
                                        </a>
                                    @endif
                                    @if(auth()->user()->isAdmin())
                                        <a href="{{ route('admin.index') }}" class="block px-4 py-2 text-sm font-semibold text-[#166534] hover:bg-emerald-50">
                                            Operations Dashboard
                                        </a>
                                    @endif
                                </div>

                                <div class="pt-1 border-t border-slate-100">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="w-full text-left px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 hover:text-red-700 cursor-pointer">
                                            {{ \App\Support\UiText::get('log_out') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @else
                        {{-- 2. Join as Artisan --}}
                        <a href="{{ route('register') }}"
                           class="px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:text-[#166534] hover:bg-emerald-50/70 transition">
                            {{ \App\Support\UiText::get('join_as_artisan') }}
                        </a>

                        {{-- 3. Sign In --}}
                        <a href="{{ route('login') }}"
                           class="px-4 py-2 rounded-xl text-sm font-semibold bg-[#166534] text-white hover:bg-[#14532d] shadow-xs transition">
                            {{ \App\Support\UiText::get('sign_in') }}
                        </a>
                    @endauth
                </nav>

                {{-- Mobile Menu Toggle --}}
                <button type="button"
                        id="mobile-menu-toggle"
                        aria-label="Toggle navigation menu"
                        aria-expanded="false"
                        class="md:hidden inline-flex items-center justify-center p-2 rounded-xl text-slate-700 border border-slate-200 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        {{-- Mobile Dropdown Menu --}}
        <div id="mobile-menu" class="hidden md:hidden bg-white border-t border-slate-200 px-4 py-4 space-y-3">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <span class="text-xs font-semibold text-slate-500">Language</span>
                <div class="inline-flex items-center rounded-lg border border-slate-200 bg-[#F8FAFC] p-0.5 text-xs font-bold">
                    <form method="POST" action="{{ route('locale.switch', 'en') }}">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-md {{ $uiLang === 'en' ? 'bg-[#166534] text-white' : 'text-slate-600' }}">EN</button>
                    </form>
                    <form method="POST" action="{{ route('locale.switch', 'tw') }}">
                        @csrf
                        <button type="submit" class="px-2.5 py-1 rounded-md {{ $uiLang === 'tw' ? 'bg-[#166534] text-white' : 'text-slate-600' }}">Twi</button>
                    </form>
                </div>
            </div>

            @auth
                <a href="{{ route('jobs.index') }}" class="block px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-800 hover:bg-slate-100">
                    {{ \App\Support\UiText::get('my_jobs') }}
                </a>
                @if(auth()->user()->isCustomer())
                    <a href="{{ route('addresses.index') }}" class="block px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-800 hover:bg-slate-100">
                        {{ \App\Support\UiText::get('saved_addresses') }}
                    </a>
                @endif
                @if(auth()->user()->isArtisan())
                    <a href="{{ route('wallet.show') }}" class="block px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-800 hover:bg-slate-100">
                        {{ \App\Support\UiText::get('momo_wallet') }}
                    </a>
                @endif
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.index') }}" class="block px-3 py-2.5 rounded-xl text-sm font-semibold text-[#166534] bg-emerald-50">
                        Operations Dashboard
                    </a>
                @endif
                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                        <p class="text-xs text-slate-500 capitalize">{{ auth()->user()->role }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 border border-slate-300">
                            {{ \App\Support\UiText::get('log_out') }}
                        </button>
                    </form>
                </div>
            @else
                <div class="grid grid-cols-2 gap-2.5 pt-1">
                    <a href="{{ route('register') }}" class="text-center px-3 py-2.5 rounded-xl text-sm font-semibold border border-slate-300 text-slate-800">
                        {{ \App\Support\UiText::get('join_as_artisan') }}
                    </a>
                    <a href="{{ route('login') }}" class="text-center px-3 py-2.5 rounded-xl text-sm font-semibold bg-[#166534] text-white">
                        {{ \App\Support\UiText::get('sign_in') }}
                    </a>
                </div>
            @endauth
        </div>
    </header>

    {{-- One-Time Guest Quick-Book Welcome Banner & Flash Alerts --}}
    @if(session('guest_welcome_banner') || session('success') || session('error'))
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4 space-y-2.5">
            @if(session('guest_welcome_banner'))
                <div class="rounded-xl bg-amber-50 border border-amber-300 px-4 py-3.5 text-sm font-semibold text-amber-950 flex items-start gap-2.5">
                    <span class="text-lg leading-none">★</span>
                    <span>{{ session('guest_welcome_banner') }}</span>
                </div>
            @endif

            @if(session('success'))
                <div class="rounded-xl bg-green-50 border border-green-300 px-4 py-3 text-sm font-medium text-[#166534] flex items-start gap-2.5">
                    <svg class="w-5 h-5 shrink-0 mt-0.5 text-[#166534]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="rounded-xl bg-red-50 border border-red-300 px-4 py-3 text-sm font-medium text-red-800 flex items-start gap-2.5">
                    <svg class="w-5 h-5 shrink-0 mt-0.5 text-red-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
        </div>
    @endif

    {{-- Main Page Content --}}
    <main class="flex-1 w-full">
        @yield('content')
    </main>

    {{-- Clean Single-Row Footer --}}
    <footer class="bg-white border-t border-slate-200/80 pb-20 md:pb-0">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <x-logo :size="30" />
                <span class="text-sm font-bold text-[#166534]">AdwumaCheck Ghana</span>
            </a>

            <div class="flex flex-wrap items-center justify-center gap-4 sm:gap-6 text-xs sm:text-sm font-medium text-slate-600">
                <a href="https://wa.me/233200000001?text={{ urlencode('Hello AdwumaCheck Ghana Support, I need help with a booking.') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="hover:text-[#166534] transition">
                    Support WhatsApp
                </a>

                <button type="button"
                        id="data-saver-toggle"
                        aria-pressed="false"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200 bg-[#F8FAFC] text-xs font-semibold text-slate-700 hover:bg-slate-100 transition cursor-pointer">
                    {{ \App\Support\UiText::get('data_saver') }}: <span class="data-saver-state">OFF</span>
                </button>

                <button type="button"
                        id="terms-modal-open"
                        class="hover:text-[#166534] transition cursor-pointer">
                    Terms
                </button>
            </div>
        </div>
    </footer>

    {{-- Lightweight Safe Payment Terms Dialog --}}
    <div id="terms-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="terms-modal-title">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full p-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 id="terms-modal-title" class="text-base font-bold text-slate-900">Safe Payment Terms</h2>
                <button type="button" id="terms-modal-close" aria-label="Close terms" class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <ul class="space-y-2 text-xs sm:text-sm text-slate-600 leading-relaxed">
                <li>• Every artisan on AdwumaCheck Ghana submits a valid Ghana Card for review before listing.</li>
                <li>• Your payment is held safely until the job is finished and you share your 4-digit Finish Code.</li>
                <li>• Every completed job carries a 7-day workmanship warranty for free follow-up checks.</li>
                <li>• If an artisan is already on the way and you cancel, a flat GHS 20 transport fee applies.</li>
            </ul>
        </div>
    </div>

    <script>
        (function () {
            // Mobile menu toggle
            document.getElementById('mobile-menu-toggle')?.addEventListener('click', function () {
                const menu = document.getElementById('mobile-menu');
                const expanded = this.getAttribute('aria-expanded') === 'true';
                this.setAttribute('aria-expanded', expanded ? 'false' : 'true');
                menu?.classList.toggle('hidden');
            });

            // Desktop user menu dropdown
            const userMenuToggle = document.getElementById('user-menu-toggle');
            const userMenuDropdown = document.getElementById('user-menu-dropdown');
            const userMenuWrapper = document.getElementById('user-menu-wrapper');
            userMenuToggle?.addEventListener('click', function () {
                const isOpen = !userMenuDropdown?.classList.contains('hidden');
                userMenuDropdown?.classList.toggle('hidden', isOpen);
                userMenuToggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            });
            document.addEventListener('click', function (e) {
                if (userMenuWrapper && !userMenuWrapper.contains(e.target)) {
                    userMenuDropdown?.classList.add('hidden');
                    userMenuToggle?.setAttribute('aria-expanded', 'false');
                }
            });

            // Lightweight Terms modal
            const termsModal = document.getElementById('terms-modal');
            document.getElementById('terms-modal-open')?.addEventListener('click', function () {
                termsModal?.classList.remove('hidden');
            });
            document.getElementById('terms-modal-close')?.addEventListener('click', function () {
                termsModal?.classList.add('hidden');
            });
            termsModal?.addEventListener('click', function (e) {
                if (e.target === termsModal) termsModal.classList.add('hidden');
            });

            // Data Saver Mode toggle persisted in localStorage
            window.AdwumaDataSaver = {
                isEnabled: function () {
                    return localStorage.getItem('adwuma_data_saver') === '1';
                },
                toggle: function () {
                    const next = !this.isEnabled();
                    localStorage.setItem('adwuma_data_saver', next ? '1' : '0');
                    this.syncUi();
                    window.dispatchEvent(new CustomEvent('adwuma:datasaver-changed', { detail: { enabled: next } }));
                },
                syncUi: function () {
                    const enabled = this.isEnabled();
                    document.querySelectorAll('.data-saver-state').forEach(function (el) {
                        el.textContent = enabled ? 'ON' : 'OFF';
                    });
                    const btn = document.getElementById('data-saver-toggle');
                    if (btn) {
                        btn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
                        btn.classList.toggle('bg-amber-50', enabled);
                        btn.classList.toggle('border-amber-300', enabled);
                        btn.classList.toggle('text-amber-950', enabled);
                    }
                }
            };

            document.getElementById('data-saver-toggle')?.addEventListener('click', function () { window.AdwumaDataSaver.toggle(); });
            window.AdwumaDataSaver.syncUi();

            // Smart Ghana Input Helpers (GhanaPostGPS auto-uppercase & hyphenation, 4-digit PINs)
            document.querySelectorAll('[data-ghana-gps]').forEach(function (input) {
                input.addEventListener('input', function () {
                    const raw = input.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
                    let formatted = raw;
                    if (raw.length > 2) {
                        const prefix = raw.slice(0, 2);
                        const rest = raw.slice(2);
                        if (rest.length > 3) {
                            const midLen = rest.length > 7 ? 4 : 3;
                            formatted = prefix + '-' + rest.slice(0, midLen) + '-' + rest.slice(midLen, midLen + 4);
                        } else {
                            formatted = prefix + '-' + rest;
                        }
                    }
                    input.value = formatted;
                });
            });

            document.querySelectorAll('[data-numeric-pin]').forEach(function (input) {
                input.addEventListener('input', function () {
                    input.value = input.value.replace(/\D/g, '').slice(0, 4);
                });
            });

            // Register PWA Service Worker
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', function () {
                    navigator.serviceWorker.register('/sw.js').catch(function () {});
                });
            }
        })();
    </script>
    @stack('scripts')
</body>
</html>
