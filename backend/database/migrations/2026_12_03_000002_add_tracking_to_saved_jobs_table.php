<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saved_jobs', function (Blueprint $table) {
            $table->timestamp('applied_at')->nullable()->after('job_id');
            $table->timestamp('reminder_sent_at')->nullable()->after('applied_at');
        });
    }

    public function down(): void
    {
        Schema::table('saved_jobs', function (Blueprint $table) {
            $table->dropColumn(['applied_at', 'reminder_sent_at']);
        });
    }
};
