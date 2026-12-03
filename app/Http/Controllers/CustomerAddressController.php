<?php

namespace App\Http\Controllers;

use App\Models\CustomerAddress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerAddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('addresses.index', [
            'addresses' => $request->user()->addresses()->latest()->get(),
            'corridors' => config('adwuma.corridors', []),
            'areaCoordinates' => config('adwuma.area_coordinates', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $allAreas = collect(config('adwuma.corridors', []))->flatten()->all();

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'area' => ['required', 'string', Rule::in($allAreas)],
            'ghanapost_gps' => ['required', 'string', 'max:32', 'regex:/^[A-Z]{2}-\d{3,4}-\d{4}$/i'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'ghanapost_gps.regex' => 'Enter a valid GhanaPostGPS address (e.g. CC-045-1234 or GA-183-8164).',
        ]);

        $areaCoords = config('adwuma.area_coordinates', [])[$validated['area']] ?? null;

        CustomerAddress::query()->updateOrCreate(
            [
                'user_id' => $request->user()->id,
                'label' => trim($validated['label']),
            ],
            [
                'area' => $validated['area'],
                'ghanapost_gps' => strtoupper(trim($validated['ghanapost_gps'])),
                'latitude' => isset($validated['latitude']) && $validated['latitude'] !== ''
                    ? (float) $validated['latitude']
                    : ($areaCoords['lat'] ?? null),
                'longitude' => isset($validated['longitude']) && $validated['longitude'] !== ''
                    ? (float) $validated['longitude']
                    : ($areaCoords['lng'] ?? null),
            ]
        );

        return redirect()
            ->route('addresses.index')
            ->with('success', "Saved address \"{$validated['label']}\" is ready for one-tap booking.");
    }

    public function destroy(Request $request, CustomerAddress $address): RedirectResponse
    {
        Gate::authorize('delete', $address);

        $label = $address->label;
        $address->delete();

        return redirect()
            ->route('addresses.index')
            ->with('success', "Removed saved address \"{$label}\".");
    }
}
