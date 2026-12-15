<?php

use Illuminate\Support\Facades\URL;

if (! function_exists('trusted_proxy_addresses')) {
    /**
     * Proxy IPs/CIDRs declared via TRUSTED_PROXIES (comma-separated).
     * Read from config so the value survives `php artisan config:cache`;
     * env() must only be called from configuration files.
     *
     * @return list<string>
     */
    function trusted_proxy_addresses(): array
    {
        $addresses = config('trustedproxy.proxies', []);

        return array_values(array_filter(is_array($addresses) ? $addresses : []));
    }
}

if (! function_exists('today_in_dhaka')) {
    /**
     * Business date in the school's local timezone (Asia/Dhaka).
     *
     * The application timezone stays UTC for timestamps, but date-only
     * business fields (enrollment dates, attendance dates, etc.) must follow
     * the school's local calendar even near midnight.
     */
    function today_in_dhaka(): string
    {
        return now('Asia/Dhaka')->toDateString();
    }
}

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
