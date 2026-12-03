<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>419 Page Expired — AdwumaCheck Ghana</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-900 antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-8 text-center space-y-4">
        <div class="flex items-center justify-center gap-2.5">
            <x-logo :size="44" />
            <span class="text-lg font-extrabold text-[#166534]">AdwumaCheck Ghana</span>
        </div>
        <h1 class="text-xl font-extrabold text-slate-900">Page timed out</h1>
        <p class="text-sm text-slate-600">
            Refresh the previous page and try again — no money was taken.
        </p>
        <div class="pt-2 flex justify-center gap-2.5">
            <button type="button" onclick="window.history.back()" class="px-5 py-2.5 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold cursor-pointer">Go Back</button>
            <a href="{{ url('/') }}" class="px-5 py-2.5 rounded-xl bg-white border border-slate-300 text-slate-800 text-sm font-bold">Home</a>
        </div>
    </div>
</body>
</html>
