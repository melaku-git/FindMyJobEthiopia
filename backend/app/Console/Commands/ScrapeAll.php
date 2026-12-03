<?php

namespace App\Console\Commands;

use App\Models\Job;
use App\Models\JobSource;
use App\Services\Scrapers\BaseScraper;
use App\Services\Scrapers\EthiojobsScraper;
use App\Services\Scrapers\GenericFeedScraper;
use App\Services\Scrapers\ReliefWebScraper;
use App\Services\Scrapers\UNJobsScraper;
use Illuminate\Console\Command;

class ScrapeAll extends Command
{
    protected $signature = 'scrape:all {--source= : Optional source slug to scrape}';

    protected $description = 'Run all active job scrapers and populate the database';

    public function handle(
        ReliefWebScraper $reliefWeb,
        UNJobsScraper $unJobs,
        EthiojobsScraper $ethiojobs,
        GenericFeedScraper $genericFeed
    ): int {
        $this->info('========================================');
        $this->info('  FindMyJob Ethiopia — Running Scrapers');
        $this->info('========================================');

        $total = 0;
        $sourceSlug = $this->option('source');

        if (JobSource::count() === 0 && ! $sourceSlug) {
            $total = $this->runLegacyCoreScrapers($reliefWeb, $unJobs, $ethiojobs);
        } else {
            $query = JobSource::active()->orderBy('id');
            if ($sourceSlug) {
                $query->where('slug', $sourceSlug);
            }

            $jobSources = $query->get();

            if ($jobSources->isEmpty()) {
                $this->warn($sourceSlug
                    ? "No active job source found with slug '{$sourceSlug}'."
                    : 'No active job sources configured.');

                return self::SUCCESS;
            }

            foreach ($jobSources as $index => $jobSource) {
                $num = $index + 1;
                $this->newLine();
                $this->info("📡 Source {$num}: {$jobSource->name} ({$jobSource->slug})...");

                try {
                    $scraper = $this->resolveScraper($jobSource, $genericFeed);
                    $count = $scraper->scrape();

                    $jobSource->update([
                        'last_scraped_at' => now(),
                        'last_scraped_count' => $count,
                        'last_error' => null,
                    ]);

                    $this->info("   ✅ Saved {$count} new jobs");
                    $total += $count;
                } catch (\Throwable $e) {
                    $jobSource->update([
                        'last_scraped_at' => now(),
                        'last_error' => $e->getMessage(),
                    ]);
                    $this->error("   ❌ {$jobSource->name} failed: " . $e->getMessage());
                }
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

    private function resolveScraper(JobSource $jobSource, GenericFeedScraper $genericFeed): BaseScraper
    {
        if ($jobSource->scraper_class && class_exists($jobSource->scraper_class)) {
            $scraper = app($jobSource->scraper_class);
            if ($scraper instanceof BaseScraper) {
                return $scraper->setJobSource($jobSource);
            }
        }

        return (clone $genericFeed)->setJobSource($jobSource);
    }

    private function runLegacyCoreScrapers(
        ReliefWebScraper $reliefWeb,
        UNJobsScraper $unJobs,
        EthiojobsScraper $ethiojobs
    ): int {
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

        return $total;
    }
}
