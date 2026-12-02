<?php

namespace App\Services\Scrapers;

use App\Models\Job;
use App\Services\DuplicateDetectorService;
use App\Services\JobClassifierService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class UNJobsScraper extends BaseScraper
{
    protected string $source = 'unjobs';

    public function scrape(): int
    {
        $url = (string) config('services.scrapers.unjobs.url', 'https://unjobs.org/duty_stations/add');
        $savedCount = 0;

        try {
            $response = Http::timeout(20)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; FindMyJobEthiopia/1.0)',
                    'Accept' => 'text/html,application/xhtml+xml',
                ])
                ->get($url);
        } catch (\Throwable $e) {
            Log::warning('UNJobs scrape request failed: ' . $e->getMessage());
            return 0;
        }

        if (! $response->successful()) {
            Log::warning('UNJobs returned status ' . $response->status());
            return 0;
        }

        $crawler = new Crawler($response->body());
        $nodes = $crawler->filter('.job, div.j');

        $nodes->each(function (Crawler $node) use (&$savedCount) {
            $linkNode = $node->filter('a.jtitle, a[href*="/vacancies/"]')->first();
            if ($linkNode->count() === 0) {
                return;
            }

            $title = trim($linkNode->text(''));
            $sourceUrl = trim((string) $linkNode->attr('href'));
            if ($title === '' || $sourceUrl === '') {
                return;
            }

            if (! str_starts_with($sourceUrl, 'http')) {
                $sourceUrl = 'https://unjobs.org/' . ltrim($sourceUrl, '/');
            }

            $externalId = md5($sourceUrl);
            if (DuplicateDetectorService::exists($this->source, $externalId)) {
                return;
            }

            $rawText = trim($node->text(''));
            $orgName = 'United Nations';
            if (preg_match('/,\s*([A-Z][A-Za-z0-9\s&-]{2,40})/', $rawText, $matches)) {
                $orgName = trim($matches[1]);
            }

            $organization = $this->resolveOrganization($orgName, 'UN');
            $categoryId = JobClassifierService::classify($title, $rawText);

            $deadline = null;
            if (preg_match('/Closing date:\s*([0-9]{1,2}\s+[A-Za-z]+\s+[0-9]{4})/i', $rawText, $dMatch)) {
                $parsed = strtotime($dMatch[1]);
                if ($parsed !== false) {
                    $deadline = date('Y-m-d', $parsed);
                }
            }

            $job = Job::create([
                'external_id' => $externalId,
                'source' => $this->source,
                'source_url' => $sourceUrl,
                'title' => $title,
                'organization_id' => $organization?->id,
                'organization_name' => $orgName,
                'category_id' => $categoryId,
                'description' => $rawText ?: null,
                'location' => 'Addis Ababa, Ethiopia',
                'sector' => 'UN',
                'qualification_required' => $this->extractQualification($title . ' ' . $rawText),
                'experience_required' => $this->extractExperience($title . ' ' . $rawText),
                'deadline' => $deadline,
                'posted_at' => now()->toDateString(),
                'is_active' => true,
            ]);

            $this->notifySubscribers($job);
            $savedCount++;
        });

        return $savedCount;
    }
}
