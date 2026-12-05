<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->index(['is_active', 'deadline'], 'idx_jobs_active_deadline');
            $table->index(['is_active', 'posted_at'], 'idx_jobs_active_posted');
            $table->index(['is_active', 'created_at'], 'idx_jobs_active_created');
            $table->index(['is_active', 'sector'], 'idx_jobs_active_sector');
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->index(['user_id', 'job_id', 'channel'], 'idx_notif_user_job_channel');
            $table->index(['user_id', 'sent_at'], 'idx_notif_user_sent');
        });

        Schema::table('saved_jobs', function (Blueprint $table) {
            $table->index(['applied_at', 'reminder_sent_at'], 'idx_saved_pending_reminder');
            $table->index(['user_id', 'created_at'], 'idx_saved_user_created');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index(['alert_frequency', 'notify_email', 'notify_telegram'], 'idx_users_alert_dispatch');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->index(['email', 'category_id'], 'idx_subs_email_cat');
            $table->index(['is_active', 'user_id'], 'idx_subs_guest_active');
        });
    }

    public function down(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropIndex('idx_jobs_active_deadline');
            $table->dropIndex('idx_jobs_active_posted');
            $table->dropIndex('idx_jobs_active_created');
            $table->dropIndex('idx_jobs_active_sector');
        });

        Schema::table('notification_logs', function (Blueprint $table) {
            $table->dropIndex('idx_notif_user_job_channel');
            $table->dropIndex('idx_notif_user_sent');
        });

        Schema::table('saved_jobs', function (Blueprint $table) {
            $table->dropIndex('idx_saved_pending_reminder');
            $table->dropIndex('idx_saved_user_created');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_alert_dispatch');
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropIndex('idx_subs_email_cat');
            $table->dropIndex('idx_subs_guest_active');
        });
    }
};
