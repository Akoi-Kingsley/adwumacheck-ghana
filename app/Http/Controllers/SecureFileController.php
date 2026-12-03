<?php

namespace App\Http\Controllers;

use App\Models\ServiceJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecureFileController extends Controller
{
    protected function privateDisk(): string
    {
        return (string) config('adwuma.private_files_disk', 'private');
    }

    /**
     * Stream private job proof photos (before/after) strictly to authorized parties.
     */
    public function showProof(Request $request, ServiceJob $serviceJob, string $type): StreamedResponse
    {
        Gate::authorize('viewPrivateFile', $serviceJob);
        abort_unless(in_array($type, ['before', 'after'], true), 404);

        $path = $type === 'before' ? $serviceJob->before_photo_path : $serviceJob->after_photo_path;
        $disk = $this->privateDisk();

        abort_if(empty($path) || ! Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path);
    }

    /**
     * Stream private customer voice notes strictly to authorized parties.
     */
    public function showVoiceNote(Request $request, ServiceJob $serviceJob): StreamedResponse
    {
        Gate::authorize('viewPrivateFile', $serviceJob);

        $path = $serviceJob->voice_note_path;
        $disk = $this->privateDisk();

        abort_if(empty($path) || ! Storage::disk($disk)->exists($path), 404);

        return Storage::disk($disk)->response($path);
    }
}
