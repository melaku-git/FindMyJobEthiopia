<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'base_url',
        'feed_url',
        'type',
        'scraper_class',
        'default_sector',
        'default_location',
        'json_config',
        'is_active',
        'last_scraped_at',
        'last_scraped_count',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'json_config' => 'array',
            'is_active' => 'boolean',
            'last_scraped_at' => 'datetime',
            'last_scraped_count' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class, 'source', 'slug');
    }
}
