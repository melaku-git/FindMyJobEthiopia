<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('external_id', 255)->nullable();
            $table->string('source', 50);
            $table->string('source_url', 1000);
            $table->string('title', 500);
            $table->foreignId('organization_id')->nullable()->constrained('organizations')->nullOnDelete();
            $table->string('organization_name', 255);
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->longText('description')->nullable();
            $table->text('requirements')->nullable();
            $table->string('location', 255)->nullable();
            $table->enum('job_type', ['Full-time', 'Part-time', 'Contract', 'Internship', 'Volunteer'])->default('Full-time');
            $table->enum('sector', ['NGO', 'UN', 'Government', 'Private', 'International'])->nullable();
            $table->string('qualification_required', 100)->nullable();
            $table->string('experience_required', 100)->nullable();
            $table->string('salary', 100)->nullable();
            $table->date('deadline')->nullable();
            $table->date('posted_at')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('view_count')->default(0);
            $table->timestamps();

            $table->index('category_id', 'idx_category');
            $table->index('deadline', 'idx_deadline');
            $table->index(['source', 'external_id'], 'idx_source');
            $table->index('is_active', 'idx_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jobs');
    }
};
