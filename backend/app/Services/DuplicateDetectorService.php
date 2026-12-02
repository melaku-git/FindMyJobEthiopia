<?php

namespace App\Services;

use App\Models\Job;

class DuplicateDetectorService
{
    public static function exists(string $source, string $externalId): bool
    {
        return Job::where('source', $source)
            ->where('external_id', $externalId)
            ->exists();
    }
}
