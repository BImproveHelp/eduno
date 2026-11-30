<?php

namespace App\Support;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class DocumentNumber
{
    /**
     * Allocate the next per-owner, per-year number (e.g. APP-2026-0001). Numbers are never reused.
     */
    public static function next(int $userId, string $type, string $prefix): string
    {
        $year = (int) now()->format('Y');

        return DB::transaction(function () use ($userId, $type, $prefix, $year) {
            DocumentSequence::query()->insertOrIgnore([
                'user_id' => $userId, 'type' => $type, 'year' => $year, 'next_number' => 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $sequence = DocumentSequence::query()->where(['user_id' => $userId, 'type' => $type, 'year' => $year])
                ->lockForUpdate()->firstOrFail();
            $number = (int) $sequence->getAttribute('next_number');
            $sequence->increment('next_number');

            return sprintf('%s-%d-%04d', $prefix, $year, $number);
        });
    }
}
