<?php

namespace App\Console\Commands;

use App\Services\Scrapers\EthiojobsScraper;
use Illuminate\Console\Command;

class ScrapeEthiojobs extends Command
{
    protected $signature = 'scrape:ethiojobs';

    protected $description = 'Scrape job vacancies from Ethiojobs';

    public function handle(EthiojobsScraper $scraper): int
    {
        $this->info('Starting Ethiojobs scrape...');
        $count = $scraper->scrape();
        $this->info("Done. Saved {$count} new jobs.");

        return self::SUCCESS;
    }
}
