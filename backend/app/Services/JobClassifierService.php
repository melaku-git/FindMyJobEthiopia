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
        'computer-science' => ['software', 'developer', 'programmer', 'information technology', 'information systems', 'web developer', 'mobile', 'database', 'network admin', 'system admin', 'cyber', 'cloud', 'devops', 'frontend', 'backend', 'fullstack', 'helpdesk', 'tech support'],
        'software-engineering' => ['software engineer', 'software engineering', 'systems engineer', 'full stack engineer', 'backend engineer', 'frontend engineer', 'qa engineer'],
        'accounting-finance' => ['accountant', 'accounting', 'finance officer', 'financial', 'audit', 'auditor', 'budget', 'treasury', 'controller', 'bookkeeping', 'tax', 'revenue', 'grant management', 'finance manager', 'finance', 'ifrs', 'cpa'],
        'banking-insurance' => ['banking', 'bank', 'credit officer', 'loan officer', 'microfinance', 'insurance', 'underwriter', 'teller', 'branch manager', 'actuarial'],
        'public-health' => ['public health', 'epidemiol', 'sanitation', 'hygiene', 'malaria', 'HIV', 'disease', 'health educator', 'immunization', 'health program'],
        'medicine' => ['physician', 'medical doctor', 'general practitioner', 'surgeon', 'pediatrician', 'gynecologist', 'radiologist', 'dentist', 'clinical officer', 'health officer', 'hospital', 'medical'],
        'nursing' => ['nurse', 'nursing', 'midwife', 'midwifery', 'neonatal', 'ward nurse', 'anesthesia'],
        'pharmacy-laboratory' => ['pharmacist', 'pharmacy', 'druggist', 'medical laboratory', 'lab technologist', 'lab technician', 'dispensary'],
        'food-science-nutrition' => ['nutrition', 'nutritionist', 'food science', 'food technology', 'dietitian', 'food safety'],
        'civil-engineering' => ['civil engineer', 'civil engineering', 'structural', 'road', 'bridge', 'highway', 'geotechnical', 'surveyor', 'site engineer', 'sanitary engineer', 'civil'],
        'mechanical-engineering' => ['mechanical engineer', 'mechanical engineering', 'mechanical', 'hvac', 'maintenance engineer', 'automotive engineer', 'machinery', 'piping', 'welding'],
        'electrical-engineering' => ['electrical engineer', 'electrical engineering', 'electronics', 'power engineer', 'energy', 'electromechanical', 'telecommunication engineer', 'telecom', 'substation', 'electrical'],
        'chemical-engineering' => ['chemical engineer', 'chemical engineering', 'process engineer', 'petrochemical', 'polymer'],
        'industrial-engineering' => ['industrial engineer', 'industrial engineering', 'manufacturing', 'production manager', 'plant manager', 'kaizen', 'quality control'],
        'water-hydraulic-engineering' => ['hydraulic', 'water engineer', 'water resources', 'hydrology', 'hydrologist', 'borehole', 'water supply', 'dam'],
        'architecture-urban-planning' => ['architect', 'architecture', 'urban planner', 'urban planning', 'revit', 'interior designer'],
        'construction-management' => ['construction', 'quantity surveyor', 'contract administration', 'site supervisor', 'foreman', 'building'],
        'mining-geology' => ['mining', 'geology', 'geologist', 'mineral', 'hydrogeology', 'metallurgy', 'drilling'],
        'textile-garment' => ['textile', 'garment', 'apparel', 'fashion', 'leather', 'footwear'],
        'business-administration' => ['business administration', 'operations manager', 'administration', 'project manager', 'program manager', 'general manager', 'strategy', 'management'],
        'marketing-sales' => ['marketing', 'sales', 'business development', 'account executive', 'merchandising', 'digital marketing', 'brand manager', 'representative'],
        'logistics-supply-chain' => ['logistics', 'procurement', 'supply chain', 'warehouse', 'inventory', 'purchasing', 'fleet', 'customs', 'import export'],
        'economics' => ['economist', 'economics', 'economic', 'policy analyst', 'macroeconomic', 'microeconomic', 'livelihood'],
        'statistics-mathematics' => ['statistician', 'statistics', 'mathematics', 'data scientist', 'data analyst', 'biostatistics', 'econometrics'],
        'agriculture' => ['agriculture', 'agronomist', 'agronomy', 'agroforestry', 'farming', 'crop', 'horticulture', 'food security', 'irrigation', 'rural development', 'agri'],
        'veterinary-animal-science' => ['veterinary', 'veterinarian', 'animal science', 'livestock', 'dairy', 'poultry', 'animal health'],
        'environmental-science' => ['environmental', 'environment', 'climate change', 'forestry', 'natural resource', 'ecology', 'conservation', 'sustainability'],
        'education' => ['teacher', 'lecturer', 'instructor', 'education officer', 'trainer', 'curriculum', 'school', 'training officer', 'learning', 'academic coordinator', 'education'],
        'law' => ['lawyer', 'legal officer', 'attorney', 'compliance officer', 'judicial', 'paralegal', 'advocate', 'legal counsel', 'legal'],
        'social-science' => ['social worker', 'social science', 'community', 'humanitarian', 'gender officer', 'protection officer', 'monitoring', 'evaluation', 'sociology', 'psychosocial', 'case manager', 'livelihoods', 'social'],
        'public-administration' => ['public administration', 'political science', 'governance', 'international relations', 'public policy'],
        'media-communications' => ['journalist', 'journalism', 'media', 'communications', 'public relations', 'content writer', 'editor', 'graphic design'],
        'hospitality-tourism' => ['hotel', 'hospitality', 'tourism', 'chef', 'waiter', 'housekeeping', 'catering', 'restaurant'],
        'human-resources' => ['human resource', 'human resources', 'talent', 'recruitment', 'personnel', 'staffing', 'payroll'],
        'office-administration' => ['secretary', 'secretarial', 'office manager', 'admin assistant', 'executive assistant', 'clerk', 'data entry'],
        'customer-service' => ['customer service', 'customer care', 'call center', 'client support', 'receptionist'],
        'transport-aviation' => ['driver', 'driving', 'chauffeur', 'dispatcher', 'courier', 'pilot', 'aviation', 'transport'],
        'biomedical-sciences' => ['biomedical', 'biochemistry', 'microbiology', 'biotechnology', 'chemist'],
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
        'mechanical-engineering' => ['HVAC'],
        'construction-management' => ['COTM'],
        'media-communications' => ['PR'],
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
