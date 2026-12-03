<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 50)->unique();
            $table->string('base_url', 500);
            $table->string('feed_url', 1000)->nullable();
            $table->string('type', 30)->default('rss'); // scraper, rss, atom, json
            $table->string('scraper_class', 255)->nullable();
            $table->enum('default_sector', ['NGO', 'UN', 'Government', 'Private', 'International'])->default('Private');
            $table->string('default_location', 150)->default('Ethiopia');
            $table->json('json_config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_scraped_at')->nullable();
            $table->integer('last_scraped_count')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index('is_active', 'idx_job_sources_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_sources');
    }
};
