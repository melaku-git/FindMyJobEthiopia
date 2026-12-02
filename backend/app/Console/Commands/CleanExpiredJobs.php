<?php

namespace App\Console\Commands;

use App\Models\Job;
use Illuminate\Console\Command;

class CleanExpiredJobs extends Command
{
    protected $signature = 'jobs:clean-expired';

    protected $description = 'Mark expired jobs as inactive';

    public function handle(): int
    {
        $updated = Job::where('is_active', true)
            ->whereNotNull('deadline')
            ->where('deadline', '<', now()->subDays(7)->toDateString())
            ->update(['is_active' => false]);

        $this->info("Deactivated {$updated} expired jobs.");

        return self::SUCCESS;
    }
}
