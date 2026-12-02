<?php

namespace App\Jobs;

use App\Services\Scrapers\EthiojobsScraper;
use App\Services\Scrapers\ReliefWebScraper;
use App\Services\Scrapers\UNJobsScraper;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ScrapeJobsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $source = 'all')
    {
    }

    public function handle(
        ReliefWebScraper $reliefWeb,
        EthiojobsScraper $ethiojobs,
        UNJobsScraper $unJobs
    ): void {
        match ($this->source) {
            'reliefweb' => $reliefWeb->scrape(),
            'ethiojobs' => $ethiojobs->scrape(),
            'unjobs' => $unJobs->scrape(),
            default => (function () use ($reliefWeb, $ethiojobs, $unJobs) {
                $reliefWeb->scrape();
                $ethiojobs->scrape();
                $unJobs->scrape();
            })(),
        };
    }
}
