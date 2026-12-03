@extends('layouts.guest')

@section('title', 'Sign In')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Sign In</h1>
        <p class="mt-1 text-sm text-slate-600">
            Sign in with your email or Ghana phone number to view your bookings.
        </p>
    </div>

    @if($errors->any())
        <div class="mb-5 rounded-xl bg-red-50 border border-red-200 p-3.5 text-sm text-red-800">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="login" class="block text-sm font-bold text-slate-800 mb-1.5">
                Email or Phone Number (MoMo)
            </label>
            <input type="text" id="login" name="login" value="{{ old('login') }}" required autofocus
                   placeholder="e.g. name@example.com or 024 123 4567"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-bold text-slate-800 mb-1.5">Password</label>
            <input type="password" id="password" name="password" required placeholder="Enter your password"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
        </div>

        <div class="flex items-center justify-between gap-2">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#166534] focus:ring-[#166534]">
                Keep me signed in
            </label>
            <a href="{{ route('password.request') }}" class="text-xs font-bold text-[#166534] hover:underline">
                Forgot password?
            </a>
        </div>

        <button type="submit"
                class="w-full py-3 px-4 min-h-[46px] rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold shadow-xs transition cursor-pointer">
            Sign In
        </button>
    </form>

    <div class="mt-6 pt-5 border-t border-slate-200 text-center text-sm text-slate-600">
        New here?
        <a href="{{ route('register') }}" class="font-bold text-[#166534] hover:underline">Create Account</a>
    </div>
@endsection
