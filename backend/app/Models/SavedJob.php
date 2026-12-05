<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SavedJob extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'job_id',
        'applied_at',
        'reminder_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'applied_at' => 'datetime',
            'reminder_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    /**
     * Saved jobs nearing their deadline (within 2 days) that are unapplied and unreminded.
     */
    public function scopePendingReminder(Builder $query): Builder
    {
        $today = now()->toDateString();
        $windowEnd = now()->addDays(2)->toDateString();

        return $query->whereNull('applied_at')
            ->whereNull('reminder_sent_at')
            ->whereHas('job', function (Builder $q) use ($today, $windowEnd) {
                $q->where('is_active', true)
                    ->whereNotNull('deadline')
                    ->whereBetween('deadline', [$today, $windowEnd]);
            });
    }
}
