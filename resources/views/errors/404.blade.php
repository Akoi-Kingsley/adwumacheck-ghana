<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 Page Not Found — AdwumaCheck Ghana</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-slate-900 antialiased flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-8 text-center space-y-4">
        <div class="flex items-center justify-center gap-2.5">
            <x-logo :size="44" />
            <span class="text-lg font-extrabold text-[#166534]">AdwumaCheck Ghana</span>
        </div>
        <h1 class="text-xl font-extrabold text-slate-900">Page not found</h1>
        <p class="text-sm text-slate-600">
            This link may have moved — go back home to find an ID Checked artisan near you.
        </p>
        <div class="pt-2">
            <a href="{{ url('/') }}" class="inline-flex px-5 py-2.5 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold">Find Artisans</a>
        </div>
    </div>
</body>
</html>
