<?php

namespace App\Services\Scrapers;

use App\Models\Job;
use App\Services\DuplicateDetectorService;
use App\Services\JobClassifierService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class EthiojobsScraper extends BaseScraper
{
    protected string $source = 'ethiojobs';

    public function scrape(): int
    {
        $url = (string) config('services.scrapers.ethiojobs.url', 'https://www.ethiojobs.net/search-results-jobs/');
        $savedCount = 0;

        try {
            $response = Http::timeout(20)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; FindMyJobEthiopia/1.0)',
                    'Accept' => 'text/html,application/xhtml+xml',
                ])
                ->get($url);
        } catch (\Throwable $e) {
            Log::warning('Ethiojobs scrape request failed: ' . $e->getMessage());
            return 0;
        }

        if (! $response->successful()) {
            Log::warning('Ethiojobs returned status ' . $response->status());
            return 0;
        }

        $crawler = new Crawler($response->body());
        $nodes = $crawler->filter('.listing-section, .job-listing, article.job, .search-result');

        $nodes->each(function (Crawler $node) use (&$savedCount) {
            $linkNode = $node->filter('a[href]')->first();
            if ($linkNode->count() === 0) {
                return;
            }

            $title = trim($linkNode->text(''));
            $sourceUrl = trim((string) $linkNode->attr('href'));
            if ($title === '' || $sourceUrl === '') {
                return;
            }

            if (! str_starts_with($sourceUrl, 'http')) {
                $sourceUrl = 'https://www.ethiojobs.net/' . ltrim($sourceUrl, '/');
            }

            $externalId = md5($sourceUrl);
            if (DuplicateDetectorService::exists($this->source, $externalId)) {
                return;
            }

            $orgNode = $node->filter('.company-name, .organization, .employer')->first();
            $orgName = $orgNode->count() ? trim($orgNode->text('')) : 'Ethiojobs Employer';

            $locNode = $node->filter('.location, .job-location')->first();
            $location = $locNode->count() ? trim($locNode->text('')) : 'Addis Ababa, Ethiopia';

            $descNode = $node->filter('.description, .job-description, p')->first();
            $description = $descNode->count() ? trim($descNode->text('')) : '';

            $organization = $this->resolveOrganization($orgName, 'Private');
            $categoryId = JobClassifierService::classify($title, $description);

            $job = Job::create([
                'external_id' => $externalId,
                'source' => $this->source,
                'source_url' => $sourceUrl,
                'title' => $title,
                'organization_id' => $organization?->id,
                'organization_name' => $orgName,
                'category_id' => $categoryId,
                'description' => $description ?: null,
                'location' => $location,
                'sector' => 'Private',
                'qualification_required' => $this->extractQualification($title . ' ' . $description),
                'experience_required' => $this->extractExperience($title . ' ' . $description),
                'posted_at' => now()->toDateString(),
                'is_active' => true,
            ]);

            $this->notifySubscribers($job);
            $savedCount++;
        });

        return $savedCount;
    }
}
