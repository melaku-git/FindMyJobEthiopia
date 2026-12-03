<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Services\AlertDispatcherService;
use Illuminate\Console\Command;

class SendDailyDigest extends Command
{
    protected $signature = 'jobs:send-digest';

    protected $description = 'Send daily job alert digests for users configured with daily frequency';

    public function handle(AlertDispatcherService $dispatcher): int
    {
        $recentJobs = Job::with('category')
            ->where('is_active', true)
            ->where('created_at', '>=', now()->subDay())
            ->orderByDesc('id')
            ->get();

        if ($recentJobs->isEmpty()) {
            $this->info('No new jobs in the last 24 hours.');

            return self::SUCCESS;
        }

        $sentCount = $dispatcher->dispatchForJobs($recentJobs, 'daily');
        $this->info("Sent {$sentCount} daily digest notifications.");

        return self::SUCCESS;
    }
}
