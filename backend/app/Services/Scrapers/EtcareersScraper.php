<?php

namespace App\Services\Scrapers;

use App\Services\DuplicateDetectorService;
use Illuminate\Support\Facades\Log;
use Symfony\Component\DomCrawler\Crawler;

class EtcareersScraper extends BaseScraper
{
    protected string $source = 'etcareers';

    public function scrape(): int
    {
        $rssUrl = (string) ($this->jobSource?->feed_url ?: config('services.scrapers.etcareers.rss_url', 'https://etcareers.com/jobs.rss'));

        try {
            $response = $this->httpClient(35, [
                'Accept' => 'application/rss+xml,application/xml,text/xml,*/*',
            ])->get($rssUrl);

            if ($response->successful()) {
                $xml = @simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NOCDATA);
                if ($xml && isset($xml->channel->item)) {
                    return $this->scrapeFromRss($xml);
                }
            } else {
                Log::info("ETcareers RSS returned HTTP {$response->status()}; falling back to HTML listing.");
            }
        } catch (\Throwable $e) {
            Log::warning('ETcareers RSS request failed: ' . $e->getMessage() . '; falling back to HTML listing.');
        }

        return $this->scrapeFromHtml();
    }

    private function scrapeFromRss(\SimpleXMLElement $xml): int
    {
        $savedCount = 0;
        $processed = 0;
        $maxItems = 200;

        foreach ($xml->channel->item as $item) {
            if ($processed >= $maxItems) {
                break;
            }
            $processed++;

            $rawTitle = trim((string) $item->title);
            $link = trim((string) $item->link);
            if ($rawTitle === '' || $link === '') {
                continue;
            }

            $externalId = md5($link);
            if (DuplicateDetectorService::exists($this->source, $externalId)) {
                continue;
            }

            [$title, $orgName, $location] = $this->parseRssTitle($rawTitle);
            $description = trim((string) $item->description);
            $plainText = strip_tags($description);

            $deadline = $this->extractDeadlineFromText($plainText);
            if ($deadline !== null && $deadline < now()->subDay()->toDateString()) {
                continue;
            }

            $jobType = null;
            if (preg_match('/Employment\s+Type\s*:\s*([^\n<]+)/i', $plainText, $typeMatch)) {
                $jobType = trim($typeMatch[1]);
            }

            $job = $this->saveJob([
                'external_id' => $externalId,
                'source' => $this->source,
                'source_url' => $link,
                'title' => $title,
                'organization_name' => $orgName,
                'description' => $description !== '' ? $description : null,
                'location' => $location,
                'job_type' => $jobType,
                'sector' => 'Private',
                'deadline' => $deadline,
                'posted_at' => $this->parseDate((string) $item->pubDate) ?? now()->toDateString(),
            ]);

            if ($job !== null) {
                $savedCount++;
            }
        }

        return $savedCount;
    }

    private function scrapeFromHtml(): int
    {
        $htmlUrl = (string) config('services.scrapers.etcareers.url', 'https://etcareers.com/jobs/');

        try {
            $response = $this->httpClient(25, ['Accept' => 'text/html,application/xhtml+xml'])->get($htmlUrl);
        } catch (\Throwable $e) {
            Log::warning('ETcareers HTML request failed: ' . $e->getMessage());

            return 0;
        }

        if (! $response->successful()) {
            return 0;
        }

        $crawler = new Crawler($response->body());
        $savedCount = 0;

        $crawler->filter('ul[role="list"] li a[href*="/jobs/"]')->each(function (Crawler $node) use (&$savedCount) {
            $href = trim((string) $node->attr('href'));
            if ($href === '') {
                return;
            }

            $sourceUrl = str_starts_with($href, 'http')
                ? $href
                : 'https://etcareers.com/' . ltrim($href, '/');

            $externalId = md5($sourceUrl);
            if (DuplicateDetectorService::exists($this->source, $externalId)) {
                return;
            }

            $titleNode = $node->filter('h3')->first();
            $orgNode = $node->filter('h3 + p')->first();
            $title = $titleNode->count() > 0 ? trim($titleNode->text('')) : '';
            if ($title === '') {
                return;
            }

            $orgName = $orgNode->count() > 0 ? trim($orgNode->text('')) : 'Ethiopian Employer';
            $cardText = trim(preg_replace('/\s+/', ' ', $node->text('')) ?? '');

            $job = $this->saveJob([
                'external_id' => $externalId,
                'source' => $this->source,
                'source_url' => $sourceUrl,
                'title' => $title,
                'organization_name' => $orgName !== '' ? $orgName : 'Ethiopian Employer',
                'location' => $this->extractCityFromText($cardText, 'Addis Ababa, Ethiopia'),
                'job_type' => $cardText,
                'sector' => 'Private',
                'posted_at' => $this->parseRelativeDate($cardText) ?? now()->toDateString(),
            ]);

            if ($job !== null) {
                $savedCount++;
            }
        });

        return $savedCount;
    }

    /**
     * ETcareers RSS titles follow "Job Title - Company Name - City, Ethiopia".
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function parseRssTitle(string $rawTitle): array
    {
        $parts = array_values(array_filter(array_map('trim', explode(' - ', $rawTitle)), fn ($p) => $p !== ''));

        if (count($parts) >= 3) {
            $location = array_pop($parts);
            $org = array_pop($parts);
            $title = implode(' - ', $parts);

            return [$title, $org, $location];
        }

        if (count($parts) === 2) {
            return [$parts[0], $parts[1], 'Addis Ababa, Ethiopia'];
        }

        return [$rawTitle, 'Ethiopian Employer', 'Addis Ababa, Ethiopia'];
    }
}
