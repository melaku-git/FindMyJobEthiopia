<?php

namespace App\Services\Scrapers;

use App\Models\JobSource;
use App\Services\DuplicateDetectorService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;

class GenericFeedScraper extends BaseScraper
{
    public function scrapeSource(JobSource $source): int
    {
        $this->setJobSource($source);

        return $this->scrape();
    }

    public function scrape(): int
    {
        if ($this->jobSource === null) {
            $total = 0;
            $sources = JobSource::active()
                ->whereIn('type', ['rss', 'atom', 'json'])
                ->whereNull('scraper_class')
                ->get();

            foreach ($sources as $source) {
                $total += (new self())->scrapeSource($source);
            }

            return $total;
        }

        $feedUrl = trim((string) $this->jobSource->feed_url);
        if ($feedUrl === '') {
            return 0;
        }

        try {
            $response = $this->httpClient(30, [
                'Accept' => $this->jobSource->type === 'json'
                    ? 'application/json,text/plain,*/*'
                    : 'application/rss+xml,application/atom+xml,application/xml,text/xml,*/*',
            ])->get($feedUrl);
        } catch (\Throwable $e) {
            Log::warning("Feed request failed for {$this->jobSource->slug}: " . $e->getMessage());

            return 0;
        }

        if (! $response->successful()) {
            Log::warning("Feed {$this->jobSource->slug} returned HTTP {$response->status()}");

            return 0;
        }

        return match ($this->jobSource->type) {
            'json' => $this->scrapeJson($response->json() ?? []),
            'atom' => $this->scrapeAtom($response->body()),
            default => $this->scrapeXmlAuto($response->body()),
        };
    }

    private function scrapeXmlAuto(string $body): int
    {
        $xml = @simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA);
        if (! $xml) {
            Log::warning("Could not parse XML feed for {$this->jobSource->slug}");

            return 0;
        }

        if (isset($xml->entry) && ! isset($xml->channel->item)) {
            return $this->parseAtomElement($xml);
        }

