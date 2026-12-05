<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Job extends Model
{
    use HasFactory;

    protected $table = 'jobs';

    protected $fillable = [
        'external_id',
        'source',
        'source_url',
        'title',
        'organization_id',
        'organization_name',
        'category_id',
        'description',
        'requirements',
        'location',
        'job_type',
        'sector',
        'qualification_required',
        'experience_required',
        'salary',
        'deadline',
        'posted_at',
        'is_verified',
        'is_active',
        'view_count',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date:Y-m-d',
            'posted_at' => 'date:Y-m-d',
            'is_verified' => 'boolean',
            'is_active' => 'boolean',
            'view_count' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function jobSource(): BelongsTo
    {
        return $this->belongsTo(JobSource::class, 'source', 'slug');
    }

    public function savedByUsers(): HasMany
    {
        return $this->hasMany(SavedJob::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    /**
     * Scope query to active vacancies whose application deadline is still open (1-day grace).
     */
    public function scopeActiveOpen(Builder $query): Builder
    {
        $cutoff = now()->subDays(1)->toDateString();

        return $query->where('is_active', true)
            ->where(function (Builder $q) use ($cutoff) {
                $q->whereNull('deadline')->orWhere('deadline', '>=', $cutoff);
            });
    }
}
