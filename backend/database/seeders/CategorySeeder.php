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
                'keywords' => ['software', 'developer', 'programmer', 'IT', 'ICT', 'computer', 'web', 'mobile', 'app', 'database', 'network', 'system', 'data', 'cyber', 'cloud'],
                'icon' => '💻',
                'color' => '#3B82F6',
            ],
            [
                'name' => 'Accounting & Finance',
                'slug' => 'accounting-finance',
                'keywords' => ['accountant', 'finance', 'financial', 'audit', 'budget', 'treasury', 'controller', 'bookkeeping', 'tax', 'revenue'],
                'icon' => '💰',
                'color' => '#10B981',
            ],
            [
                'name' => 'Public Health',
                'slug' => 'public-health',
                'keywords' => ['health', 'medical', 'doctor', 'physician', 'epidemiology', 'nutrition', 'pharmacist', 'clinical', 'hospital', 'HIV', 'malaria'],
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
                'keywords' => ['business', 'management', 'administration', 'MBA', 'operations', 'strategy', 'HR', 'human resource', 'procurement', 'logistics'],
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
                'keywords' => ['agriculture', 'agronomist', 'farming', 'crop', 'livestock', 'veterinary', 'food security', 'irrigation', 'rural'],
                'icon' => '🌾',
                'color' => '#84CC16',
            ],
            [
                'name' => 'Education & Training',
                'slug' => 'education',
                'keywords' => ['teacher', 'education', 'trainer', 'curriculum', 'school', 'training', 'learning', 'academic', 'pedagogy'],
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
                'keywords' => ['social', 'community', 'humanitarian', 'gender', 'protection', 'MEAL', 'monitoring', 'evaluation', 'sociology', 'psychology'],
                'icon' => '🤝',
                'color' => '#F43F5E',
            ],
            [
                'name' => 'Nursing & Midwifery',
                'slug' => 'nursing',
                'keywords' => ['nurse', 'nursing', 'midwife', 'midwifery', 'maternal', 'ward', 'patient care'],
                'icon' => '🩺',
                'color' => '#06B6D4',
            ],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }
    }
}
