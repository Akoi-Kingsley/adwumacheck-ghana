@extends('layouts.guest')

@section('title', 'Reset Password')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl font-extrabold text-slate-900">Forgot your password?</h1>
        <p class="mt-1 text-sm text-slate-600">
            Enter your email address and we will send you a link to set a new password.
        </p>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-xl bg-green-50 border border-green-200 p-3.5 text-sm text-[#166534]">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded-xl bg-red-50 border border-red-200 p-3.5 text-sm text-red-800">
            <ul class="list-disc list-inside space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-sm font-bold text-slate-800 mb-1.5">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
        </div>
        <button type="submit"
                class="w-full py-3 px-4 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold shadow-xs transition cursor-pointer">
            Send Reset Link
        </button>
    </form>
@endsection
