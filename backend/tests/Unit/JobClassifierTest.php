<?php

namespace Tests\Unit;

use App\Models\Category;
use App\Services\DuplicateDetectorService;
use App\Services\JobClassifierService;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobClassifierTest extends TestCase
{
    use RefreshDatabase;

    public function test_classifier_matches_computer_science_jobs(): void
    {
        $this->seed(CategorySeeder::class);

        $categoryId = JobClassifierService::classify(
            'Senior Laravel & React Software Developer',
            'Build scalable web applications and cloud APIs.'
        );

        $expected = Category::where('slug', 'computer-science')->firstOrFail();
        $this->assertSame($expected->id, $categoryId);
    }

    public function test_classifier_matches_public_health_jobs(): void
    {
        $this->seed(CategorySeeder::class);

        $categoryId = JobClassifierService::classify(
            'Epidemiology & Nutrition Advisor',
            'Support clinical hospital teams on malaria and public health response.'
        );

        $expected = Category::where('slug', 'public-health')->firstOrFail();
        $this->assertSame($expected->id, $categoryId);
    }

    public function test_classifier_matches_mechanical_engineering_jobs(): void
    {
        $this->seed(CategorySeeder::class);

        $categoryId = JobClassifierService::classify(
            'Senior Mechanical Engineer',
            'Maintain HVAC, piping, and industrial machinery systems.'
        );

        $expected = Category::where('slug', 'mechanical-engineering')->firstOrFail();
        $this->assertSame($expected->id, $categoryId);
    }

    public function test_duplicate_detector_returns_false_when_not_present(): void
    {
        $this->assertFalse(DuplicateDetectorService::exists('reliefweb', '999999'));
    }
}
