<?php

namespace App\Services\Scrapers;

use App\Jobs\SendJobNotificationJob;
use App\Models\Job;
use App\Models\JobSource;
use App\Models\Organization;
use App\Services\DuplicateDetectorService;
use App\Services\JobClassifierService;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

abstract class BaseScraper
{
    protected string $source = '';

    protected ?JobSource $jobSource = null;

    protected bool $suppressPerJobNotifications = false;

    protected const VALID_SECTORS = ['NGO', 'UN', 'Government', 'Private', 'International'];

    protected const ETHIOPIAN_CITIES = [
        'Addis Ababa',
        'Bahir Dar',
        'Hawassa',
        'Dire Dawa',
        'Mekelle',
        'Jimma',
        'Adama',
        'Gondar',
        'Jigjiga',
        'Dessie',
        'Bishoftu',
        'Shashamane',
        'Harar',
        'Assosa',
        'Semera',
        'Gambela',
        'Arba Minch',
        'Wolaita Sodo',
        'Hosanna',
        'Debre Birhan',
        'Debre Markos',
        'Nekemte',
        'Kombolcha',
    ];

    abstract public function scrape(): int;

    public function setJobSource(?JobSource $jobSource): static
    {
        $this->jobSource = $jobSource;
        if ($jobSource && $jobSource->slug !== '') {
            $this->source = $jobSource->slug;
        }

        return $this;
    }

    public function suppressNotifications(bool $suppress = true): static
    {
        $this->suppressPerJobNotifications = $suppress;

        return $this;
    }

    protected function httpClient(int $timeout = 25, array $headers = []): PendingRequest
    {
        return Http::timeout($timeout)->withHeaders(array_merge([
            'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
            'Accept-Language' => 'en-US,en;q=0.9',
        ], $headers));
    }

    /**
     * Fetch multiple URLs concurrently in polite batches.
     *
     * @param  list<string>  $urls
     * @return array<string, string> Map of URL => HTML body for successful responses
     */
    protected function fetchUrlsConcurrently(array $urls, int $timeout = 10, int $batchSize = 10): array
    {
        $results = [];
        $uniqueUrls = array_values(array_unique(array_filter($urls)));

        foreach (array_chunk($uniqueUrls, $batchSize) as $chunk) {
            $responses = Http::pool(function (Pool $pool) use ($chunk, $timeout) {
                $requests = [];
                foreach ($chunk as $url) {
                    $requests[] = $pool->as($url)
                        ->timeout($timeout)
                        ->withHeaders([
                            'User-Agent' => 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36',
                            'Accept' => 'text/html,application/xhtml+xml',
                            'Accept-Language' => 'en-US,en;q=0.9',
                        ])
                        ->get($url);
                }

                return $requests;
            });

            foreach ($responses as $url => $response) {
                if ($response instanceof Response && $response->successful()) {
                    $results[(string) $url] = $response->body();
                }
            }
        }

        return $results;
    }

