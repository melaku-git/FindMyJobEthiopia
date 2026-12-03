<?php

namespace App\Jobs;

use App\Models\JobSource;
use App\Services\Scrapers\BaseScraper;
use App\Services\Scrapers\EthiojobsScraper;
use App\Services\Scrapers\GenericFeedScraper;
use App\Services\Scrapers\ReliefWebScraper;
use App\Services\Scrapers\UNJobsScraper;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;

class ScrapeJobsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $source = 'all')
    {
    }

    public function handle(
        ReliefWebScraper $reliefWeb,
        EthiojobsScraper $ethiojobs,
        UNJobsScraper $unJobs,
        GenericFeedScraper $genericFeed
    ): void {
        if ($this->source === 'all') {
            Artisan::call('scrape:all');

            return;
        }

        $jobSource = JobSource::active()->where('slug', $this->source)->first();
        if ($jobSource) {
            $scraper = ($jobSource->scraper_class && class_exists($jobSource->scraper_class))
                ? app($jobSource->scraper_class)
                : clone $genericFeed;

            if ($scraper instanceof BaseScraper) {
                $count = $scraper->setJobSource($jobSource)->scrape();
                $jobSource->update([
                    'last_scraped_at' => now(),
                    'last_scraped_count' => $count,
                    'last_error' => null,
                ]);
            }

            return;
        }

        match ($this->source) {
            'reliefweb' => $reliefWeb->scrape(),
            'ethiojobs' => $ethiojobs->scrape(),
            'unjobs' => $unJobs->scrape(),
            default => null,
        };
    }
}
