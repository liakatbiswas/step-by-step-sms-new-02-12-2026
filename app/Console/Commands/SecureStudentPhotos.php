<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Throwable;

class SecureStudentPhotos extends Command
{
    protected $signature = 'photos:secure-student-records {--force : Move existing student and admission photos without a confirmation prompt}';

    protected $description = 'Move existing student, parent, and admission photos from public storage to private storage';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('Move all existing student and admission photos to private storage?')) {
            return self::SUCCESS;
        }

        /** @var FilesystemAdapter $public */
        $public = Storage::disk('public');
        /** @var FilesystemAdapter $private */
        $private = Storage::disk('local');
        $directories = [
            'admissions/photos',
            'admissions/parents',
            'students/photos',
            'students/parents',
        ];
        $moved = 0;
        $failed = 0;

        foreach ($directories as $directory) {
            foreach ($public->allFiles($directory) as $path) {
                try {
                    if ($private->exists($path)) {
                        if ($private->size($path) === $public->size($path)) {
                            if (! $public->delete($path)) {
                                $this->error("Could not remove public photo: {$path}");
                                $failed++;

                                continue;
                            }

                            $moved++;

                            continue;
                        }

                        $private->delete($path);
                    }

                    $stream = $public->readStream($path);
                    if (! is_resource($stream)) {
                        $this->error("Could not read public photo: {$path}");
                        $failed++;

                        continue;
                    }

                    try {
                        $stored = $private->put($path, $stream);
                    } finally {
                        fclose($stream);
                    }

                    if (! $stored || ! $private->exists($path) || $private->size($path) !== $public->size($path)) {
                        $private->delete($path);
                        $this->error("Could not verify private copy; left public file untouched: {$path}");
                        $failed++;

                        continue;
                    }

                    if (! $public->delete($path)) {
                        $this->error("Private copy was made, but public photo could not be removed: {$path}");
                        $failed++;

                        continue;
                    }

                    $moved++;
                } catch (Throwable $exception) {
                    $this->error("Could not secure photo {$path}: {$exception->getMessage()}");
                    $failed++;
                }
            }
        }

        $this->info("Moved {$moved} photo(s) to private storage.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
