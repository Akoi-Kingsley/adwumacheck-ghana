<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#166534">
    <title>@hasSection('title')@yield('title') — @endif AdwumaCheck Ghana</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-900 antialiased overflow-x-hidden">
    <div class="min-h-screen flex w-full overflow-x-hidden">
        {{-- Mobile Backdrop Overlay --}}
        <div id="admin-sidebar-backdrop"
             class="fixed inset-0 z-40 bg-slate-900/40 hidden lg:hidden"
             aria-hidden="true"></div>

        {{-- Collapsible Left Sidebar (#FFFFFF, border-r border-slate-200, w-72 on desktop, slide-over drawer on mobile) --}}
        <aside id="admin-sidebar"
               aria-label="Operations navigation"
               class="fixed inset-y-0 left-0 z-50 w-72 bg-white border-r border-slate-200 flex flex-col justify-between transform -translate-x-full lg:translate-x-0 lg:static lg:shrink-0 transition-all duration-200">
            <div class="flex flex-col min-h-0 flex-1">
                {{-- Brand Header: Circular SVG Logo + Full Unclipped Title (no sub-badge) --}}
                <div class="h-16 px-4 border-b border-slate-200 flex items-center justify-between gap-2 shrink-0">
                    <a href="{{ route('admin.index') }}" class="flex items-center gap-2.5 min-w-0 focus:outline-none">
                        <x-logo :size="36" />
                        <span class="sidebar-label text-sm font-bold whitespace-nowrap text-[#166534]">
                            AdwumaCheck Ghana
                        </span>
                    </a>

                    {{-- Mobile Close Button --}}
                    <button type="button"
                            id="admin-sidebar-close"
                            aria-label="Close menu"
                            class="lg:hidden p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>

                    {{-- Desktop Collapse / Expand Button --}}
                    <button type="button"
                            id="admin-sidebar-collapse"
                            aria-label="Collapse sidebar"
                            title="Collapse or expand sidebar"
                            class="hidden lg:inline-flex p-1.5 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-[#166534] cursor-pointer shrink-0">
                        <svg id="admin-collapse-icon" class="w-4 h-4 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                </div>

                {{-- Admin Navigation Links --}}
                <nav class="p-3 space-y-1.5 overflow-y-auto flex-1">
                    <a href="{{ route('admin.index') }}"
                       data-admin-nav="overview"
                       class="admin-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-bold transition bg-[#166534] text-white shadow-xs">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                        <span class="sidebar-label leading-snug">Applications &amp; Overview</span>
                    </a>

                    <a href="{{ route('admin.index') }}#escrow-ledger"
                       data-admin-nav="escrow-ledger"
                       class="admin-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-green-50 hover:text-[#166534] transition">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span class="sidebar-label leading-snug">Safe Payment Holds</span>
                    </a>

                    <a href="{{ route('admin.index') }}#disputes"
                       data-admin-nav="disputes"
                       class="admin-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-green-50 hover:text-[#166534] transition">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        <span class="sidebar-label leading-snug">24-Hour Support &amp; Warranty</span>
                    </a>

                    <a href="{{ route('admin.index') }}#payouts"
                       data-admin-nav="payouts"
                       class="admin-nav-link flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-green-50 hover:text-[#166534] transition">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span class="sidebar-label leading-snug">Artisan MoMo Payouts</span>
                    </a>

                    <div class="pt-3 mt-3 border-t border-slate-200">
                        <a href="{{ route('home') }}"
                           class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-slate-100 transition">
                            <svg class="w-5 h-5 shrink-0 text-slate-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                            </svg>
                            <span class="sidebar-label leading-snug">Back to Public Directory</span>
                        </a>
                    </div>
                </nav>
            </div>

            {{-- Admin Account Footer --}}
            <div class="p-3 border-t border-slate-200 bg-[#F8FAFC] shrink-0">
                <div class="sidebar-label mb-2 px-1">
                    <p class="text-xs font-extrabold text-slate-900 truncate">{{ auth()->user()->name }}</p>
                    <p class="text-[11px] font-medium text-slate-500 truncate">{{ auth()->user()->email }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-white border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-100 transition cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span class="sidebar-label">Log Out</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Right Main Workspace Column --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Mobile Top Bar to Open Slide-Over Drawer --}}
            <header class="lg:hidden sticky top-0 z-30 h-16 bg-white border-b border-slate-200 px-4 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <button type="button"
                            id="admin-sidebar-open"
                            aria-label="Open menu"
                            aria-expanded="false"
                            class="p-2 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-100 cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <a href="{{ route('admin.index') }}" class="flex items-center gap-2 min-w-0">
                        <x-logo :size="34" />
                        <span class="text-sm font-bold whitespace-nowrap text-[#166534]">AdwumaCheck Ghana</span>
                    </a>
                </div>
                <a href="{{ route('home') }}" class="text-xs font-bold text-[#166534] hover:underline shrink-0">
                    Directory &rarr;
                </a>
            </header>

            {{-- Flash Alerts --}}
            @if(session('success') || session('error'))
                <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-5">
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

            {{-- Admin Page Body --}}
            <main class="flex-1 w-full min-w-0">
                @yield('content')
            </main>
        </div>
    </div>

    <script>
        (function () {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('admin-sidebar-backdrop');
            const openBtn = document.getElementById('admin-sidebar-open');
            const closeBtn = document.getElementById('admin-sidebar-close');
            const collapseBtn = document.getElementById('admin-sidebar-collapse');
            const collapseIcon = document.getElementById('admin-collapse-icon');
            const navLinks = document.querySelectorAll('.admin-nav-link');

            function openMobileDrawer() {
                sidebar?.classList.remove('-translate-x-full');
                backdrop?.classList.remove('hidden');
                openBtn?.setAttribute('aria-expanded', 'true');
            }

            function closeMobileDrawer() {
                sidebar?.classList.add('-translate-x-full');
                backdrop?.classList.add('hidden');
                openBtn?.setAttribute('aria-expanded', 'false');
            }

            openBtn?.addEventListener('click', openMobileDrawer);
            closeBtn?.addEventListener('click', closeMobileDrawer);
            backdrop?.addEventListener('click', closeMobileDrawer);

            // Desktop collapsible sidebar rail (w-72 expanded, w-20 collapsed)
            function applyDesktopCollapse(collapsed) {
                if (!sidebar) return;
                sidebar.classList.toggle('lg:w-20', collapsed);
                sidebar.classList.toggle('lg:w-72', !collapsed);
                sidebar.querySelectorAll('.sidebar-label').forEach(function (el) {
                    el.classList.toggle('lg:hidden', collapsed);
                });
                collapseIcon?.classList.toggle('rotate-180', collapsed);
            }

            if (localStorage.getItem('adwuma_admin_sidebar_collapsed') === '1') {
                applyDesktopCollapse(true);
            }

            collapseBtn?.addEventListener('click', function () {
                const next = localStorage.getItem('adwuma_admin_sidebar_collapsed') !== '1';
                localStorage.setItem('adwuma_admin_sidebar_collapsed', next ? '1' : '0');
                applyDesktopCollapse(next);
            });

            // Default active link is Applications & Overview when on /admin; switch only on anchor clicks/hashchange
            function setActiveKey(activeKey) {
                navLinks.forEach(function (link) {
                    const isMatch = link.getAttribute('data-admin-nav') === activeKey;
                    link.classList.toggle('bg-[#166534]', isMatch);
                    link.classList.toggle('text-white', isMatch);
                    link.classList.toggle('font-bold', isMatch);
                    link.classList.toggle('shadow-xs', isMatch);
                    link.classList.toggle('text-slate-700', !isMatch);
                    link.classList.toggle('font-semibold', !isMatch);
                    link.classList.toggle('hover:bg-green-50', !isMatch);
                    link.classList.toggle('hover:text-[#166534]', !isMatch);
                });
            }

            function syncFromHash() {
                const hash = (window.location.hash || '').replace('#', '');
                const activeKey = ['escrow-ledger', 'disputes', 'payouts'].includes(hash) ? hash : 'overview';
                setActiveKey(activeKey);
            }

            navLinks.forEach(function (link) {
                link.addEventListener('click', function () {
                    const key = link.getAttribute('data-admin-nav') || 'overview';
                    setActiveKey(key);
                    closeMobileDrawer();
                });
            });

            window.addEventListener('hashchange', syncFromHash);
            syncFromHash();
        })();
    </script>
    @stack('scripts')
</body>
</html>
