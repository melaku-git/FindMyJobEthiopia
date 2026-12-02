<?php

namespace App\Services\Scrapers;

use App\Jobs\SendJobNotificationJob;
use App\Models\Job;
use App\Models\Organization;
use Illuminate\Support\Str;

abstract class BaseScraper
{
    protected string $source = '';

    abstract public function scrape(): int;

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
            ['slug' => $slug],
            [
                'name' => Str::limit($cleanName, 255, ''),
                'type' => $type,
                'website' => $website,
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

    protected function notifySubscribers(Job $job): void
    {
        SendJobNotificationJob::dispatch($job->id);
    }
}
