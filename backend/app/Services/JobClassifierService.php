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
        'computer-science' => ['software', 'developer', 'programmer', 'IT', 'ICT', 'computer', 'web', 'mobile', 'app', 'database', 'network', 'system', 'data', 'cyber', 'cloud'],
        'accounting-finance' => ['accountant', 'finance', 'financial', 'audit', 'budget', 'treasury', 'controller', 'bookkeeping', 'tax', 'revenue'],
        'public-health' => ['health', 'medical', 'doctor', 'physician', 'epidemiology', 'nutrition', 'pharmacist', 'clinical', 'hospital', 'HIV', 'malaria'],
        'civil-engineering' => ['civil', 'construction', 'architect', 'structural', 'infrastructure', 'road', 'bridge', 'surveyor', 'urban', 'planning'],
        'business-administration' => ['business', 'management', 'administration', 'MBA', 'operations', 'strategy', 'HR', 'human resource', 'procurement', 'logistics'],
        'economics' => ['economist', 'economics', 'research', 'policy', 'statistics', 'analyst', 'macroeconomic', 'microeconomic'],
        'electrical-engineering' => ['electrical', 'electronics', 'power', 'energy', 'electromechanical', 'telecommunication', 'telecom'],
        'agriculture' => ['agriculture', 'agronomist', 'farming', 'crop', 'livestock', 'veterinary', 'food security', 'irrigation', 'rural'],
        'education' => ['teacher', 'education', 'trainer', 'curriculum', 'school', 'training', 'learning', 'academic', 'pedagogy'],
        'law' => ['lawyer', 'legal', 'attorney', 'law', 'compliance', 'judicial', 'paralegal', 'advocate'],
        'social-science' => ['social', 'community', 'humanitarian', 'gender', 'protection', 'MEAL', 'monitoring', 'evaluation', 'sociology', 'psychology'],
        'nursing' => ['nurse', 'nursing', 'midwife', 'midwifery', 'maternal', 'patient care'],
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

        $bodyText = $body . $extraText;
        $scores = [];

        foreach (self::$keywordMap as $slug => $keywords) {
            $score = 0;
            foreach ($keywords as $keyword) {
                // Title match counts more than body match
                if (stripos($title, $keyword) !== false) {
                    $score += 3;
                } elseif (stripos($bodyText, $keyword) !== false) {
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

        $category = Category::where('slug', $topSlug)->first();

        return $category?->id;
    }
}
