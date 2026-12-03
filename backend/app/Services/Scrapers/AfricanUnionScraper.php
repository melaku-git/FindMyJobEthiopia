<?php

namespace App\Services\Scrapers;

use App\Services\DuplicateDetectorService;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class AfricanUnionScraper extends BaseScraper
{
    protected string $source = 'african-union';

    public function scrape(): int
    {
        $sitemapUrl = (string) ($this->jobSource?->feed_url ?: config('services.scrapers.african_union.url', 'https://jobs.au.int/sitemap.xml'));

        try {
            $response = $this->httpClient(25, [
                'Accept' => 'application/xml,text/xml,*/*',
            ])->get($sitemapUrl);
        } catch (\Throwable $e) {
            Log::warning('African Union sitemap request failed: ' . $e->getMessage());

            return 0;
        }

        if (! $response->successful()) {
            Log::warning('African Union sitemap returned status ' . $response->status());

            return 0;
        }

        $xml = @simplexml_load_string($response->body());
        if (! $xml || ! isset($xml->url)) {
            Log::warning('African Union sitemap XML could not be parsed.');

            return 0;
        }

        $candidates = [];

        foreach ($xml->url as $urlNode) {
            $sourceUrl = trim((string) $urlNode->loc);
            if ($sourceUrl === '' || ! str_contains($sourceUrl, '/job/')) {
                continue;
            }

            $externalId = preg_match('#/(\d+)/?$#', $sourceUrl, $m) ? $m[1] : md5($sourceUrl);
            if (DuplicateDetectorService::exists($this->source, $externalId)) {
                continue;
            }

            $candidates[] = [
                'external_id' => $externalId,
                'source_url' => $sourceUrl,
                'lastmod' => trim((string) $urlNode->lastmod),
            ];
        }

        if ($candidates === []) {
            return 0;
        }

        $detailBodies = $this->fetchUrlsConcurrently(array_column($candidates, 'source_url'), 12, 8);
        $savedCount = 0;

        foreach ($candidates as $item) {
            $detail = isset($detailBodies[$item['source_url']])
                ? $this->parseDetail($detailBodies[$item['source_url']], $item['source_url'])
                : [];

            $title = $detail['title'] ?? $this->titleFromUrl($item['source_url']);
            if ($title === '') {
                continue;
            }

            $job = $this->saveJob([
                'external_id' => $item['external_id'],
                'source' => $this->source,
                'source_url' => $item['source_url'],
                'title' => $title,
                'organization_name' => 'African Union',
                'description' => $detail['description'] ?? null,
                'location' => $detail['location'] ?? $this->locationFromUrl($item['source_url']),
                'job_type' => $detail['job_type'] ?? (stripos($title, 'intern') !== false || stripos($title, 'stage') !== false ? 'Internship' : 'Full-time'),
                'sector' => 'International',
                'deadline' => $detail['deadline'] ?? null,
                'posted_at' => $this->parseDate($item['lastmod']) ?? now()->toDateString(),
            ]);

            if ($job !== null) {
                $savedCount++;
            }
        }

        return $savedCount;
    }

    private function parseDetail(string $html, string $url): array
    {
        $crawler = new Crawler($html);
        $jsonLd = $this->extractJsonLdJobPosting($html);

        $title = '';
        $h1 = $crawler->filter('h1')->first();
        if ($h1->count() > 0) {
            $title = trim(preg_replace('/\s+/', ' ', $h1->text('')) ?? '');
            $title = preg_replace('/^Job\s+Title\s*:\s*/i', '', $title) ?? $title;
            $title = trim($title);
        }

        if ($title === '' && ! empty($jsonLd['title'])) {
            $title = trim((string) $jsonLd['title']);
        }

        $description = isset($jsonLd['description']) ? (string) $jsonLd['description'] : null;
        if ($description === null) {
            $descNode = $crawler->filter('.jobdescription, #job-description, [itemprop="description"]')->first();
            if ($descNode->count() > 0) {
                $description = $descNode->html();
            }
        }

        $plainText = strip_tags($description ?? $html);
        $deadline = $this->parseDate($jsonLd['validThrough'] ?? null) ?? $this->extractDeadlineFromText($plainText);

        return [
            'title' => $title !== '' ? $title : null,
            'description' => $description,
            'deadline' => $deadline,
            'location' => $this->locationFromUrl($url),
            'job_type' => is_array($jsonLd['employmentType'] ?? null)
                ? ($jsonLd['employmentType'][0] ?? null)
                : ($jsonLd['employmentType'] ?? null),
        ];
    }

    private function titleFromUrl(string $url): string
    {
        if (preg_match('#/job/([^/]+)/\d+/?#', $url, $m)) {
            return trim(str_replace('-', ' ', rawurldecode($m[1])));
        }

        return '';
    }

    private function locationFromUrl(string $url): string
    {
        $decoded = rawurldecode($url);
        if (stripos($decoded, 'Addis-Ababa') !== false || stripos($decoded, 'Addis Ababa') !== false) {
            return 'Addis Ababa, Ethiopia';
        }
        if (stripos($decoded, 'Cairo') !== false) {
            return 'Cairo, Egypt';
        }
        if (stripos($decoded, 'Nairobi') !== false) {
            return 'Nairobi, Kenya';
        }

        return 'Addis Ababa, Ethiopia';
    }
}
