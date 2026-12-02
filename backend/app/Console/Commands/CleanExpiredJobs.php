<?php

namespace App\Console\Commands;

use App\Models\Job;
use Illuminate\Console\Command;

class CleanExpiredJobs extends Command
{
    protected $signature = 'jobs:clean-expired';

    protected $description = 'Deactivate jobs whose application deadline has passed';

    public function handle(): int
    {
        $updated = Job::where('is_active', true)
            ->whereNotNull('deadline')
            ->where('deadline', '<', now()->toDateString())
            ->update(['is_active' => false]);

        $this->info("Marked {$updated} expired jobs as inactive.");

        return self::SUCCESS;
    }
}
