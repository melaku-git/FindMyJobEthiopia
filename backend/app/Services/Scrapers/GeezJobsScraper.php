<?php

namespace App\Services\Scrapers;

use App\Services\DuplicateDetectorService;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class GeezJobsScraper extends BaseScraper
{
    protected string $source = 'geezjobs';

    public function scrape(): int
    {
        $baseUrl = (string) ($this->jobSource?->feed_url ?: config('services.scrapers.geezjobs.url', 'https://geezjobs.com/jobs-in-ethiopia'));
        $candidates = [];
        $seenUrls = [];

        for ($page = 1; $page <= 2; $page++) {
            try {
                $response = $this->httpClient(25, [
                    'Accept' => 'text/html,application/xhtml+xml',
                ])->get($baseUrl, ['page' => $page]);
            } catch (\Throwable $e) {
                Log::warning("GeezJobs page {$page} request failed: " . $e->getMessage());
                break;
            }

            if (! $response->successful()) {
                Log::warning("GeezJobs page {$page} returned status " . $response->status());
                break;
            }

            $crawler = new Crawler($response->body());
            $cards = $crawler->filter('a.job-card');
            if ($cards->count() === 0) {
                break;
            }

            $cards->each(function (Crawler $card) use (&$candidates, &$seenUrls) {
                $href = trim((string) $card->attr('href'));
                if ($href === '') {
                    return;
                }

                $sourceUrl = str_starts_with($href, 'http')
                    ? $href
                    : 'https://geezjobs.com/' . ltrim($href, '/');

                if (isset($seenUrls[$sourceUrl])) {
                    return;
                }
                $seenUrls[$sourceUrl] = true;

                $externalId = md5($sourceUrl);
                if (DuplicateDetectorService::exists($this->source, $externalId)) {
                    return;
                }

                $title = trim((string) $card->attr('data-title'));
                if ($title === '') {
                    $title = trim(preg_replace('/\s+/', ' ', $card->text('')) ?? '');
                }
                if ($title === '') {
                    return;
                }

                $candidates[] = [
                    'external_id' => $externalId,
                    'source_url' => $sourceUrl,
                    'title' => $title,
                    'company' => trim((string) $card->attr('data-company')),
                    'city' => trim((string) $card->attr('data-city')),
                    'job_type' => trim((string) $card->attr('data-type')),
                    'closing' => trim((string) $card->attr('data-closing')),
                ];
            });
        }

        if ($candidates === []) {
            return 0;
        }

        $detailUrls = array_slice(array_column($candidates, 'source_url'), 0, 40);
        $detailBodies = $this->fetchUrlsConcurrently($detailUrls, 8, 10);

        $savedCount = 0;

        foreach ($candidates as $item) {
            $deadline = $this->parseClosingAttr($item['closing']);
            $postedAt = now()->toDateString();
            $description = null;
            $company = $item['company'];
            $jobType = $item['job_type'];

            $detailHtml = $detailBodies[$item['source_url']] ?? null;
            if ($detailHtml !== null) {
                $jsonLd = $this->extractJsonLdJobPosting($detailHtml);
                if ($jsonLd !== null) {
                    $description = isset($jsonLd['description']) ? (string) $jsonLd['description'] : null;
                    $deadline = $this->parseDate($jsonLd['validThrough'] ?? null) ?? $deadline;
                    $postedAt = $this->parseDate($jsonLd['datePosted'] ?? null) ?? $postedAt;
                    $ldType = is_array($jsonLd['employmentType'] ?? null)
                        ? ($jsonLd['employmentType'][0] ?? null)
                        : ($jsonLd['employmentType'] ?? null);
                    if ($ldType) {
                        $jobType = (string) $ldType;
                    }
                    if ($company === '' && ! empty($jsonLd['hiringOrganization']['name'])) {
                        $company = (string) $jsonLd['hiringOrganization']['name'];
                    }
                }
            }

            $city = $item['city'];
            $location = $city !== ''
                ? (stripos($city, 'Ethiopia') !== false ? $city : "{$city}, Ethiopia")
                : 'Addis Ababa, Ethiopia';

            $job = $this->saveJob([
                'external_id' => $item['external_id'],
                'source' => $this->source,
                'source_url' => $item['source_url'],
                'title' => $item['title'],
                'organization_name' => $company !== '' ? $company : 'Ethiopian Employer',
                'description' => $description,
                'location' => $location,
                'job_type' => $jobType,
                'sector' => $this->inferSector($company),
                'deadline' => $deadline,
                'posted_at' => $postedAt,
            ]);

            if ($job !== null) {
                $savedCount++;
            }
        }

        return $savedCount;
    }

    private function parseClosingAttr(string $closing): ?string
    {
        if ($closing === '') {
            return null;
        }
        if (preg_match('/(\d+)\s+days?\s+left/i', $closing, $m)) {
            return now()->addDays((int) $m[1])->toDateString();
        }
        if (stripos($closing, 'today') !== false) {
            return now()->toDateString();
        }

        return $this->parseDate($closing);
    }

    private function inferSector(string $company): string
    {
        $lower = strtolower($company);
        if (str_contains($lower, 'unicef') || str_contains($lower, 'undp') || str_contains($lower, 'who ') || str_contains($lower, 'wfp')) {
            return 'UN';
        }
        if (str_contains($lower, 'ngo') || str_contains($lower, 'foundation') || str_contains($lower, 'relief') || str_contains($lower, 'charity')) {
            return 'NGO';
        }
        if (str_contains($lower, 'ministry') || str_contains($lower, 'authority') || str_contains($lower, 'commission') || str_contains($lower, 'bureau')) {
            return 'Government';
        }

        return 'Private';
    }
}
