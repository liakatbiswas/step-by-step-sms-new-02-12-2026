<?php

namespace App\Services;

use App\Models\ApplicationSequence;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class ApplicationNumberGenerator
{
    /**
     * Generate a concurrency-safe application number: NGHS-APP-YYYY-NNNNN.
     */
    public function generateForYear(int $year): string
    {
        return DB::transaction(function () use ($year): string {
            $sequence = ApplicationSequence::query()
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                try {
                    ApplicationSequence::create([
                        'year' => $year,
                        'last_serial' => 0,
                    ]);
                } catch (QueryException) {
                    // Another concurrent request created the row first.
                }

                $sequence = ApplicationSequence::query()
                    ->where('year', $year)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $nextSerial = $sequence->last_serial + 1;
            $sequence->update(['last_serial' => $nextSerial]);

            return sprintf('NGHS-APP-%04d-%05d', $year, $nextSerial);
        });
    }
}
