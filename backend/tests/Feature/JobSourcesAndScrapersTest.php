<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\JobSource;
use App\Services\Scrapers\AfricanUnionScraper;
use App\Services\Scrapers\EtcareersScraper;
use App\Services\Scrapers\GeezJobsScraper;
use App\Services\Scrapers\GenericFeedScraper;
use App\Services\Scrapers\UNJobnetScraper;
use Database\Seeders\CategorySeeder;
use Database\Seeders\JobSourceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class JobSourcesAndScrapersTest extends TestCase
{
    use RefreshDatabase;

    public function test_sources_endpoint_returns_active_sources_with_job_counts(): void
    {
        $this->seed([CategorySeeder::class, JobSourceSeeder::class]);

        Job::create([
            'external_id' => 'gj-1',
            'source' => 'geezjobs',
            'source_url' => 'https://geezjobs.com/job-detail/accountant',
            'title' => 'Senior Accountant',
            'organization_name' => 'Addis Corp',
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        JobSource::create([
            'name' => 'Disabled Source',
            'slug' => 'disabled-source',
            'base_url' => 'https://disabled.example.com',
            'feed_url' => 'https://disabled.example.com/feed.xml',
            'type' => 'rss',
            'default_sector' => 'Private',
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/sources');

        $response->assertOk()
            ->assertJsonFragment(['slug' => 'geezjobs', 'jobs_count' => 1])
            ->assertJsonFragment(['slug' => 'etcareers'])
            ->assertJsonFragment(['slug' => 'unjobnet'])
            ->assertJsonFragment(['slug' => 'african-union'])
            ->assertJsonFragment(['slug' => 'ethiopianjobs'])
            ->assertJsonMissing(['slug' => 'disabled-source']);
    }

    public function test_jobs_endpoint_filters_by_source(): void
    {
        $this->seed([CategorySeeder::class, JobSourceSeeder::class]);

        Job::create([
            'external_id' => 'gj-10',
            'source' => 'geezjobs',
            'source_url' => 'https://geezjobs.com/job-detail/dev',
            'title' => 'Backend Developer',
            'organization_name' => 'Geez Tech',
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        Job::create([
            'external_id' => 'au-10',
            'source' => 'african-union',
            'source_url' => 'https://jobs.au.int/job/Addis-Ababa-Analyst/1234/',
            'title' => 'Policy Analyst',
            'organization_name' => 'African Union',
            'sector' => 'International',
            'posted_at' => now()->toDateString(),
            'is_active' => true,
        ]);

        $this->getJson('/api/jobs?source=african-union')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.source', 'african-union')
            ->assertJsonPath('data.0.job_source.name', 'African Union Careers');
    }

    public function test_geezjobs_scraper_parses_cards_and_detail_json_ld(): void
    {
        $this->seed(CategorySeeder::class);
        Mail::fake();

        $listHtml = <<<'HTML'
<html><body>
  <a href="/job-detail/software-engineer-habesha-tech"
     class="job-card"
     data-title="Software Engineer"
     data-company="Habesha Tech PLC"
     data-city="Addis Ababa"
     data-type="Full-time"
     data-closing="5 days left">
  </a>
</body></html>
HTML;

        $detailHtml = '<html><head><script type="application/ld+json">' . json_encode([
            '@context' => 'https://schema.org/',
            '@type' => 'JobPosting',
            'title' => 'Software Engineer',
            'description' => '<p>Bachelor degree in Computer Science and 2 years experience.</p>',
            'validThrough' => '2027-01-20',
            'datePosted' => '2026-12-01',
        ]) . '</script></head><body></body></html>';

        Http::fake([
            'geezjobs.com/jobs-in-ethiopia*' => Http::sequence()
                ->push($listHtml, 200)
                ->push('<html><body></body></html>', 200),
            'geezjobs.com/job-detail/*' => Http::response($detailHtml, 200),
        ]);

        $count = app(GeezJobsScraper::class)->scrape();

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('jobs', [
            'source' => 'geezjobs',
            'title' => 'Software Engineer',
            'organization_name' => 'Habesha Tech PLC',
            'location' => 'Addis Ababa, Ethiopia',
            'deadline' => '2027-01-20',
        ]);
    }

    public function test_etcareers_scraper_parses_rss_feed(): void
    {
        $this->seed(CategorySeeder::class);
        Mail::fake();

        $rss = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <title>ETcareers</title>
    <item>
      <title>Senior Accountant - Nile Trading PLC - Bahir Dar, Ethiopia</title>
      <link>https://etcareers.com/jobs/senior-accountant-nile-trading</link>
      <pubDate>Wed, 02 Dec 2026 08:00:00 +0000</pubDate>
      <description><![CDATA[<p>Employment Type: Full-time</p><p>Deadline: January 15, 2027</p><p>Bachelor's degree in Accounting with 3 years experience.</p>]]></description>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'etcareers.com/jobs.rss*' => Http::response($rss, 200),
        ]);

        $count = app(EtcareersScraper::class)->scrape();

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('jobs', [
            'source' => 'etcareers',
            'title' => 'Senior Accountant',
            'organization_name' => 'Nile Trading PLC',
            'location' => 'Bahir Dar, Ethiopia',
            'deadline' => '2027-01-15',
        ]);
    }

    public function test_unjobnet_scraper_parses_listings_and_detail(): void
    {
        $this->seed(CategorySeeder::class);
        Mail::fake();

        $listHtml = <<<'HTML'
<div class="job">
  <a href="/jobs/detail/undp-programme-analyst-91150001">Programme Analyst</a>
  <a href="/organizations/UNDP">UNDP Ethiopia</a>
  <a href="/countries/Ethiopia/Addis%20Ababa">Addis Ababa</a>
  <div class="text-muted small">Posted 3 hours ago</div>
</div>
HTML;

        $detailHtml = '<html><body><script type="application/ld+json">' . json_encode([
            '@type' => 'JobPosting',
            'description' => '<p>Master degree in Economics. Closing date will be on 25 January 2027.</p>',
            'validThrough' => '2027-01-25',
        ]) . '</script></body></html>';

        Http::fake([
            'www.unjobnet.org/jobs?*' => Http::sequence()
                ->push($listHtml, 200)
                ->push('<html><body></body></html>', 200),
            'www.unjobnet.org/jobs/detail/*' => Http::response($detailHtml, 200),
        ]);

        $count = app(UNJobnetScraper::class)->scrape();

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('jobs', [
            'source' => 'unjobnet',
            'external_id' => '91150001',
            'title' => 'Programme Analyst',
            'organization_name' => 'UNDP Ethiopia',
            'sector' => 'UN',
            'deadline' => '2027-01-25',
        ]);
    }

    public function test_african_union_scraper_parses_sitemap_and_detail_page(): void
    {
        $this->seed(CategorySeeder::class);
        Mail::fake();

        $sitemap = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url>
    <loc>https://jobs.au.int/job/Addis-Ababa-Legal-Counsel/1377999001/</loc>
    <lastmod>2026-12-01</lastmod>
  </url>
</urlset>
XML;

        $detailHtml = <<<'HTML'
<html><body>
  <h1>Job Title: Legal Counsel</h1>
  <div class="jobdescription">
    <p>Master's degree in Law required. Application Deadline: 2027-02-01.</p>
  </div>
</body></html>
HTML;

        Http::fake([
            'jobs.au.int/sitemap.xml' => Http::response($sitemap, 200),
            'jobs.au.int/job/*' => Http::response($detailHtml, 200),
        ]);

        $count = app(AfricanUnionScraper::class)->scrape();

        $this->assertSame(1, $count);
        $this->assertDatabaseHas('jobs', [
            'source' => 'african-union',
            'external_id' => '1377999001',
            'title' => 'Legal Counsel',
            'organization_name' => 'African Union',
            'sector' => 'International',
            'location' => 'Addis Ababa, Ethiopia',
            'deadline' => '2027-02-01',
        ]);
    }

    public function test_generic_feed_scraper_supports_rss_atom_and_json_sources(): void
    {
        $this->seed(CategorySeeder::class);
        Mail::fake();

        $rssSource = JobSource::create([
            'name' => 'Custom RSS Board',
            'slug' => 'custom-rss',
            'base_url' => 'https://rss.example.et',
            'feed_url' => 'https://rss.example.et/jobs.xml',
            'type' => 'rss',
            'default_sector' => 'NGO',
            'default_location' => 'Hawassa, Ethiopia',
            'is_active' => true,
        ]);

        $atomSource = JobSource::create([
            'name' => 'Custom Atom Board',
            'slug' => 'custom-atom',
            'base_url' => 'https://atom.example.et',
            'feed_url' => 'https://atom.example.et/jobs.atom',
            'type' => 'atom',
            'default_sector' => 'Private',
            'default_location' => 'Addis Ababa, Ethiopia',
            'is_active' => true,
        ]);

        $jsonSource = JobSource::create([
            'name' => 'EthiopianJobs.net',
            'slug' => 'ethiopianjobs',
            'base_url' => 'https://ethiopianjobs.net',
            'feed_url' => 'https://ethiopianjobs.net/wp-json/wp/v2/posts',
            'type' => 'json',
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
        ]);

        Http::fake([
            'rss.example.et/*' => Http::response(<<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<rss version="2.0"><channel><item>
  <title>Public Health Nurse</title>
  <link>https://rss.example.et/jobs/1</link>
  <author>Health Aid Ethiopia</author>
  <pubDate>Wed, 02 Dec 2026 09:00:00 +0000</pubDate>
  <description>Deadline: 2027-01-10. Nursing diploma required.</description>
</item></channel></rss>
XML, 200),
            'atom.example.et/*' => Http::response(<<<'XML'
<?xml version="1.0" encoding="utf-8"?>
<feed xmlns="http://www.w3.org/2005/Atom">
  <title>Atom Jobs</title>
  <entry>
    <id>urn:job:atom-1</id>
    <title>Electrical Engineer</title>
    <link rel="alternate" href="https://atom.example.et/jobs/electrical-1"/>
    <updated>2026-12-02T10:00:00Z</updated>
    <author><name>Ethio Power Ltd</name></author>
    <summary>BSc in Electrical Engineering in Mekelle.</summary>
  </entry>
</feed>
XML, 200),
            'ethiopianjobs.net/*' => Http::response([
                [
                    'id' => 9001,
                    'date' => '2026-12-02T12:00:00',
                    'link' => 'https://ethiopianjobs.net/awash-bank-vacancy-2026/',
                    'title' => ['rendered' => 'Awash Bank Vacancy Announcement &#8211; 2026'],
                    'content' => ['rendered' => '<p>Looking for IT Officer in Addis Ababa. Closing Date: 2027-01-30</p>'],
                ],
            ], 200),
        ]);

        $scraper = app(GenericFeedScraper::class);
        $this->assertSame(1, $scraper->scrapeSource($rssSource));
        $this->assertSame(1, $scraper->scrapeSource($atomSource));
        $this->assertSame(1, $scraper->scrapeSource($jsonSource));

        $this->assertDatabaseHas('jobs', [
            'source' => 'custom-rss',
            'title' => 'Public Health Nurse',
            'organization_name' => 'Health Aid Ethiopia',
            'location' => 'Hawassa, Ethiopia',
            'deadline' => '2027-01-10',
        ]);

        $this->assertDatabaseHas('jobs', [
            'source' => 'custom-atom',
            'title' => 'Electrical Engineer',
            'organization_name' => 'Ethio Power Ltd',
            'location' => 'Mekelle, Ethiopia',
        ]);

        $this->assertDatabaseHas('jobs', [
            'source' => 'ethiopianjobs',
            'external_id' => '9001',
            'organization_name' => 'Awash Bank',
            'location' => 'Addis Ababa, Ethiopia',
            'deadline' => '2027-01-30',
        ]);
    }

    public function test_scrape_all_runs_seeded_job_sources_and_updates_metadata(): void
    {
        $this->seed([CategorySeeder::class, JobSourceSeeder::class]);
        Mail::fake();

        Http::fake([
            'ethiopianjobs.net/*' => Http::response([
                [
                    'id' => 777,
                    'date' => '2026-12-02T10:00:00',
                    'link' => 'https://ethiopianjobs.net/cbe-vacancy-2026/',
                    'title' => ['rendered' => 'Commercial Bank of Ethiopia Vacancy 2026'],
                    'content' => ['rendered' => '<p>Software Developer role.</p>'],
                ],
            ], 200),
        ]);

        $this->artisan('scrape:all --source=ethiopianjobs')
            ->expectsOutputToContain('Saved 1 new jobs')
            ->assertExitCode(0);

        $source = JobSource::where('slug', 'ethiopianjobs')->firstOrFail();
        $this->assertSame(1, $source->last_scraped_count);
        $this->assertNotNull($source->last_scraped_at);
        $this->assertNull($source->last_error);
    }
}
