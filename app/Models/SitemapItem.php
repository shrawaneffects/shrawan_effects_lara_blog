<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SitemapItem extends Model
{
    use HasFactory;

    protected $table = 'sitemap_generator_items';

    protected $fillable = [
        'run_id',
        'url',
        'url_hash',
        'entity_type',
        'found_on_url',
        'is_crawled',
        'is_indexable',
        'exclude_reason',
        'status_code',
        'title',
        'canonical_url',
        'lastmod',
        'content_type',
        'priority',
        'changefreq',
        'images',
        'videos',
    ];

    protected $casts = [
        'is_crawled' => 'boolean',
        'is_indexable' => 'boolean',
        'status_code' => 'integer',
        'images' => 'array',
        'videos' => 'array',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(SitemapRun::class, 'run_id');
    }
}
