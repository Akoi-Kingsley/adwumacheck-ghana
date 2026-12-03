<div id="artisan-directory-grid">
    {{-- Nearby-Corridor Fallback Banner --}}
    @if($usedCorridorFallback && $fallbackCorridorName)
        <div class="mb-6 rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-950">
            <strong>Showing Nearby Artisans:</strong> No {{ $selectedTrade }} artisan is right in {{ $selectedArea }} today, so here are ID-checked specialists serving nearby <strong>{{ $fallbackCorridorName }}</strong>.
        </div>
    @endif

    <div class="flex items-center justify-between gap-3 mb-6">
        <h2 class="text-base sm:text-lg font-bold text-slate-900">
            {{ $artisans->count() }} {{ $artisans->count() === 1 ? 'Artisan' : 'Artisans' }} Ready
        </h2>
        <span class="text-xs font-medium text-slate-500">
            All Ghana Card checked
        </span>
    </div>

    @if($artisans->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-10 text-center max-w-lg mx-auto">
            <p class="text-base font-bold text-slate-900">No artisans matched your search.</p>
            <p class="text-sm text-slate-600 mt-1.5">Try clearing your filters or selecting a nearby area.</p>
            <a href="{{ route('home') }}"
               class="inline-flex items-center justify-center mt-5 px-5 py-2.5 min-h-[44px] rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-semibold transition">
                Show All Artisans
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($artisans as $artisan)
                @php
                    $isFavorited = in_array($artisan->id, $favoriteIds ?? [], true);
                    $nameParts = preg_split('/\s+/', trim($artisan->user->name)) ?: [];
                    $initials = strtoupper(substr($nameParts[0] ?? 'A', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
                    $capeCoastAreas = [
                        'Ayensu', 'Amamoma', 'Kwapro', 'Apeosika', 'Science / Old Site',
                        'School Bus Road', 'Pedu', 'Abura', 'Ola', 'Kakumdo', 'Ekon',
                        'Kotokuraba', 'Bakaano', 'Elmina / Third Ridge',
                    ];
                    $shortRegion = match ($artisan->corridor) {
                        'Cape Coast & Central Region' => in_array($artisan->primary_area, $capeCoastAreas, true) ? 'Cape Coast' : 'Central Region',
                        'Greater Accra & Tema' => 'Accra',
                        'Kumasi & Ashanti Region' => 'Kumasi',
                        'Sekondi-Takoradi & Western' => 'Takoradi',
                        'Eastern, Volta & Northern Hubs' => match ($artisan->primary_area) {
                            'Ho', 'Hohoe', 'Sogakope' => 'Volta',
                            'Tamale' => 'Northern',
                            'Sunyani' => 'Bono',
                            default => 'Eastern',
                        },
                        default => $artisan->corridor,
                    };
                @endphp
                <article class="bg-white rounded-2xl border border-slate-200/80 shadow-sm hover:shadow-md transition p-5 flex flex-col justify-between min-w-0">
                    <div>
                        {{-- Top Row: Avatar, Name + ID Checked Pill, Favorite Heart --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="relative shrink-0">
                                    <div class="w-11 h-11 rounded-full bg-emerald-50 border border-emerald-200/80 text-[#166534] font-bold text-sm flex items-center justify-center">
                                        {{ $initials }}
                                    </div>
                                    @if($artisan->is_available)
                                        <span class="absolute -bottom-0.5 -right-0.5 w-3 h-3 rounded-full bg-emerald-500 ring-2 ring-white" title="Available Today"></span>
                                    @endif
                                </div>

                                <div class="min-w-0">
                                    <h3 class="text-base font-bold text-slate-900 truncate">
                                        {{ $artisan->user->name }}
                                    </h3>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-[#166534] border border-emerald-200/70">
                                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            ID Checked
                                        </span>
                                        @if(((int) ($artisan->reviews_count ?? 0)) > 0)
                                            <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/70">
                                                {{ number_format((float) $artisan->average_rating, 1) }} ★ ({{ (int) $artisan->reviews_count }})
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600">
                                                New
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            @auth
                                <form method="POST" action="{{ route('favorites.toggle', $artisan) }}" class="shrink-0">
                                    @csrf
                                    <button type="submit"
                                            aria-label="{{ $isFavorited ? 'Remove saved artisan' : 'Save artisan' }}"
                                            class="p-2 rounded-xl border transition cursor-pointer {{ $isFavorited ? 'bg-amber-50 border-amber-200 text-amber-600' : 'bg-white border-slate-200/80 text-slate-400 hover:text-amber-600 hover:border-amber-200' }}">
                                        <svg class="w-4 h-4" fill="{{ $isFavorited ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                        </svg>
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('login') }}"
                                   aria-label="Sign in to save artisan"
                                   class="shrink-0 p-2 rounded-xl border border-slate-200/80 text-slate-400 hover:text-amber-600 hover:border-amber-200 transition">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                    </svg>
                                </a>
                            @endauth
                        </div>

                        {{-- Middle Row: Trade + Neighborhood & Short 1-2 Line Bio --}}
                        <p class="mt-4 text-xs sm:text-sm font-semibold text-[#166534] leading-snug">
                            {{ $artisan->trade }}
                            <span class="font-normal text-slate-400 mx-1">&bull;</span>
                            <span class="font-medium text-slate-600">{{ $artisan->primary_area }}, {{ $shortRegion }}</span>
                        </p>

                        @if($artisan->bio)
                            <p class="mt-2 text-sm text-slate-600 leading-relaxed line-clamp-2">
                                {{ $artisan->bio }}
                            </p>
                        @endif
                    </div>

                    {{-- Bottom Row: Starting Price + Book Now Button --}}
                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="text-sm font-bold text-slate-900">
                                From GHS {{ number_format((float) $artisan->starting_price_ghs, 0) }}
                            </span>
                        </div>
                        <a href="{{ route('book.create', $artisan) }}"
                           class="inline-flex items-center justify-center px-4 py-2 min-h-[44px] rounded-xl bg-[#166534] hover:bg-[#14532d] text-white text-sm font-semibold transition shrink-0">
                            {{ \App\Support\UiText::get('book_escrow') }}
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
