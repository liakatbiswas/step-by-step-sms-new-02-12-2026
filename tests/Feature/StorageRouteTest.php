<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class StorageRouteTest extends TestCase
{
    public function test_private_storage_files_cannot_be_read_without_a_signature(): void
    {
        $this->get('/storage/private-note.txt')->assertStatus(403);
    }

    public function test_private_storage_files_cannot_be_written_without_a_signature(): void
    {
        $this->call('PUT', '/storage/private-note.txt', [], [], [], [], 'payload')
            ->assertStatus(403);

        Storage::disk('local')->assertMissing('private-note.txt');
    }

    public function test_a_valid_signed_url_can_serve_a_private_file(): void
    {
        $path = 'signed-note-'.Str::random(8).'.txt';
        Storage::disk('local')->put($path, 'confidential content');

        $response = null;

        try {
            $url = URL::temporarySignedRoute(
                'storage.local',
                now()->addMinutes(5),
                ['path' => $path],
                absolute: false
            );

            $response = $this->get($url)
                ->assertOk()
                ->assertHeader('Content-Security-Policy');

            $this->assertStringContainsString(
                'no-store',
                $response->headers->get('Cache-Control')
            );
        } finally {
            // BinaryFileResponse keeps a handle to the file; release it
            // before deleting so cleanup also works on Windows.
            $response = null;
            Storage::disk('local')->delete($path);
        }
    }
}
