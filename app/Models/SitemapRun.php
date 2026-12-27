<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SitemapRun extends Model
{
    use HasFactory;

    protected $table = 'sitemap_generator_runs';

    protected $fillable = [
        'target_url',
        'domain',
        'mode',
        'status',
        'max_links',
        'split_limit',
        'include_types',
        'options',
        'total_discovered',
        'total_crawled',
        'total_indexable',
        'total_excluded',
        'type_counts',
        'excluded_summary',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'max_links' => 'integer',
        'split_limit' => 'integer',
        'include_types' => 'array',
        'options' => 'array',
        'total_discovered' => 'integer',
        'total_crawled' => 'integer',
        'total_indexable' => 'integer',
        'total_excluded' => 'integer',
        'type_counts' => 'array',
        'excluded_summary' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(SitemapItem::class, 'run_id');
    }
}
