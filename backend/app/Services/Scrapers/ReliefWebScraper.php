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
        $savedCount = 0;
        $offset = 0;
        $limit = 50;
        $apiUrl = (string) config('services.scrapers.reliefweb.url', 'https://api.reliefweb.int/v1/jobs');
        $appname = (string) config('services.scrapers.reliefweb.appname', 'findmyjob-ethiopia');

        do {
            try {
                $response = Http::timeout(20)->get($apiUrl, [
                    'appname' => $appname,
                    'filter[operator]' => 'AND',
                    'filter[conditions][0][field]' => 'country.name',
                    'filter[conditions][0][value]' => 'Ethiopia',
                    'fields[include][]' => ['title', 'body', 'source', 'date', 'url', 'city', 'type', 'experience', 'career_categories'],
                    'sort[]' => 'date.created:desc',
                    'limit' => $limit,
                    'offset' => $offset,
                ]);
            } catch (\Throwable $e) {
                Log::warning('ReliefWeb scrape request failed: ' . $e->getMessage());
                break;
            }

            if (! $response->successful()) {
                Log::warning('ReliefWeb API returned status ' . $response->status());
                break;
            }

            $data = $response->json();
            $items = $data['data'] ?? [];

            if (empty($items)) {
                break;
            }

            foreach ($items as $item) {
                $fields = $item['fields'] ?? [];
                $externalId = (string) ($item['id'] ?? '');

                if ($externalId === '' || DuplicateDetectorService::exists($this->source, $externalId)) {
                    continue;
                }

                $title = $fields['title'] ?? 'Untitled';
                $body = $fields['body'] ?? '';
                $orgName = $fields['source'][0]['name'] ?? 'Unknown Organization';
                $organization = $this->resolveOrganization($orgName, 'NGO');

                $categoryId = JobClassifierService::classify(
                    $title,
                    $body,
                    $fields['career_categories'] ?? []
                );

                $location = $fields['city'][0]['name'] ?? 'Ethiopia';
                if ($location !== 'Ethiopia' && stripos($location, 'Ethiopia') === false) {
                    $location .= ', Ethiopia';
                }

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
                ]);

                $this->notifySubscribers($job);
                $savedCount++;
            }

            $offset += $limit;
            $total = $data['totalCount'] ?? 0;
        } while ($offset < $total && $offset < 500);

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
