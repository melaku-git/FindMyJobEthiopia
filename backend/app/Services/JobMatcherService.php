<?php

namespace App\Services;

use App\Models\Job;
use App\Models\Subscription;
use App\Models\User;

class JobMatcherService
{
    private const QUALIFICATION_RANKS = [
        'certificate' => 1,
        'diploma' => 2,
        "bachelor's degree" => 3,
        "master's degree" => 4,
        'phd' => 5,
    ];

    private const EXPERIENCE_RANKS = [
        'fresh graduate' => 1,
        '0–2 years' => 2,
        '0-2 years' => 2,
        '2–5 years' => 3,
        '2-5 years' => 3,
        '5+ years' => 4,
    ];

    public static function matchesUser(Job $job, User $user): bool
    {
        if (! self::matchesDepartments($job, $user->allDepartments())) {
            return false;
        }

        if (! self::matchesQualification($job->qualification_required, $user->qualification)) {
            return false;
        }

        if (! self::matchesExperience($job->experience_required, $user->experience_level)) {
            return false;
        }

        if (! self::matchesLocation($job->location, $user->preferred_location)) {
            return false;
        }

        return true;
    }

    public static function matchesSubscription(Job $job, Subscription $subscription): bool
    {
        if ($subscription->category_id !== null && $job->category_id !== $subscription->category_id) {
            return false;
        }

        return self::matchesQualification($job->qualification_required, $subscription->qualification);
    }

    /**
     * @param  list<string>  $departments
     */
    public static function matchesDepartments(Job $job, array $departments): bool
    {
        if ($departments === []) {
            return true;
        }

        $categoryName = $job->category?->name;
        $categorySlug = $job->category?->slug;

        foreach ($departments as $dept) {
            if ($categoryName && strcasecmp($dept, $categoryName) === 0) {
                return true;
            }
            if ($categorySlug && strcasecmp($dept, $categorySlug) === 0) {
                return true;
            }
            if (stripos($job->title, $dept) !== false || stripos((string) $job->description, $dept) !== false) {
                return true;
            }
        }

        return false;
    }

    public static function matchesQualification(?string $jobQualification, ?string $userQualification): bool
    {
        if (! $jobQualification || ! $userQualification) {
            return true;
        }

        $jobRank = self::QUALIFICATION_RANKS[strtolower(trim($jobQualification))] ?? null;
        $userRank = self::QUALIFICATION_RANKS[strtolower(trim($userQualification))] ?? null;

        if ($jobRank === null || $userRank === null) {
            return true;
        }

        return $userRank >= $jobRank;
    }

    public static function matchesExperience(?string $jobExperience, ?string $userExperience): bool
    {
        if (! $jobExperience || ! $userExperience) {
            return true;
        }

        $jobRank = self::EXPERIENCE_RANKS[strtolower(trim($jobExperience))] ?? null;
        $userRank = self::EXPERIENCE_RANKS[strtolower(trim($userExperience))] ?? null;

        if ($jobRank === null || $userRank === null) {
            return true;
        }

        // Allow up to one level above user's current level so candidates don't miss nearby roles
        return ($userRank + 1) >= $jobRank;
    }

    public static function matchesLocation(?string $jobLocation, ?string $preferredLocation): bool
    {
        $pref = trim((string) $preferredLocation);
        $loc = trim((string) $jobLocation);

        if ($pref === '' || strcasecmp($pref, 'Ethiopia') === 0 || strcasecmp($pref, 'Any') === 0) {
            return true;
        }

        if ($loc === '' || strcasecmp($loc, 'Ethiopia') === 0 || stripos($loc, 'Remote') !== false) {
            return true;
        }

        return stripos($loc, $pref) !== false || stripos($pref, $loc) !== false;
    }
}
