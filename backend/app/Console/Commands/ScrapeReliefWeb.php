<?php

namespace App\Console\Commands;

use App\Services\Scrapers\ReliefWebScraper;
use Illuminate\Console\Command;

class ScrapeReliefWeb extends Command
{
    protected $signature = 'scrape:reliefweb';

    protected $description = 'Scrape job vacancies from ReliefWeb API';

    public function handle(ReliefWebScraper $scraper): int
    {
        $this->info('Starting ReliefWeb scrape...');
        $count = $scraper->scrape();
        $this->info("Done. Saved {$count} new jobs.");

        return self::SUCCESS;
    }
}
