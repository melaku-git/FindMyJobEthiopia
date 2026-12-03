<?php

namespace App\Services\Scrapers;

use App\Services\DuplicateDetectorService;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class UNJobnetScraper extends BaseScraper
{
    protected string $source = 'unjobnet';

    public function scrape(): int
    {
        $baseUrl = (string) ($this->jobSource?->feed_url ?: config('services.scrapers.unjobnet.url', 'https://www.unjobnet.org/jobs?locations%5B%5D=Ethiopia'));
        $candidates = [];
        $seenIds = [];

        for ($page = 1; $page <= 2; $page++) {
            $url = $page === 1
                ? $baseUrl
                : $baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . 'page=' . $page;

            try {
                $response = $this->httpClient(25, [
                    'Accept' => 'text/html,application/xhtml+xml',
                ])->get($url);
            } catch (\Throwable $e) {
                Log::warning("UNJobnet page {$page} request failed: " . $e->getMessage());
                break;
            }

            if (! $response->successful()) {
                Log::warning("UNJobnet page {$page} returned status " . $response->status());
                break;
            }

            $crawler = new Crawler($response->body());
            $cards = $crawler->filter('div.job');
            if ($cards->count() === 0) {
                break;
            }

            $cards->each(function (Crawler $card) use (&$candidates, &$seenIds) {
                $titleLink = $card->filter('a[href*="/jobs/detail/"]')->first();
                if ($titleLink->count() === 0) {
                    return;
                }

                $title = trim($titleLink->text(''));
                $href = trim((string) $titleLink->attr('href'));
                if ($title === '' || $href === '') {
                    return;
                }

                $sourceUrl = str_starts_with($href, 'http')
                    ? $href
                    : 'https://www.unjobnet.org/' . ltrim($href, '/');

                $externalId = preg_match('/-(\d+)$/', $sourceUrl, $m) ? $m[1] : md5($sourceUrl);
                if (isset($seenIds[$externalId]) || DuplicateDetectorService::exists($this->source, $externalId)) {
                    return;
                }
                $seenIds[$externalId] = true;

                $orgNode = $card->filter('a[href*="/organizations/"]')->last();
                $orgName = $orgNode->count() > 0 ? trim($orgNode->text('')) : 'UN Agency';

                $cityNode = $card->filter('a[href*="/countries/Ethiopia/"]')->first();
                $city = $cityNode->count() > 0 ? trim($cityNode->text('')) : '';
                $location = $city !== '' ? "{$city}, Ethiopia" : 'Addis Ababa, Ethiopia';

                $postedNode = $card->filter('.text-muted.small')->first();
                $postedAt = $postedNode->count() > 0
                    ? ($this->parseRelativeDate($postedNode->text('')) ?? now()->toDateString())
                    : now()->toDateString();

                $candidates[] = [
                    'external_id' => $externalId,
                    'source_url' => $sourceUrl,
                    'title' => $title,
                    'organization_name' => $orgName !== '' ? $orgName : 'UN Agency',
                    'location' => $location,
                    'posted_at' => $postedAt,
                ];
            });
        }

        if ($candidates === []) {
            return 0;
        }

        $detailUrls = array_slice(array_column($candidates, 'source_url'), 0, 30);
        $detailBodies = $this->fetchUrlsConcurrently($detailUrls, 8, 10);

        $savedCount = 0;

        foreach ($candidates as $item) {
            $description = null;
            $deadline = null;
            $jobType = null;
            $postedAt = $item['posted_at'];
            $orgName = $item['organization_name'];

            $detailHtml = $detailBodies[$item['source_url']] ?? null;
            if ($detailHtml !== null) {
                $jsonLd = $this->extractJsonLdJobPosting($detailHtml);
                $plainText = strip_tags($detailHtml);
                $description = isset($jsonLd['description']) ? (string) $jsonLd['description'] : null;
                $deadline = $this->parseDate($jsonLd['validThrough'] ?? null) ?? $this->extractDeadlineFromText($plainText);
                $postedAt = $this->parseDate($jsonLd['datePosted'] ?? null) ?? $postedAt;
                $jobType = is_array($jsonLd['employmentType'] ?? null)
                    ? ($jsonLd['employmentType'][0] ?? null)
                    : ($jsonLd['employmentType'] ?? null);
                if (! empty($jsonLd['hiringOrganization']['name'])) {
                    $orgName = (string) $jsonLd['hiringOrganization']['name'];
                }
            }

            $job = $this->saveJob([
                'external_id' => $item['external_id'],
                'source' => $this->source,
                'source_url' => $item['source_url'],
                'title' => $item['title'],
                'organization_name' => $orgName,
                'description' => $description,
                'location' => $item['location'],
                'job_type' => $jobType,
                'sector' => 'UN',
                'deadline' => $deadline,
                'posted_at' => $postedAt,
            ]);

            if ($job !== null) {
                $savedCount++;
            }
        }

        return $savedCount;
    }
}
