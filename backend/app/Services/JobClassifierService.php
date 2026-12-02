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
        'computer-science' => ['software', 'developer', 'programmer', 'information technology', 'web developer', 'mobile', 'database', 'network admin', 'system admin', 'data analyst', 'cyber', 'cloud', 'devops', 'frontend', 'backend', 'fullstack', 'helpdesk', 'tech support'],
        'accounting-finance' => ['accountant', 'finance officer', 'financial', 'audit', 'budget', 'treasury', 'controller', 'bookkeeping', 'tax', 'revenue', 'grant management', 'finance manager', 'finance'],
        'public-health' => ['health officer', 'medical', 'doctor', 'physician', 'epidemiol', 'nutrition', 'pharmacist', 'clinical', 'hospital', 'HIV', 'malaria', 'disease', 'sanitation', 'public health', 'health educator', 'health'],
        'civil-engineering' => ['civil engineer', 'construction', 'architect', 'structural', 'infrastructure', 'road', 'bridge', 'surveyor', 'urban planner', 'site engineer', 'sanitary engineer', 'civil'],
        'business-administration' => ['business development', 'operations manager', 'administration', 'procurement officer', 'logistics', 'supply chain', 'office manager', 'admin assistant', 'executive assistant', 'business', 'management'],
        'economics' => ['economist', 'economic', 'research analyst', 'policy analyst', 'statistics', 'macroeconomic', 'microeconomic', 'livelihood'],
        'electrical-engineering' => ['electrical engineer', 'electronics', 'power engineer', 'energy', 'electromechanical', 'telecommunication engineer', 'telecom', 'electrical'],
        'agriculture' => ['agriculture', 'agronomist', 'agroforestry', 'farming', 'crop', 'livestock', 'veterinary', 'food security', 'irrigation', 'rural development', 'agri'],
        'education' => ['teacher', 'education officer', 'trainer', 'curriculum', 'school', 'training officer', 'learning', 'academic coordinator', 'education'],
        'law' => ['lawyer', 'legal officer', 'attorney', 'compliance officer', 'judicial', 'paralegal', 'advocate', 'legal counsel', 'legal'],
        'social-science' => ['social worker', 'community', 'humanitarian', 'gender officer', 'protection officer', 'monitoring', 'evaluation', 'sociology', 'psychosocial', 'case manager', 'livelihoods', 'social'],
        'nursing' => ['nurse', 'nursing', 'midwife', 'midwifery', 'neonatal', 'ward nurse'],
        'human-resources' => ['human resource', 'human resources', 'talent', 'recruitment', 'personnel', 'staffing'],
    ];

    /**
     * Acronyms that require case-sensitive whole-word matching.
     *
     * @var array<string, list<string>>
     */
    private static array $acronymMap = [
        'computer-science' => ['IT', 'ICT'],
        'public-health' => ['WASH'],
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
                    $score += 5;
                } elseif (stripos($bodyText, $keyword) !== false) {
                    $score += 1;
                }
            }
            foreach (self::$acronymMap[$slug] ?? [] as $acronym) {
                $pattern = '/\b' . preg_quote($acronym, '/') . '\b/';
                if (preg_match($pattern, $title)) {
                    $score += 5;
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
