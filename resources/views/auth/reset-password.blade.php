@extends('layouts.guest')

@section('title', 'Set New Password')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-extrabold text-slate-900">Set a new password</h1>
        <p class="mt-1 text-sm text-slate-600">
            Choose a new password with at least 8 characters.
        </p>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-3.5 text-sm text-red-800">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label for="email" class="block text-sm font-bold text-slate-800 mb-1.5">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-bold text-slate-800 mb-1.5">New Password</label>
            <input type="password" id="password" name="password" required placeholder="At least 8 characters"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-bold text-slate-800 mb-1.5">Confirm Password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
        </div>

        <button type="submit"
                class="w-full py-3 px-4 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold shadow-xs transition cursor-pointer">
            Save Password
        </button>
    </form>
@endsection
