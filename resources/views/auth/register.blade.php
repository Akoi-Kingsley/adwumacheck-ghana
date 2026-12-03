@extends('layouts.guest')

@section('title', 'Create Account')

@section('content')
    <div class="mb-6">
        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Create Account</h1>
        <p class="mt-1 text-sm text-slate-600">
            Create your account to hire ID-checked artisans or offer your services.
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

    <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-bold text-slate-800 mb-1.5">Your Full Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required autocomplete="name"
                   placeholder="e.g. Kwame Mensah"
                   class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="phone" class="block text-sm font-bold text-slate-800 mb-1.5">Phone Number (MoMo)</label>
                <input type="tel" inputmode="tel" id="phone" name="phone" value="{{ old('phone') }}" required autocomplete="tel"
                       placeholder="e.g. 024 123 4567"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
            </div>

            <div>
                <label for="email" class="block text-sm font-bold text-slate-800 mb-1.5">Email Address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                       placeholder="e.g. kwame@example.com"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:ring-2 focus:ring-green-200 focus:outline-none">
            </div>
        </div>

        <div>
            <span class="block text-sm font-bold text-slate-800 mb-2">Account Type</span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="relative flex items-start gap-2.5 p-3 rounded-xl border border-slate-300 bg-white cursor-pointer has-[:checked]:border-[#166534] has-[:checked]:bg-green-50/70 transition">
                    <input type="radio" name="role" value="customer" @checked(old('role', 'customer') === 'customer') class="role-radio mt-0.5 text-[#166534] focus:ring-[#166534]">
                    <span class="text-xs sm:text-sm font-semibold text-slate-900 leading-snug">
                        I want to hire an artisan
                    </span>
                </label>

                <label class="relative flex items-start gap-2.5 p-3 rounded-xl border border-slate-300 bg-white cursor-pointer has-[:checked]:border-[#166534] has-[:checked]:bg-green-50/70 transition">
                    <input type="radio" name="role" value="artisan" @checked(old('role') === 'artisan') class="role-radio mt-0.5 text-[#166534] focus:ring-[#166534]">
                    <span class="text-xs sm:text-sm font-semibold text-slate-900 leading-snug">
                        I am an artisan offering services
                    </span>
                </label>
            </div>
        </div>

        {{-- Artisan Details (Shown only when Artisan account type is selected) --}}
        <div id="artisan-fields" class="{{ old('role') === 'artisan' ? '' : 'hidden' }} space-y-4 rounded-xl bg-[#F8FAFC] border border-slate-200 p-4">
            <div class="border-b border-slate-200 pb-2">
                <h2 class="text-xs font-extrabold uppercase tracking-wide text-[#166534]">Your Work &amp; Ghana Card ID</h2>
                <p class="text-xs text-slate-600 mt-0.5">We check your Ghana Card ID before listing your profile.</p>
            </div>

            <div>
                <label for="trade" class="block text-sm font-bold text-slate-800 mb-1.5">Type of Work</label>
                <select id="trade" name="trade" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
                    <option value="">Choose your trade...</option>
                    @foreach(array_keys($trades) as $tradeName)
                        <option value="{{ $tradeName }}" @selected(old('trade') === $tradeName)>{{ $tradeName }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="primary_area" class="block text-sm font-bold text-slate-800 mb-1.5">Your Main Area</label>
                <select id="primary_area" name="primary_area" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
                    <option value="">Choose your area...</option>
                    @foreach($corridors as $corridorName => $areas)
                        <optgroup label="{{ $corridorName }}">
                            @foreach($areas as $areaName)
                                <option value="{{ $areaName }}" @selected(old('primary_area') === $areaName)>{{ $areaName }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="ghana_card_number" class="block text-sm font-bold text-slate-800 mb-1.5">Ghana Card ID</label>
                <input type="text" id="ghana_card_number" name="ghana_card_number" value="{{ old('ghana_card_number') }}"
                       placeholder="e.g. GHA-123456789-0"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-mono uppercase text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:outline-none">
            </div>

            <div>
                <label for="bio" class="block text-sm font-bold text-slate-800 mb-1.5">Short Bio</label>
                <textarea id="bio" name="bio" rows="2" placeholder="Years of experience and jobs you do best..."
                          class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:outline-none">{{ old('bio') }}</textarea>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="password" class="block text-sm font-bold text-slate-800 mb-1.5">Create Password</label>
                <input type="password" id="password" name="password" required autocomplete="new-password"
                       placeholder="At least 8 characters"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:outline-none">
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-bold text-slate-800 mb-1.5">Confirm Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                       placeholder="Repeat password"
                       class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-400 focus:border-[#166534] focus:outline-none">
            </div>
        </div>

        <button type="submit"
                class="w-full py-3 px-4 min-h-[46px] rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold shadow-xs transition cursor-pointer">
            Create Account
        </button>
    </form>

    <div class="mt-6 pt-5 border-t border-slate-200 text-center text-sm text-slate-600">
        Already have an account?
        <a href="{{ route('login') }}" class="font-bold text-[#166534] hover:underline">Sign In</a>
    </div>

    <script>
        (function () {
            const radios = document.querySelectorAll('.role-radio');
            const artisanFields = document.getElementById('artisan-fields');
            function syncArtisanFields() {
                const checked = document.querySelector('.role-radio:checked');
                artisanFields?.classList.toggle('hidden', !(checked && checked.value === 'artisan'));
            }
            radios.forEach(function (radio) { radio.addEventListener('change', syncArtisanFields); });
            syncArtisanFields();
        })();
    </script>
@endsection
