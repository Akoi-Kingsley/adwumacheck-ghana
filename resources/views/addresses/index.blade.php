@extends('layouts.app')

@section('title', 'My Addresses')

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6">
            <h1 class="text-2xl font-extrabold text-slate-900">My Addresses</h1>
            <p class="text-sm text-slate-600 mt-1">
                Save your Home, Hostel, or Shop GhanaPostGPS so you can book in one tap.
            </p>
        </div>

        @if($errors->any())
            <div class="mb-6 rounded-xl bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-xs">
                <h2 class="text-base font-extrabold text-slate-900 mb-4">Add an Address</h2>
                <form method="POST" action="{{ route('addresses.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="label" class="block text-xs font-bold text-slate-700 mb-1.5">Name (Home, Hostel, Shop)</label>
                        <input type="text" id="label" name="label" value="{{ old('label') }}" required placeholder="e.g. Home"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
                    </div>

                    <div>
                        <label for="area" class="block text-xs font-bold text-slate-700 mb-1.5">Your Area</label>
                        <select id="area" name="area" required
                                class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-[#166534] focus:outline-none">
                            <option value="">Choose area...</option>
                            @foreach($corridors as $corridorName => $areas)
                                <optgroup label="{{ $corridorName }}">
                                    @foreach($areas as $areaName)
                                        <option value="{{ $areaName }}" @selected(old('area') === $areaName)>{{ $areaName }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="ghanapost_gps" class="block text-xs font-bold text-slate-700 mb-1.5">Where do you live? (GhanaPostGPS)</label>
                        <input type="text" id="ghanapost_gps" name="ghanapost_gps" data-ghana-gps value="{{ old('ghanapost_gps') }}" required placeholder="e.g. CC-045-1234"
                               class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-mono uppercase text-slate-900 focus:border-[#166534] focus:outline-none">
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 px-4 rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-bold shadow-xs transition cursor-pointer">
                        Save Address
                    </button>
                </form>
            </div>

            <div class="lg:col-span-7 space-y-3.5">
                @if($addresses->isEmpty())
                    <div class="bg-white border border-slate-200 rounded-2xl p-8 text-center">
                        <p class="text-sm font-bold text-slate-900">No saved addresses yet.</p>
                        <p class="text-xs text-slate-600 mt-1">Add your Home, Hostel, or Shop on the left for faster booking.</p>
                    </div>
                @else
                    @foreach($addresses as $address)
                        <div class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 flex items-center justify-between gap-4 shadow-xs">
                            <div class="min-w-0">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-50 text-[#166534] border border-green-200">
                                    {{ $address->label }}
                                </span>
                                <p class="text-sm font-bold text-slate-900 mt-1.5">{{ $address->area }}</p>
                                <p class="text-xs font-mono text-slate-600 mt-0.5">GPS: {{ $address->ghanapost_gps }}</p>
                            </div>
                            <form method="POST" action="{{ route('addresses.destroy', $address) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="px-3 py-1.5 rounded-lg border border-red-200 text-red-700 hover:bg-red-50 text-xs font-bold transition cursor-pointer">
                                    Remove
                                </button>
                            </form>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
@endsection
