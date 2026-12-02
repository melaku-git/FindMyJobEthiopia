<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Computer Science & IT',
                'slug' => 'computer-science',
                'keywords' => ['software', 'developer', 'programmer', 'information technology', 'ICT', 'web', 'mobile', 'database', 'network', 'system admin', 'data ', 'cyber', 'cloud', 'devops', 'frontend', 'backend'],
                'icon' => '💻',
                'color' => '#3B82F6',
            ],
            [
                'name' => 'Accounting & Finance',
                'slug' => 'accounting-finance',
                'keywords' => ['accountant', 'finance', 'financial', 'audit', 'budget', 'treasury', 'controller', 'bookkeeping', 'tax', 'revenue', 'grant'],
                'icon' => '💰',
                'color' => '#10B981',
            ],
            [
                'name' => 'Public Health',
                'slug' => 'public-health',
                'keywords' => ['health', 'medical', 'doctor', 'physician', 'epidemiol', 'nutrition', 'pharmacist', 'clinical', 'hospital', 'HIV', 'malaria', 'disease', 'sanitation', 'wash'],
                'icon' => '🏥',
                'color' => '#EF4444',
            ],
            [
                'name' => 'Civil Engineering',
                'slug' => 'civil-engineering',
                'keywords' => ['civil', 'construction', 'architect', 'structural', 'infrastructure', 'road', 'bridge', 'surveyor', 'urban', 'planning'],
                'icon' => '🏗️',
                'color' => '#F59E0B',
            ],
            [
                'name' => 'Business Administration',
                'slug' => 'business-administration',
                'keywords' => ['business', 'management', 'administration', 'MBA', 'operations', 'strategy', 'procurement', 'logistics', 'supply chain'],
                'icon' => '📊',
                'color' => '#8B5CF6',
            ],
            [
                'name' => 'Economics',
                'slug' => 'economics',
                'keywords' => ['economist', 'economics', 'research', 'policy', 'statistics', 'analyst', 'macroeconomic', 'microeconomic'],
                'icon' => '📈',
                'color' => '#6366F1',
            ],
            [
                'name' => 'Electrical Engineering',
                'slug' => 'electrical-engineering',
                'keywords' => ['electrical', 'electronics', 'power', 'energy', 'electromechanical', 'telecommunication', 'telecom'],
                'icon' => '⚡',
                'color' => '#F97316',
            ],
            [
                'name' => 'Agriculture',
                'slug' => 'agriculture',
                'keywords' => ['agriculture', 'agronomist', 'agroforestry', 'farming', 'crop', 'livestock', 'veterinary', 'food security', 'irrigation', 'rural'],
                'icon' => '🌾',
                'color' => '#84CC16',
            ],
            [
                'name' => 'Education & Training',
                'slug' => 'education',
                'keywords' => ['teacher', 'education', 'trainer', 'curriculum', 'school', 'training', 'learning', 'academic'],
                'icon' => '📚',
                'color' => '#EC4899',
            ],
            [
                'name' => 'Law & Legal',
                'slug' => 'law',
                'keywords' => ['lawyer', 'legal', 'attorney', 'law', 'compliance', 'judicial', 'paralegal', 'advocate'],
                'icon' => '⚖️',
                'color' => '#14B8A6',
            ],
            [
                'name' => 'Social Science & Humanitarian',
                'slug' => 'social-science',
                'keywords' => ['social', 'community', 'humanitarian', 'gender', 'protection', 'MEAL', 'monitoring', 'evaluation', 'sociology', 'psychology', 'livelihoods'],
                'icon' => '🤝',
                'color' => '#F43F5E',
            ],
            [
                'name' => 'Nursing & Midwifery',
                'slug' => 'nursing',
                'keywords' => ['nurse', 'nursing', 'midwife', 'midwifery', 'neonatal', 'ward'],
                'icon' => '🩺',
                'color' => '#06B6D4',
            ],
            [
                'name' => 'Human Resources',
                'slug' => 'human-resources',
                'keywords' => ['human resource', 'human resources', 'talent', 'recruitment', 'personnel', 'staffing'],
                'icon' => '👥',
                'color' => '#0EA5E9',
            ],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }
    }
}
