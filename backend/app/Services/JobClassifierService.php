<?php

namespace App\Services;

use App\Models\Category;

class JobClassifierService
{
    /**
     * Keyword map: category slug => keywords to search in title/description.
     *
     * @var array<string, list<string>>
     */
    private static array $keywordMap = [
        'computer-science' => ['software', 'developer', 'programmer', 'information technology', 'ICT', 'web', 'mobile', 'database', 'network', 'system admin', 'data ', 'cyber', 'cloud', 'devops', 'frontend', 'backend'],
        'accounting-finance' => ['accountant', 'finance', 'financial', 'audit', 'budget', 'treasury', 'controller', 'bookkeeping', 'tax', 'revenue', 'grant'],
        'public-health' => ['health', 'medical', 'doctor', 'physician', 'epidemiol', 'nutrition', 'pharmacist', 'clinical', 'hospital', 'HIV', 'malaria', 'disease', 'sanitation', 'wash'],
        'civil-engineering' => ['civil', 'construction', 'architect', 'structural', 'infrastructure', 'road', 'bridge', 'surveyor', 'urban', 'planning'],
        'business-administration' => ['business', 'management', 'administration', 'MBA', 'operations', 'strategy', 'procurement', 'logistics', 'supply chain'],
        'economics' => ['economist', 'economics', 'research', 'policy', 'statistics', 'analyst', 'macroeconomic', 'microeconomic'],
        'electrical-engineering' => ['electrical', 'electronics', 'power', 'energy', 'electromechanical', 'telecommunication', 'telecom'],
        'agriculture' => ['agriculture', 'agronomist', 'agroforestry', 'farming', 'crop', 'livestock', 'veterinary', 'food security', 'irrigation', 'rural'],
        'education' => ['teacher', 'education', 'trainer', 'curriculum', 'school', 'training', 'learning', 'academic'],
        'law' => ['lawyer', 'legal', 'attorney', 'law', 'compliance', 'judicial', 'paralegal', 'advocate'],
        'social-science' => ['social', 'community', 'humanitarian', 'gender', 'protection', 'MEAL', 'monitoring', 'evaluation', 'sociology', 'psychology', 'livelihoods'],
        'nursing' => ['nurse', 'nursing', 'midwife', 'midwifery', 'neonatal', 'ward'],
        'human-resources' => ['human resource', 'human resources', 'talent', 'recruitment', 'personnel', 'staffing'],
    ];

    /**
     * Acronyms that require case-sensitive whole-word matching.
     *
     * @var array<string, list<string>>
     */
    private static array $acronymMap = [
        'computer-science' => ['IT', 'ICT'],
        'human-resources' => ['HR'],
        'social-science' => ['MEAL'],
    ];

    public static function classify(string $title, string $body = '', array $careerCategories = []): ?int
    {
        $extraText = '';
        foreach ($careerCategories as $cat) {
            if (is_array($cat) && isset($cat['name'])) {
                $extraText .= ' ' . $cat['name'];
            } elseif (is_string($cat)) {
                $extraText .= ' ' . $cat;
            }
        }

        $bodyText = strip_tags($body) . $extraText;
        $scores = [];

        foreach (self::$keywordMap as $slug => $keywords) {
            $score = 0;
            foreach ($keywords as $keyword) {
                if (stripos($title, $keyword) !== false) {
                    $score += 3;
                } elseif (stripos($bodyText, $keyword) !== false) {
                    $score += 1;
                }
            }
            foreach (self::$acronymMap[$slug] ?? [] as $acronym) {
                $pattern = '/\b' . preg_quote($acronym, '/') . '\b/';
                if (preg_match($pattern, $title)) {
                    $score += 3;
                } elseif (preg_match($pattern, $bodyText)) {
                    $score += 1;
                }
            }
            if ($score > 0) {
                $scores[$slug] = $score;
            }
        }

        if (empty($scores)) {
            return null;
        }

        arsort($scores);
        $topSlug = array_key_first($scores);

        return Category::where('slug', $topSlug)->value('id');
    }
}