        return $this->parseRssElement($xml);
    }

    private function scrapeAtom(string $body): int
    {
        $xml = @simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA);
        if (! $xml) {
            Log::warning("Could not parse Atom feed for {$this->jobSource->slug}");

            return 0;
        }

        return $this->parseAtomElement($xml);
    }

    private function parseRssElement(\SimpleXMLElement $xml): int
    {
        if (! isset($xml->channel->item)) {
            return 0;
        }

        $savedCount = 0;

        foreach ($xml->channel->item as $item) {
            $title = trim((string) $item->title);
            $link = trim((string) $item->link);
            if ($title === '' || $link === '') {
                continue;
            }

            $guid = trim((string) $item->guid);
            $externalId = $guid !== '' ? md5($guid) : md5($link);

            if (DuplicateDetectorService::exists($this->source, $externalId)) {
                continue;
            }

            $dc = $item->children('http://purl.org/dc/elements/1.1/');
            $contentNs = $item->children('http://purl.org/rss/1.0/modules/content/');

            $description = trim((string) ($contentNs->encoded ?? '')) ?: trim((string) $item->description);
            $author = trim((string) ($item->author ?? '')) ?: trim((string) ($dc->creator ?? ''));
            $plainText = strip_tags($description);

            $categories = [];
            if (isset($item->category)) {
                foreach ($item->category as $cat) {
                    $categories[] = trim((string) $cat);
                }
            }

            $job = $this->saveJob([
                'external_id' => $externalId,
                'source' => $this->source,
                'source_url' => $link,
                'title' => $title,
                'organization_name' => $author !== '' ? $author : $this->inferOrganizationFromTitle($title),
                'description' => $description !== '' ? $description : null,
                'categories' => $categories,
                'deadline' => $this->extractDeadlineFromText($plainText),
                'posted_at' => $this->parseDate((string) $item->pubDate) ?? now()->toDateString(),
            ]);

            if ($job !== null) {
                $savedCount++;
            }
        }

        return $savedCount;
    }

    private function parseAtomElement(\SimpleXMLElement $xml): int
    {
        if (! isset($xml->entry)) {
            return 0;
        }

        $savedCount = 0;

        foreach ($xml->entry as $entry) {
            $title = trim((string) $entry->title);
            $link = '';

            foreach ($entry->link as $linkEl) {
                $attrs = $linkEl->attributes();
                $href = trim((string) ($attrs['href'] ?? ''));
                $rel = trim((string) ($attrs['rel'] ?? 'alternate'));
                if ($href !== '' && ($rel === 'alternate' || $link === '')) {
                    $link = $href;
                    if ($rel === 'alternate') {
                        break;
                    }
                }
            }

            if ($title === '' || $link === '') {
                continue;
            }

            $entryId = trim((string) $entry->id);
            $externalId = $entryId !== '' ? md5($entryId) : md5($link);

            if (DuplicateDetectorService::exists($this->source, $externalId)) {
                continue;
            }

            $description = trim((string) ($entry->content ?? '')) ?: trim((string) ($entry->summary ?? ''));
            $author = trim((string) ($entry->author->name ?? ''));
            $plainText = strip_tags($description);

            $categories = [];
            if (isset($entry->category)) {
                foreach ($entry->category as $cat) {
                    $term = trim((string) ($cat->attributes()['term'] ?? $cat));
                    if ($term !== '') {
                        $categories[] = $term;
                    }
                }
            }

            $postedAt = $this->parseDate((string) ($entry->published ?? $entry->updated ?? ''));

            $job = $this->saveJob([
                'external_id' => $externalId,
                'source' => $this->source,
                'source_url' => $link,
                'title' => $title,
                'organization_name' => $author !== '' ? $author : $this->inferOrganizationFromTitle($title),
                'description' => $description !== '' ? $description : null,
                'categories' => $categories,
                'deadline' => $this->extractDeadlineFromText($plainText),
                'posted_at' => $postedAt ?? now()->toDateString(),
            ]);

            if ($job !== null) {
                $savedCount++;
            }
        }

        return $savedCount;
    }

    private function scrapeJson(mixed $payload): int
    {
        if (! is_array($payload)) {
            return 0;
        }

        $config = $this->jobSource?->json_config ?? [];
        $itemsPath = trim((string) ($config['items_path'] ?? ''));

        if ($itemsPath !== '') {
            $items = Arr::get($payload, $itemsPath, []);
        } elseif (array_is_list($payload)) {
            $items = $payload;
        } else {
            $items = $payload['items'] ?? $payload['data'] ?? $payload['jobs'] ?? $payload['results'] ?? [];
        }

        if (! is_array($items)) {
            return 0;
        }

        $idField = (string) ($config['id_field'] ?? 'id');
        $titleField = (string) ($config['title_field'] ?? 'title');
        $urlField = (string) ($config['url_field'] ?? 'url');
        $descField = (string) ($config['description_field'] ?? 'description');
        $orgField = (string) ($config['org_field'] ?? 'organization');
        $locationField = (string) ($config['location_field'] ?? 'location');
        $deadlineField = (string) ($config['deadline_field'] ?? 'deadline');
        $postedField = (string) ($config['posted_at_field'] ?? 'date_published');
        $sectorField = (string) ($config['sector_field'] ?? 'sector');
        $jobTypeField = (string) ($config['job_type_field'] ?? 'job_type');
        $defaultOrg = (string) ($config['default_org'] ?? ($this->jobSource?->name ?? 'Ethiopian Organization'));
        $stripHtmlTitle = (bool) ($config['strip_html_title'] ?? false);

        $savedCount = 0;

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            $rawTitle = (string) Arr::get($item, $titleField, '');
            if ($stripHtmlTitle) {
                $rawTitle = strip_tags(html_entity_decode($rawTitle, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            }
            $title = trim($rawTitle);

            $sourceUrl = trim((string) (Arr::get($item, $urlField) ?: Arr::get($item, 'link') ?: Arr::get($item, 'url') ?: ''));
            if ($title === '' || $sourceUrl === '') {
                continue;
            }

            $rawId = Arr::get($item, $idField);
            $externalId = $rawId !== null && $rawId !== '' ? (string) $rawId : md5($sourceUrl);

            if (DuplicateDetectorService::exists($this->source, $externalId)) {
                continue;
            }

            $description = (string) (Arr::get($item, $descField)
                ?: Arr::get($item, 'content_html')
                ?: Arr::get($item, 'content_text')
                ?: Arr::get($item, 'summary')
                ?: '');
            $plainText = strip_tags($description);

            $orgName = trim((string) (Arr::get($item, $orgField)
                ?: Arr::get($item, 'company')
                ?: Arr::get($item, 'authors.0.name')
                ?: ''));
            if ($orgName === '') {
                $orgName = $this->inferOrganizationFromTitle($title, $defaultOrg);
            }

            $location = trim((string) Arr::get($item, $locationField, ''));
            $deadline = $this->parseDate((string) Arr::get($item, $deadlineField, ''))
                ?? $this->extractDeadlineFromText($plainText);
            $postedAt = $this->parseDate((string) (Arr::get($item, $postedField) ?: Arr::get($item, 'published_at') ?: ''))
                ?? now()->toDateString();

            $job = $this->saveJob([
                'external_id' => $externalId,
                'source' => $this->source,
                'source_url' => $sourceUrl,
                'title' => $title,
                'organization_name' => $orgName,
                'description' => $description !== '' ? $description : null,
                'location' => $location,
                'sector' => Arr::get($item, $sectorField),
                'job_type' => Arr::get($item, $jobTypeField),
                'deadline' => $deadline,
                'posted_at' => $postedAt,
            ]);

            if ($job !== null) {
                $savedCount++;
            }
        }

        return $savedCount;
    }

    private function inferOrganizationFromTitle(string $title, string $fallback = 'Ethiopian Organization'): string
    {
        if (preg_match('/^(.+?)\s+(?:Vacancy|Job\s+Vacancy|Careers|Jobs)\b/i', $title, $m)) {
            $candidate = trim($m[1], " \t\n\r\0\x0B:-–");
            if (strlen($candidate) >= 3 && strlen($candidate) <= 80 && ! preg_match('/^(Exciting|New|Latest|Urgent)\b/i', $candidate)) {
                return $candidate;
            }
        }

        return $fallback;
    }
}
