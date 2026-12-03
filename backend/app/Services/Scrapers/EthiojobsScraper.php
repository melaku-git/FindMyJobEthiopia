<?php

namespace App\Services\Scrapers;

use App\Models\Job;
use App\Services\DuplicateDetectorService;
use App\Services\JobClassifierService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EthiojobsScraper extends BaseScraper
{
    protected string $source = 'ethiojobs';

    public function scrape(): int
    {
        $baseUrl = (string) ($this->jobSource?->feed_url ?: config('services.scrapers.ethiojobs.url', 'https://www.ethiojobs.net/jobs'));
        $savedCount = 0;

        for ($page = 1; $page <= 5; $page++) {
            try {
                $response = Http::timeout(30)
                    ->withHeaders([
                        'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                        'Accept' => 'text/html,application/xhtml+xml',
                    ])
                    ->get($baseUrl, ['page' => $page]);
            } catch (\Throwable $e) {
                Log::warning("Ethiojobs page {$page} request failed: " . $e->getMessage());
                break;
            }

            if (! $response->successful()) {
                Log::warning("Ethiojobs page {$page} returned status " . $response->status());
                break;
            }

            $html = $response->body();
            if (! preg_match('#<script id="__NEXT_DATA__"[^>]*>(.*?)</script>#s', $html, $match)) {
                break;
            }

            $nextData = json_decode($match[1], true);
            $items = $nextData['props']['pageProps']['jobs']['data'] ?? [];
            if (empty($items)) {
                break;
            }

            foreach ($items as $item) {
                $slug = trim((string) ($item['slug'] ?? ''));
                $title = trim((string) ($item['title'] ?? ''));
                if ($slug === '' || $title === '') {
                    continue;
                }

                $sourceUrl = 'https://www.ethiojobs.net/job/' . ltrim($slug, '/');
                $externalId = md5($sourceUrl);

                if (DuplicateDetectorService::exists($this->source, $externalId)) {
                    continue;
                }

                $orgName = trim((string) ($item['company']['name'] ?? 'Ethiopian Organization'));
                if ($orgName === '') {
                    $orgName = 'Ethiopian Organization';
                }

                $rawDesc = (string) ($item['description'] ?? '');
                $plainDesc = strip_tags($rawDesc);
                $state = trim((string) ($item['state'] ?? ''));
                $location = $state !== '' ? "{$state}, Ethiopia" : 'Ethiopia';

                $catalogNames = [];
                foreach ($item['catalogs'] ?? [] as $cat) {
                    if (isset($cat['name'])) {
                        $catalogNames[] = $cat['name'];
                    }
                }

                $organization = $this->resolveOrganization($orgName, 'Private');
                $categoryId = JobClassifierService::classify($title, $plainDesc, $catalogNames);

                $deadline = null;
                if (! empty($item['date_expiry'])) {
                    $ts = strtotime((string) $item['date_expiry']);
                    if ($ts !== false) {
                        $deadline = date('Y-m-d', $ts);
                    }
                }

                $postedAt = now()->toDateString();
                if (! empty($item['date_published'])) {
                    $ts = strtotime((string) $item['date_published']);
                    if ($ts !== false) {
                        $postedAt = date('Y-m-d', $ts);
                    }
                }

                $combinedText = $title . ' ' . $plainDesc;

                $job = Job::create([
                    'external_id' => $externalId,
                    'source' => $this->source,
                    'source_url' => $sourceUrl,
                    'title' => $title,
                    'organization_id' => $organization?->id,
                    'organization_name' => $orgName,
                    'category_id' => $categoryId,
                    'description' => $rawDesc !== '' ? $rawDesc : null,
                    'location' => $location,
                    'job_type' => 'Full-time',
                    'sector' => 'Private',
                    'qualification_required' => $this->extractQualification($combinedText),
                    'experience_required' => $this->extractExperience($combinedText),
                    'deadline' => $deadline,
                    'posted_at' => $postedAt,
                    'is_active' => true,
                    'is_verified' => true,
                ]);

                $this->notifySubscribers($job);
                $savedCount++;
            }
        }

        return $savedCount;
    }
}
