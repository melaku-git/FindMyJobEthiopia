<?php

namespace App\Services\Scrapers;

use App\Models\Job;
use App\Services\DuplicateDetectorService;
use App\Services\JobClassifierService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReliefWebScraper extends BaseScraper
{
    protected string $source = 'reliefweb';

    public function scrape(): int
    {
        $appname = (string) config('services.scrapers.reliefweb.appname', 'findmyjob-ethiopia');
        $apiUrl = (string) config('services.scrapers.reliefweb.url', 'https://api.reliefweb.int/v2/jobs');

        // Try ReliefWeb API v2 first (requires an approved appname).
        // If API v2 rejects the unapproved appname (403) or fails, fall back to ReliefWeb's public Ethiopia RSS feed.
        try {
            $response = Http::timeout(20)->get($apiUrl, [
                'appname' => $appname,
                'profile' => 'full',
                'preset' => 'latest',
                'limit' => 100,
                'filter' => json_encode([
                    'operator' => 'AND',
                    'conditions' => [
                        ['field' => 'country.name', 'value' => 'Ethiopia'],
                    ],
                ]),
                'fields' => [
                    'include' => [
                        'title', 'body', 'source', 'date',
                        'url', 'city', 'type', 'experience',
                        'career_categories', 'theme',
                    ],
                ],
                'sort' => ['date.created:desc'],
            ]);

            if ($response->successful()) {
                return $this->saveFromApi($response->json('data') ?? []);
            }

            Log::info('ReliefWeb API v2 returned status ' . $response->status() . '; falling back to Ethiopia RSS feed.');
        } catch (\Throwable $e) {
            Log::warning('ReliefWeb API v2 request failed: ' . $e->getMessage() . '; falling back to Ethiopia RSS feed.');
        }

        return $this->scrapeRssFeed();
    }

    private function saveFromApi(array $items): int
    {
        $savedCount = 0;

        foreach ($items as $item) {
            $fields = $item['fields'] ?? [];
            $externalId = (string) ($item['id'] ?? '');

            if ($externalId === '' || DuplicateDetectorService::exists($this->source, $externalId)) {
                continue;
            }

            $title = $fields['title'] ?? 'Untitled';
            $body = $fields['body'] ?? '';
            $orgName = $fields['source'][0]['name'] ?? 'Unknown Organization';
            $location = $fields['city'][0]['name'] ?? 'Ethiopia';
            if ($location !== 'Ethiopia' && stripos($location, 'Ethiopia') === false) {
                $location .= ', Ethiopia';
            }

            $organization = $this->resolveOrganization($orgName, 'NGO');
            $categoryId = JobClassifierService::classify(
                $title,
                $body,
                $fields['career_categories'] ?? []
            );

            $experienceRaw = $fields['experience'][0]['name'] ?? '';
            $combinedText = $title . ' ' . strip_tags($body) . ' ' . $experienceRaw;

            $job = Job::create([
                'external_id' => $externalId,
                'source' => $this->source,
                'source_url' => $fields['url'] ?? 'https://reliefweb.int/jobs',
                'title' => $title,
                'organization_id' => $organization?->id,
                'organization_name' => $orgName,
                'category_id' => $categoryId,
                'description' => $body ?: null,
                'location' => $location,
                'job_type' => $this->mapJobType($fields['type'][0]['name'] ?? null),
                'sector' => 'NGO',
                'qualification_required' => $this->extractQualification($combinedText),
                'experience_required' => $this->extractExperience($combinedText) ?? ($experienceRaw ?: null),
                'deadline' => isset($fields['date']['closing'])
                    ? date('Y-m-d', strtotime($fields['date']['closing']))
                    : null,
                'posted_at' => isset($fields['date']['created'])
                    ? date('Y-m-d', strtotime($fields['date']['created']))
                    : now()->toDateString(),
                'is_active' => true,
                'is_verified' => true,
            ]);

            $this->notifySubscribers($job);
            $savedCount++;
        }

        return $savedCount;
    }

    private function scrapeRssFeed(): int
    {
        $rssUrl = (string) config('services.scrapers.reliefweb.rss_url', 'https://reliefweb.int/jobs/rss.xml?country=87');
        $savedCount = 0;

        try {
            $response = Http::timeout(25)
                ->withHeaders(['User-Agent' => 'FindMyJobEthiopia/1.0'])
                ->get($rssUrl);
        } catch (\Throwable $e) {
            Log::error('ReliefWeb RSS feed request failed: ' . $e->getMessage());
            return 0;
        }

        if (! $response->successful()) {
            Log::error('ReliefWeb RSS feed returned status ' . $response->status());
            return 0;
        }

        $xml = @simplexml_load_string($response->body(), 'SimpleXMLElement', LIBXML_NOCDATA);
        if (! $xml || ! isset($xml->channel->item)) {
            Log::error('ReliefWeb RSS feed XML could not be parsed.');
            return 0;
        }

        foreach ($xml->channel->item as $item) {
            $link = trim((string) $item->link);
            $title = trim((string) $item->title);
            $body = trim((string) $item->description);
            $pubDate = trim((string) $item->pubDate);
            $author = trim((string) $item->author);

            if ($link === '' || $title === '') {
                continue;
            }

            if (preg_match('/\/job\/(\d+)/', $link, $idMatch)) {
                $externalId = $idMatch[1];
            } else {
                $externalId = md5($link);
            }

            if (DuplicateDetectorService::exists($this->source, $externalId)) {
                continue;
            }

            $orgName = $author !== '' ? $author : 'ReliefWeb Organization';
            if (preg_match('/<div[^>]*class="tag source"[^>]*>\s*Organization:\s*([^<]+)<\/div>/i', $body, $orgMatch)) {
                $orgName = trim($orgMatch[1]);
            }

            $deadline = null;
            if (preg_match('/<div[^>]*class="date closing"[^>]*>\s*Closing date:\s*([^<]+)<\/div>/i', $body, $dateMatch)) {
                $parsed = strtotime(trim($dateMatch[1]));
                if ($parsed !== false) {
                    $deadline = date('Y-m-d', $parsed);
                }
            }

            $location = 'Ethiopia';
            if (preg_match('/<div[^>]*class="tag city"[^>]*>\s*City:\s*([^<]+)<\/div>/i', $body, $cityMatch)) {
                $city = trim($cityMatch[1]);
                $location = stripos($city, 'Ethiopia') !== false ? $city : "{$city}, Ethiopia";
            } elseif (preg_match('/\b(Addis Ababa|Bahir Dar|Hawassa|Dire Dawa|Mekelle|Jimma|Adama|Gondar)\b/i', $body, $cityText)) {
                $location = ucwords(strtolower($cityText[1])) . ', Ethiopia';
            }

            $rssCategories = [];
            if (isset($item->category)) {
                foreach ($item->category as $cat) {
                    $rssCategories[] = trim((string) $cat);
                }
            }

            $organization = $this->resolveOrganization($orgName, 'NGO');
            $categoryId = JobClassifierService::classify($title, $body, $rssCategories);
            $plainText = $title . ' ' . strip_tags($body);

            $job = Job::create([
                'external_id' => $externalId,
                'source' => $this->source,
                'source_url' => $link,
                'title' => $title,
                'organization_id' => $organization?->id,
                'organization_name' => $orgName,
                'category_id' => $categoryId,
                'description' => $body ?: null,
                'location' => $location,
                'job_type' => 'Full-time',
                'sector' => 'NGO',
                'qualification_required' => $this->extractQualification($plainText),
                'experience_required' => $this->extractExperience($plainText),
                'deadline' => $deadline,
                'posted_at' => $pubDate !== '' ? date('Y-m-d', strtotime($pubDate)) : now()->toDateString(),
                'is_active' => true,
                'is_verified' => true,
            ]);

            $this->notifySubscribers($job);
            $savedCount++;
        }

        return $savedCount;
    }

    private function mapJobType(?string $type): string
    {
        if (! $type) {
            return 'Full-time';
        }

        $lower = strtolower($type);
        if (str_contains($lower, 'intern')) {
            return 'Internship';
        }
        if (str_contains($lower, 'volunteer')) {
            return 'Volunteer';
        }
        if (str_contains($lower, 'consult') || str_contains($lower, 'contract')) {
            return 'Contract';
        }
        if (str_contains($lower, 'part')) {
            return 'Part-time';
        }

        return 'Full-time';
    }
}
