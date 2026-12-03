<?php

namespace Database\Seeders;

use App\Models\JobSource;
use App\Services\Scrapers\AfricanUnionScraper;
use App\Services\Scrapers\EtcareersScraper;
use App\Services\Scrapers\EthiojobsScraper;
use App\Services\Scrapers\GeezJobsScraper;
use App\Services\Scrapers\ReliefWebScraper;
use App\Services\Scrapers\UNJobnetScraper;
use App\Services\Scrapers\UNJobsScraper;
use Illuminate\Database\Seeder;

class JobSourceSeeder extends Seeder
{
    public function run(): void
    {
        $sources = [
            [
                'name' => 'ReliefWeb',
                'slug' => 'reliefweb',
                'base_url' => 'https://reliefweb.int',
                'feed_url' => 'https://reliefweb.int/jobs/rss.xml?country=87',
                'type' => 'scraper',
                'scraper_class' => ReliefWebScraper::class,
                'default_sector' => 'NGO',
                'default_location' => 'Ethiopia',
                'is_active' => true,
            ],
            [
                'name' => 'Ethiojobs',
                'slug' => 'ethiojobs',
                'base_url' => 'https://ethiojobs.net',
                'feed_url' => 'https://www.ethiojobs.net/jobs',
                'type' => 'scraper',
                'scraper_class' => EthiojobsScraper::class,
                'default_sector' => 'Private',
                'default_location' => 'Ethiopia',
                'is_active' => true,
            ],
            [
                'name' => 'UN Jobs',
                'slug' => 'unjobs',
                'base_url' => 'https://unjobs.org',
                'feed_url' => 'https://unjobs.org/duty_stations/add',
                'type' => 'scraper',
                'scraper_class' => UNJobsScraper::class,
                'default_sector' => 'UN',
                'default_location' => 'Addis Ababa, Ethiopia',
                'is_active' => true,
            ],
            [
                'name' => 'GeezJobs',
                'slug' => 'geezjobs',
                'base_url' => 'https://geezjobs.com',
                'feed_url' => 'https://geezjobs.com/jobs-in-ethiopia',
                'type' => 'scraper',
                'scraper_class' => GeezJobsScraper::class,
                'default_sector' => 'Private',
                'default_location' => 'Addis Ababa, Ethiopia',
                'is_active' => true,
            ],
            [
                'name' => 'ETcareers',
                'slug' => 'etcareers',
                'base_url' => 'https://etcareers.com',
                'feed_url' => 'https://etcareers.com/jobs.rss',
                'type' => 'scraper',
                'scraper_class' => EtcareersScraper::class,
                'default_sector' => 'Private',
                'default_location' => 'Addis Ababa, Ethiopia',
                'is_active' => true,
            ],
            [
                'name' => 'UNJobnet',
                'slug' => 'unjobnet',
                'base_url' => 'https://www.unjobnet.org',
                'feed_url' => 'https://www.unjobnet.org/jobs?locations%5B%5D=Ethiopia',
                'type' => 'scraper',
                'scraper_class' => UNJobnetScraper::class,
                'default_sector' => 'UN',
                'default_location' => 'Addis Ababa, Ethiopia',
                'is_active' => true,
            ],
            [
                'name' => 'African Union Careers',
                'slug' => 'african-union',
                'base_url' => 'https://jobs.au.int',
                'feed_url' => 'https://jobs.au.int/sitemap.xml',
                'type' => 'scraper',
                'scraper_class' => AfricanUnionScraper::class,
                'default_sector' => 'International',
                'default_location' => 'Addis Ababa, Ethiopia',
                'is_active' => true,
            ],
            [
                'name' => 'EthiopianJobs.net',
                'slug' => 'ethiopianjobs',
                'base_url' => 'https://ethiopianjobs.net',
                'feed_url' => 'https://ethiopianjobs.net/wp-json/wp/v2/posts?categories=1623,2089,1676,902&per_page=30',
                'type' => 'json',
                'scraper_class' => null,
                'default_sector' => 'Private',
                'default_location' => 'Ethiopia',
                'json_config' => [
                    'items_path' => '',
                    'id_field' => 'id',
                    'title_field' => 'title.rendered',
                    'url_field' => 'link',
                    'description_field' => 'content.rendered',
                    'posted_at_field' => 'date',
                    'default_org' => 'Ethiopian Employer',
                    'strip_html_title' => true,
                ],
                'is_active' => true,
            ],
        ];

        foreach ($sources as $source) {
            JobSource::updateOrCreate(['slug' => $source['slug']], $source);
        }
    }
}
