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
        $url = (string) ($this->jobSource?->feed_url ?: config('services.scrapers.unjobs.url', 'https://unjobs.org/duty_stations/add'));
        $savedCount = 0;

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                    'Accept' => 'text/html,application/xhtml+xml',
                ])
                ->get($url);
        } catch (\Throwable $e) {
            Log::error('UNJobs scrape request failed: ' . $e->getMessage());
            return 0;
        }

        if (! $response->successful()) {
            Log::warning('UNJobs returned status ' . $response->status());
            return 0;
        }

        $crawler = new Crawler($response->body());
        $nodes = $crawler->filter('div.job');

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

            $html = $node->html();
            $rawText = trim(preg_replace('/\s+/', ' ', $node->text('')) ?? '');
            $orgName = $this->extractOrgFromCard($html, $title, $rawText);

            $postedAt = now()->toDateString();
            $timeNode = $node->filter('time')->first();
            if ($timeNode->count() > 0 && $timeNode->attr('datetime')) {
                $parsed = strtotime((string) $timeNode->attr('datetime'));
                if ($parsed !== false) {
                    $postedAt = date('Y-m-d', $parsed);
                }
            }

            $deadline = null;
            if (preg_match('/Closing date:\s*([0-9]{1,2}\s+[A-Za-z]+\s+[0-9]{4})/i', $rawText, $dMatch)) {
                $parsed = strtotime($dMatch[1]);
                if ($parsed !== false) {
                    $deadline = date('Y-m-d', $parsed);
                }
            }

            $organization = $this->resolveOrganization($orgName, 'UN');
            $categoryId = JobClassifierService::classify($title, $rawText);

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
                'job_type' => 'Full-time',
                'sector' => 'UN',
                'qualification_required' => $this->extractQualification($title . ' ' . $rawText),
                'experience_required' => $this->extractExperience($title . ' ' . $rawText),
                'deadline' => $deadline,
                'posted_at' => $postedAt,
                'is_active' => true,
                'is_verified' => true,
            ]);

            $this->notifySubscribers($job);
            $savedCount++;
        });

        return $savedCount;
    }

    private function extractOrgFromCard(string $html, string $title, string $rawText): string
    {
        if (preg_match('#</a>\s*<br\s*/?>\s*([^<\n]+?)\s*<br#i', $html, $m)) {
            $candidate = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
            if ($candidate !== '' && ! str_starts_with($candidate, 'Updated:')) {
                return $candidate;
            }
        }

        $orgs = ['UNICEF', 'UNDP', 'WFP', 'WHO', 'UNHCR', 'IOM', 'FAO', 'UNOCHA', 'UNESCO', 'UNFPA', 'UN Women', 'ILO', 'UNOPS', 'UNECA'];
        foreach ($orgs as $org) {
            if (stripos($title, $org) !== false || stripos($rawText, $org) !== false) {
                return $org . ' Ethiopia';
            }
        }

        return 'UN Agency Ethiopia';
    }
}