    protected function saveJob(array $data): ?Job
    {
        $source = trim((string) ($data['source'] ?? $this->source));
        $title = trim(html_entity_decode((string) ($data['title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $sourceUrl = trim((string) ($data['source_url'] ?? ''));

        if ($source === '' || $title === '' || $sourceUrl === '') {
            return null;
        }

        $externalId = trim((string) ($data['external_id'] ?? ''));
        if ($externalId === '') {
            $externalId = md5($sourceUrl);
        }

        if (DuplicateDetectorService::exists($source, $externalId)) {
            return null;
        }

        $sector = $this->mapSector(
            $data['sector'] ?? null,
            $this->jobSource?->default_sector ?? 'Private'
        );

        $orgName = trim(html_entity_decode((string) ($data['organization_name'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($orgName === '') {
            $orgName = 'Ethiopian Organization';
        }
        $orgName = Str::limit($orgName, 255, '');

        $organization = $this->resolveOrganization($orgName, $sector, $data['organization_website'] ?? null);

        $rawDesc = $data['description'] ?? null;
        $plainDesc = $rawDesc ? strip_tags((string) $rawDesc) : '';
        $combinedText = $title . ' ' . $plainDesc;

        $categoryId = $data['category_id']
            ?? JobClassifierService::classify($title, $plainDesc, $data['categories'] ?? []);

        $location = trim((string) ($data['location'] ?? ''));
        if ($location === '') {
            $location = $this->extractCityFromText(
                $combinedText,
                $this->jobSource?->default_location ?? 'Ethiopia'
            );
        }

        $job = Job::create([
            'external_id' => Str::limit($externalId, 255, ''),
            'source' => Str::limit($source, 50, ''),
            'source_url' => Str::limit($sourceUrl, 1000, ''),
            'title' => Str::limit($title, 500, ''),
            'organization_id' => $organization?->id,
            'organization_name' => $orgName,
            'category_id' => $categoryId,
            'description' => $rawDesc !== '' ? $rawDesc : null,
            'requirements' => $data['requirements'] ?? null,
            'location' => Str::limit($location, 255, ''),
            'job_type' => $this->mapJobType($data['job_type'] ?? null),
            'sector' => $sector,
            'qualification_required' => $data['qualification_required'] ?? $this->extractQualification($combinedText),
            'experience_required' => $data['experience_required'] ?? $this->extractExperience($combinedText),
            'salary' => isset($data['salary']) ? Str::limit((string) $data['salary'], 100, '') : null,
            'deadline' => $data['deadline'] ?? null,
            'posted_at' => $data['posted_at'] ?? now()->toDateString(),
            'is_active' => true,
            'is_verified' => $data['is_verified'] ?? true,
        ]);

        $this->notifySubscribers($job);

        return $job;
    }

    protected function resolveOrganization(string $name, string $type = 'NGO', ?string $website = null): ?Organization
    {
        $cleanName = trim($name);
        if ($cleanName === '') {
            return null;
        }

        $slug = Str::slug($cleanName);
        if ($slug === '') {
            $slug = 'org-' . md5($cleanName);
        }

        return Organization::firstOrCreate(
            ['slug' => Str::limit($slug, 255, '')],
            [
                'name' => Str::limit($cleanName, 255, ''),
                'type' => $this->mapSector($type, 'NGO'),
                'website' => $website ? Str::limit($website, 255, '') : null,
            ]
        );
    }

    protected function extractQualification(string $text): ?string
    {
        $patterns = [
            'PhD' => '/\b(phd|doctorate|doctoral)\b/i',
            "Master's Degree" => '/\b(master\'?s|msc|ma|mba|mph)\b/i',
            "Bachelor's Degree" => '/\b(bachelor\'?s|bsc|ba|b\.sc|undergraduate|degree)\b/i',
            'Diploma' => '/\b(diploma|associate degree|tvet)\b/i',
            'Certificate' => '/\b(certificate|certification)\b/i',
        ];

        foreach ($patterns as $label => $regex) {
            if (preg_match($regex, $text)) {
                return $label;
            }
        }

        return null;
    }

    protected function extractExperience(string $text): ?string
    {
        if (preg_match('/\b(fresh graduate|no experience|0\s*[-–to]+\s*1\s*year|entry[\s-]level)\b/i', $text)) {
            return 'Fresh Graduate';
        }
        if (preg_match('/\b([5-9]|1[0-9])\+?\s*(?:years?|yrs?)\b/i', $text)) {
            return '5+ years';
        }
        if (preg_match('/\b([2-4])\s*[-–to]*\s*([3-5])?\s*(?:years?|yrs?)\b/i', $text)) {
            return '2–5 years';
        }
        if (preg_match('/\b([0-2])\s*[-–to]*\s*([1-2])?\s*(?:years?|yrs?)\b/i', $text)) {
            return '0–2 years';
        }

        return null;
    }

    protected function extractDeadlineFromText(string $text): ?string
    {
        $patterns = [
            '/(?:closing\s+date(?:\s+will\s+be\s+on)?|application\s+deadline|deadline(?:\s+date)?|apply\s+(?:before|by)|closing\s+on)\s*[:\-–]?\s*(?:[A-Za-z]+,\s*)?(\d{1,2}\s+[A-Za-z]+\s+\d{4}|[A-Za-z]+\s+\d{1,2},?\s+\d{4}|\d{4}-\d{2}-\d{2}|\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4})/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $match)) {
                $parsed = $this->parseDate($match[1]);
                if ($parsed !== null) {
                    return $parsed;
                }
            }
        }

        return null;
    }

    protected function parseDate(?string $value): ?string
    {
        $clean = trim((string) $value);
        if ($clean === '') {
            return null;
        }

        $ts = strtotime($clean);
        if ($ts === false) {
            return null;
        }

        return date('Y-m-d', $ts);
    }

    protected function parseRelativeDate(string $text): ?string
    {
        $lower = strtolower($text);

        if (str_contains($lower, 'today') || str_contains($lower, 'just now') || preg_match('/\b\d+\s*(minute|hour)s?\s*ago\b/i', $lower)) {
            return now()->toDateString();
        }
        if (str_contains($lower, 'yesterday')) {
            return now()->subDay()->toDateString();
        }
        if (preg_match('/(\d+)\s+days?\s+ago/i', $lower, $m)) {
            return now()->subDays((int) $m[1])->toDateString();
        }
        if (preg_match('/(\d+)\s+weeks?\s+ago/i', $lower, $m)) {
            return now()->subWeeks((int) $m[1])->toDateString();
        }

        return null;
    }

    protected function extractCityFromText(string $text, string $default = 'Ethiopia'): string
    {
        foreach (self::ETHIOPIAN_CITIES as $city) {
            if (preg_match('/\b' . preg_quote($city, '/') . '\b/i', $text)) {
                return "{$city}, Ethiopia";
            }
        }

        return $default;
    }

    protected function mapJobType(?string $type): string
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
        if (str_contains($lower, 'consult') || str_contains($lower, 'contract') || str_contains($lower, 'temporary')) {
            return 'Contract';
        }
        if (str_contains($lower, 'part')) {
            return 'Part-time';
        }

        return 'Full-time';
    }

    protected function mapSector(?string $sector, string $default = 'Private'): string
    {
        if ($sector) {
            foreach (self::VALID_SECTORS as $valid) {
                if (strcasecmp(trim($sector), $valid) === 0) {
                    return $valid;
                }
            }
        }

        return in_array($default, self::VALID_SECTORS, true) ? $default : 'Private';
    }

    protected function extractJsonLdJobPosting(string $html): ?array
    {
        if (! preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $matches)) {
            return null;
        }

        foreach ($matches[1] as $rawJson) {
            $decoded = json_decode(trim($rawJson), true);
            if (! is_array($decoded)) {
                continue;
            }

            $candidates = isset($decoded['@graph']) && is_array($decoded['@graph'])
                ? $decoded['@graph']
                : (isset($decoded[0]) ? $decoded : [$decoded]);

            foreach ($candidates as $node) {
                if (! is_array($node)) {
                    continue;
                }
                $type = $node['@type'] ?? '';
                if ($type === 'JobPosting' || (is_array($type) && in_array('JobPosting', $type, true))) {
                    return $node;
                }
            }
        }

        return null;
    }

    protected function notifySubscribers(Job $job): void
    {
        if ($this->suppressPerJobNotifications) {
            return;
        }

        SendJobNotificationJob::dispatch($job->id);
    }
}
