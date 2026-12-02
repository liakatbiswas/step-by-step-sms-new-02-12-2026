<?php

use Illuminate\Support\Facades\URL;

if (! function_exists('private_photo_url')) {
    /**
     * Short-lived signed URL for a photo stored on the private (local) disk.
     */
    function private_photo_url(?string $path, int $minutes = 60): ?string
    {
        if (! $path) {
            return null;
        }

        return URL::temporarySignedRoute('storage.local', now()->addMinutes($minutes), [
            'path' => $path,
        ], absolute: false);
    }
}
