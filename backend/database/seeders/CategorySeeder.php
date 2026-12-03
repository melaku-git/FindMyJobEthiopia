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
                'name' => 'Accounting & Finance',
                'slug' => 'accounting-finance',
                'keywords' => ['accountant', 'accounting', 'finance', 'financial', 'audit', 'auditor', 'budget', 'treasury', 'controller', 'bookkeeping', 'tax', 'revenue', 'grant', 'cpa', 'ifrs'],
                'icon' => 'calculator',
                'color' => '#10B981',
            ],
            [
                'name' => 'Agriculture & Agronomy',
                'slug' => 'agriculture',
                'keywords' => ['agriculture', 'agronomy', 'agronomist', 'agroforestry', 'farming', 'crop', 'horticulture', 'soil', 'food security', 'irrigation', 'rural development', 'plant science'],
                'icon' => 'sprout',
                'color' => '#65A30D',
            ],
            [
                'name' => 'Architecture & Urban Planning',
                'slug' => 'architecture-urban-planning',
                'keywords' => ['architect', 'architecture', 'urban planning', 'urban planner', 'landscape', 'cad', 'revit', 'drafting', 'interior design'],
                'icon' => 'compass',
                'color' => '#D97706',
            ],
            [
                'name' => 'Banking & Insurance',
                'slug' => 'banking-insurance',
                'keywords' => ['bank', 'banking', 'credit', 'loan', 'microfinance', 'insurance', 'underwriter', 'teller', 'branch manager', 'risk officer', 'actuarial'],
                'icon' => 'landmark',
                'color' => '#059669',
            ],
            [
                'name' => 'Biomedical & Chemical Sciences',
                'slug' => 'biomedical-sciences',
                'keywords' => ['biology', 'biomedical', 'chemistry', 'chemist', 'biochemistry', 'microbiology', 'biotechnology', 'laboratory research'],
                'icon' => 'flask-conical',
                'color' => '#0D9488',
            ],
            [
                'name' => 'Business Administration & Management',
                'slug' => 'business-administration',
                'keywords' => ['business', 'business administration', 'management', 'mba', 'operations', 'strategy', 'project manager', 'program manager', 'general manager', 'entrepreneurship'],
                'icon' => 'briefcase',
                'color' => '#7C3AED',
            ],
            [
                'name' => 'Chemical Engineering',
                'slug' => 'chemical-engineering',
                'keywords' => ['chemical engineer', 'chemical engineering', 'process engineer', 'petrochemical', 'polymer', 'process plant', 'refinery'],
                'icon' => 'beaker',
                'color' => '#0891B2',
            ],
            [
                'name' => 'Civil Engineering',
                'slug' => 'civil-engineering',
                'keywords' => ['civil engineer', 'civil engineering', 'structural', 'road', 'bridge', 'highway', 'geotechnical', 'surveyor', 'site engineer', 'sanitary engineer'],
                'icon' => 'hard-hat',
                'color' => '#D97706',
            ],
            [
                'name' => 'Computer Science & IT',
                'slug' => 'computer-science',
                'keywords' => ['computer science', 'information technology', 'information systems', 'it', 'ict', 'developer', 'programmer', 'web', 'mobile', 'database', 'network', 'system admin', 'cyber', 'cloud', 'devops', 'helpdesk'],
                'icon' => 'laptop',
                'color' => '#2563EB',
            ],
            [
                'name' => 'Construction Technology & Management',
                'slug' => 'construction-management',
                'keywords' => ['construction', 'cotm', 'quantity surveyor', 'building', 'contractor', 'contract administration', 'foreman', 'site supervisor'],
                'icon' => 'building-2',
                'color' => '#B45309',
            ],
            [
                'name' => 'Customer Service & Call Center',
                'slug' => 'customer-service',
                'keywords' => ['customer service', 'customer care', 'call center', 'client support', 'front desk', 'receptionist', 'help desk'],
                'icon' => 'headphones',
                'color' => '#0284C7',
            ],
            [
                'name' => 'Economics',
                'slug' => 'economics',
                'keywords' => ['economist', 'economics', 'development economics', 'policy analyst', 'macroeconomic', 'microeconomic', 'livelihood', 'socioeconomic'],
                'icon' => 'trending-up',
                'color' => '#4F46E5',
            ],
            [
                'name' => 'Education & Training',
                'slug' => 'education',
                'keywords' => ['teacher', 'lecturer', 'instructor', 'education', 'trainer', 'curriculum', 'school', 'training', 'learning', 'academic', 'pedagogy'],
                'icon' => 'book-open',
                'color' => '#DB2777',
            ],
            [
                'name' => 'Electrical & Electronics Engineering',
                'slug' => 'electrical-engineering',
                'keywords' => ['electrical', 'electrical engineering', 'electronics', 'power', 'energy', 'electromechanical', 'telecommunication', 'telecom', 'substation', 'instrumentation'],
                'icon' => 'zap',
                'color' => '#EA580C',
            ],
            [
                'name' => 'Environmental Science & Natural Resources',
                'slug' => 'environmental-science',
                'keywords' => ['environment', 'environmental', 'climate', 'forestry', 'natural resource', 'ecology', 'conservation', 'waste management', 'sustainability'],
                'icon' => 'leaf',
                'color' => '#16A34A',
            ],
            [
                'name' => 'Food Science & Nutrition',
                'slug' => 'food-science-nutrition',
                'keywords' => ['food science', 'food technology', 'nutrition', 'nutritionist', 'dietitian', 'food safety', 'quality assurance food', 'beverage'],
                'icon' => 'apple',
                'color' => '#65A30D',
            ],
            [
                'name' => 'Hospitality, Tourism & Hotel Management',
                'slug' => 'hospitality-tourism',
                'keywords' => ['hotel', 'hospitality', 'tourism', 'tour', 'chef', 'cook', 'waiter', 'housekeeping', 'catering', 'restaurant', 'travel'],
                'icon' => 'utensils',
                'color' => '#E11D48',
            ],
            [
                'name' => 'Human Resources',
                'slug' => 'human-resources',
                'keywords' => ['human resource', 'human resources', 'hr', 'talent', 'recruitment', 'personnel', 'staffing', 'payroll', 'people operations'],
                'icon' => 'users',
                'color' => '#0284C7',
            ],
            [
                'name' => 'Industrial & Manufacturing Engineering',
                'slug' => 'industrial-engineering',
                'keywords' => ['industrial engineer', 'industrial engineering', 'manufacturing', 'production manager', 'plant manager', 'kaizen', 'quality control', 'lean'],
                'icon' => 'factory',
                'color' => '#475569',
            ],
            [
                'name' => 'Journalism, Media & Communications',
                'slug' => 'media-communications',
                'keywords' => ['journalism', 'journalist', 'media', 'communications', 'public relations', 'pr', 'content writer', 'editor', 'graphic design', 'video', 'digital media'],
                'icon' => 'megaphone',
                'color' => '#9333EA',
            ],
            [
                'name' => 'Law & Legal',
                'slug' => 'law',
                'keywords' => ['lawyer', 'legal', 'attorney', 'law', 'compliance', 'judicial', 'paralegal', 'advocate', 'counsel', 'contract specialist'],
                'icon' => 'scale',
                'color' => '#0F766E',
            ],
            [
                'name' => 'Logistics, Procurement & Supply Chain',
                'slug' => 'logistics-supply-chain',
                'keywords' => ['logistics', 'procurement', 'supply chain', 'warehouse', 'inventory', 'purchasing', 'fleet', 'customs', 'import export', 'distribution'],
                'icon' => 'truck',
                'color' => '#2563EB',
            ],
            [
                'name' => 'Marketing & Sales',
                'slug' => 'marketing-sales',
                'keywords' => ['marketing', 'sales', 'brand', 'business development', 'account executive', 'merchandising', 'retail', 'digital marketing', 'promotion'],
                'icon' => 'bar-chart-3',
                'color' => '#EA580C',
            ],
            [
                'name' => 'Mechanical Engineering',
                'slug' => 'mechanical-engineering',
                'keywords' => ['mechanical', 'mechanical engineer', 'mechanical engineering', 'hvac', 'maintenance engineer', 'automotive', 'machinery', 'piping', 'welding', 'thermal'],
                'icon' => 'cog',
                'color' => '#334155',
            ],
            [
                'name' => 'Medicine & Clinical Services',
                'slug' => 'medicine',
                'keywords' => ['medicine', 'physician', 'medical doctor', 'general practitioner', 'surgeon', 'pediatrician', 'gynecologist', 'radiology', 'dental', 'health officer'],
                'icon' => 'stethoscope',
                'color' => '#DC2626',
            ],
            [
                'name' => 'Mining & Geology',
                'slug' => 'mining-geology',
                'keywords' => ['mining', 'geology', 'geologist', 'mineral', 'exploration', 'hydrogeology', 'metallurgy', 'quarry', 'drilling'],
                'icon' => 'mountain',
                'color' => '#78716C',
            ],
            [
                'name' => 'Nursing & Midwifery',
                'slug' => 'nursing',
                'keywords' => ['nurse', 'nursing', 'midwife', 'midwifery', 'neonatal', 'ward nurse', 'anesthesia', 'scrub nurse'],
                'icon' => 'heart-pulse',
                'color' => '#0891B2',
            ],
            [
                'name' => 'Office Administration & Secretarial',
                'slug' => 'office-administration',
                'keywords' => ['secretary', 'secretarial', 'office manager', 'admin assistant', 'executive assistant', 'clerk', 'data entry', 'archivist'],
                'icon' => 'folder-kanban',
                'color' => '#64748B',
            ],
            [
                'name' => 'Pharmacy & Medical Laboratory',
                'slug' => 'pharmacy-laboratory',
                'keywords' => ['pharmacy', 'pharmacist', 'druggist', 'medical laboratory', 'lab technologist', 'lab technician', 'pharma', 'dispensary'],
                'icon' => 'pill',
                'color' => '#059669',
            ],
            [
                'name' => 'Public Administration & Political Science',
                'slug' => 'public-administration',
                'keywords' => ['public administration', 'political science', 'governance', 'international relations', 'diplomacy', 'public policy', 'local government'],
                'icon' => 'building',
                'color' => '#1D4ED8',
            ],
            [
                'name' => 'Public Health',
                'slug' => 'public-health',
                'keywords' => ['public health', 'epidemiology', 'epidemiologist', 'disease', 'malaria', 'hiv', 'wash', 'sanitation', 'hygiene', 'immunization', 'health program'],
                'icon' => 'shield-plus',
                'color' => '#E11D48',
            ],
            [
                'name' => 'Social Science & Humanitarian',
                'slug' => 'social-science',
                'keywords' => ['social work', 'social science', 'community', 'humanitarian', 'gender', 'protection', 'meal', 'monitoring', 'evaluation', 'sociology', 'psychology', 'case manager'],
                'icon' => 'hand-helping',
                'color' => '#F43F5E',
            ],
            [
                'name' => 'Software Engineering',
                'slug' => 'software-engineering',
                'keywords' => ['software engineering', 'software engineer', 'systems engineer', 'full stack engineer', 'backend engineer', 'frontend engineer', 'qa engineer'],
                'icon' => 'code-2',
                'color' => '#1D4ED8',
            ],
            [
                'name' => 'Statistics, Mathematics & Data Science',
                'slug' => 'statistics-mathematics',
                'keywords' => ['statistics', 'statistician', 'mathematics', 'applied mathematics', 'data science', 'data scientist', 'data analyst', 'biostatistics', 'econometrics'],
                'icon' => 'sigma',
                'color' => '#6366F1',
            ],
            [
                'name' => 'Textile & Garment Engineering',
                'slug' => 'textile-garment',
                'keywords' => ['textile', 'garment', 'apparel', 'fashion', 'merchandiser', 'sewing', 'leather', 'footwear'],
                'icon' => 'scissors',
                'color' => '#BE185D',
            ],
            [
                'name' => 'Transport, Driving & Aviation',
                'slug' => 'transport-aviation',
                'keywords' => ['driver', 'driving', 'chauffeur', 'transport', 'aviation', 'pilot', 'aircraft', 'dispatcher', 'courier', 'delivery'],
                'icon' => 'car',
                'color' => '#0F172A',
            ],
            [
                'name' => 'Veterinary Medicine & Animal Science',
                'slug' => 'veterinary-animal-science',
                'keywords' => ['veterinary', 'veterinarian', 'animal science', 'livestock', 'dairy', 'poultry', 'fisheries', 'animal health'],
                'icon' => 'paw-print',
                'color' => '#15803D',
            ],
            [
                'name' => 'Water & Hydraulic Engineering',
                'slug' => 'water-hydraulic-engineering',
                'keywords' => ['hydraulic', 'water engineering', 'water resources', 'hydrology', 'irrigation engineer', 'dam', 'borehole', 'water supply'],
                'icon' => 'droplets',
                'color' => '#0369A1',
            ],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }
    }
}
