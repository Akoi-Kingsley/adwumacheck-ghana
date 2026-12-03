<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Access Denied — AdwumaCheck Ghana</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-900 antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-8 text-center space-y-4">
        <div class="flex items-center justify-center gap-2.5">
            <x-logo :size="44" />
            <span class="text-lg font-extrabold text-[#166534]">AdwumaCheck Ghana</span>
        </div>
        <h1 class="text-xl font-extrabold text-slate-900">You cannot open this page</h1>
        <p class="text-sm text-slate-600">
            Only the person who made this booking or the assigned artisan can view it.
        </p>
        <div class="pt-2 flex justify-center gap-2.5">
            <a href="{{ url('/') }}" class="px-5 py-2.5 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold">Find Artisans</a>
            <a href="{{ url('/jobs') }}" class="px-5 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-800 text-sm font-bold">My Bookings</a>
        </div>
    </div>
</body>
</html>
