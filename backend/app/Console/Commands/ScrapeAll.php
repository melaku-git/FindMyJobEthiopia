<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Services\Scrapers\EthiojobsScraper;
use App\Services\Scrapers\ReliefWebScraper;
use App\Services\Scrapers\UNJobsScraper;
use Illuminate\Console\Command;

class ScrapeAll extends Command
{
    protected $signature = 'scrape:all';

    protected $description = 'Run all job scrapers and populate the database';

    public function handle(
        ReliefWebScraper $reliefWeb,
        UNJobsScraper $unJobs,
        EthiojobsScraper $ethiojobs
    ): int {
        $this->info('========================================');
        $this->info('  FindMyJob Ethiopia — Running Scrapers');
        $this->info('========================================');

        $total = 0;

        $sources = [
            'Source 1: ReliefWeb' => $reliefWeb,
            'Source 2: UN Jobs' => $unJobs,
            'Source 3: Ethiojobs' => $ethiojobs,
        ];

        foreach ($sources as $label => $scraper) {
            $this->newLine();
            $this->info("📡 {$label}...");
            try {
                $count = $scraper->scrape();
                $this->info("   ✅ Saved {$count} new jobs");
                $total += $count;
            } catch (\Throwable $e) {
                $this->error("   ❌ {$label} failed: " . $e->getMessage());
            }
        }

        $this->newLine();
        $this->info('========================================');
        $this->info("  Total new jobs saved: {$total}");
        $this->info('========================================');

        $dbTotal = Job::where('is_active', true)->count();
        $this->info("  Total active jobs in database: {$dbTotal}");

        return self::SUCCESS;
    }
}
