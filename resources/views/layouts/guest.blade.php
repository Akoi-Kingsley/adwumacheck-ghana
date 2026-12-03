<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign In') — AdwumaCheck Ghana</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-900 antialiased flex flex-col justify-between overflow-x-hidden">
    <div class="w-full max-w-lg mx-auto px-4 py-8 sm:py-12">
        {{-- Guest Auth Header: Logo + Title ONLY (no subtitle badge underneath) --}}
        <div class="flex items-center justify-center mb-6">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3 focus:outline-none">
                <x-logo :size="48" />
                <span class="text-xl sm:text-2xl font-extrabold tracking-tight text-[#166534]">
                    AdwumaCheck Ghana
                </span>
            </a>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-8">
            @yield('content')
        </div>

        <div class="text-center mt-5">
            <a href="{{ route('home') }}" class="text-sm font-semibold text-[#166534] hover:underline">
                &larr; Back to Artisans
            </a>
        </div>
    </div>
</body>
</html>
