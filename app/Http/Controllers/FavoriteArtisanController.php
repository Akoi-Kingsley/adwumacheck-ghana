<?php

namespace App\Http\Controllers;

use App\Models\ArtisanProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class FavoriteArtisanController extends Controller
{
    public function toggle(Request $request, ArtisanProfile $artisanProfile): JsonResponse|RedirectResponse
    {
        abort_unless($artisanProfile->isVerified(), 404);

        $user = $request->user();
        $result = $user->favoriteArtisans()->toggle($artisanProfile->id);
        $isFavorited = count($result['attached']) > 0;

        if ($request->expectsJson()) {
            return response()->json([
                'favorited' => $isFavorited,
                'artisan_profile_id' => $artisanProfile->id,
            ]);
        }

        return back()->with(
            'success',
            $isFavorited
                ? "{$artisanProfile->user->name} added to your Saved Artisans shortlist."
                : "{$artisanProfile->user->name} removed from your Saved Artisans."
        );
    }
}
