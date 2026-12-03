<?php

namespace App\Http\Controllers;

use App\Models\ArtisanProfile;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DirectoryController extends Controller
{
    /**
     * Public-first directory of Ghana Card vetted artisans with zero-reload
     * live filtering and automatic nearby-hub corridor fallback.
     */
    public function index(Request $request): View
    {
        $corridors = config('adwuma.corridors', []);
        $trades = config('adwuma.trades', []);

        $selectedLocation = trim((string) $request->query('location', ''));
        $selectedCorridor = trim((string) $request->query('corridor', ''));
        $selectedArea = trim((string) $request->query('area', ''));
        $selectedTrade = trim((string) $request->query('trade', ''));
        $searchQuery = trim((string) $request->query('q', ''));
        $availableOnly = $request->boolean('available_now');

        if ($selectedLocation !== '') {
            if (str_starts_with($selectedLocation, 'corridor:')) {
                $selectedCorridor = substr($selectedLocation, strlen('corridor:'));
            } else {
                $selectedArea = $selectedLocation;
            }
        } elseif ($selectedCorridor !== '') {
            $selectedLocation = 'corridor:'.$selectedCorridor;
        } elseif ($selectedArea !== '') {
            $selectedLocation = $selectedArea;
        }

        $artisans = $this->buildQuery($selectedCorridor, $selectedArea, $selectedTrade, $searchQuery, $availableOnly)->get();

        // Nearby-Hub Corridor Fallback when a specific neighborhood + trade returns 0 matches
        $usedCorridorFallback = false;
        $fallbackCorridorName = null;

        if ($artisans->isEmpty() && $selectedArea !== '' && $selectedTrade !== '') {
            $resolvedCorridor = $this->resolveCorridorForArea($selectedArea, $corridors);
            if ($resolvedCorridor !== null) {
                $fallbackResults = $this->buildQuery($resolvedCorridor, '', $selectedTrade, $searchQuery, $availableOnly)->get();
                if ($fallbackResults->isNotEmpty()) {
                    $artisans = $fallbackResults;
                    $usedCorridorFallback = true;
                    $fallbackCorridorName = $resolvedCorridor;
                }
            }
        }

        $favoriteIds = $request->user()
            ? $request->user()->favoriteArtisans()->pluck('artisan_profiles.id')->all()
            : [];

        $viewData = [
            'artisans' => $artisans,
            'corridors' => $corridors,
            'trades' => $trades,
            'selectedLocation' => $selectedLocation,
            'selectedCorridor' => $selectedCorridor,
            'selectedArea' => $selectedArea,
            'selectedTrade' => $selectedTrade,
            'searchQuery' => $searchQuery,
            'availableOnly' => $availableOnly,
            'usedCorridorFallback' => $usedCorridorFallback,
            'fallbackCorridorName' => $fallbackCorridorName,
            'favoriteIds' => $favoriteIds,
            'totalVerifiedCount' => ArtisanProfile::query()->verified()->count(),
        ];

        if ($request->ajax() || $request->query('partial') === '1') {
            return view('directory._grid', $viewData);
        }

        return view('directory.index', $viewData);
    }

    protected function buildQuery(
        string $corridor,
        string $area,
        string $trade,
        string $searchQuery,
        bool $availableOnly
    ) {
        $query = ArtisanProfile::query()
            ->with('user')
            ->withCount([
                'serviceJobs as reviews_count' => fn ($sub) => $sub->whereNotNull('rating'),
            ])
            ->withAvg([
                'serviceJobs as average_rating' => fn ($sub) => $sub->whereNotNull('rating'),
            ], 'rating')
            ->verified()
            ->orderByDesc('is_available')
            ->orderBy('starting_price_ghs');

        if ($corridor !== '') {
            $query->where('corridor', $corridor);
        }

        if ($area !== '') {
            $query->where('primary_area', $area);
        }

        if ($trade !== '') {
            $query->where('trade', $trade);
        }

        if ($availableOnly) {
            $query->where('is_available', true);
        }

        if ($searchQuery !== '') {
            $needle = '%'.mb_strtolower($searchQuery).'%';
            $query->where(function ($subQuery) use ($needle): void {
                $subQuery->whereRaw('LOWER(trade) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(primary_area) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(corridor) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(bio) LIKE ?', [$needle])
                    ->orWhereHas('user', function ($userQuery) use ($needle): void {
                        $userQuery->whereRaw('LOWER(name) LIKE ?', [$needle]);
                    });
            });
        }

        return $query;
    }

    /**
     * @param  array<string, list<string>>  $corridors
     */
    protected function resolveCorridorForArea(string $area, array $corridors): ?string
    {
        foreach ($corridors as $corridorName => $areas) {
            if (in_array($area, $areas, true)) {
                return $corridorName;
            }
        }

        return null;
    }
}
