<?php

namespace App\Console\Commands;

use App\Services\Scrapers\UNJobsScraper;
use Illuminate\Console\Command;

class ScrapeUNJobs extends Command
{
    protected $signature = 'scrape:unjobs';

    protected $description = 'Scrape job vacancies from UNJobs (Addis Ababa)';

    public function handle(UNJobsScraper $scraper): int
    {
        $this->info('Starting UNJobs scrape...');
        $count = $scraper->scrape();
        $this->info("Done. Saved {$count} new jobs.");

        return self::SUCCESS;
    }
}
