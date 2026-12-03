<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShrawanozAuditPage extends Model
{
    protected $table = 'shrawanoz_audit_pages';

    protected $fillable = [
        'run_id',
        'url',
        'url_hash',
        'found_on_url',
        'is_crawled',
        'status_code',
        'final_url',
        'redirect_hops',
        'redirect_chain',
        'load_time_ms',
        'title',
        'title_count',
        'title_length',
        'meta_description',
        'description_length',
        'h1_text',
        'h1_count',
        'canonical_url',
        'meta_robots',
        'x_robots_tag',
        'has_meta_refresh',
        'word_count',
        'content_hash',
        'internal_links_count',
        'external_links_count',
        'issues_count',
        'error_message',
        'crawled_at',
    ];

    protected $casts = [
        'is_crawled' => 'boolean',
        'status_code' => 'integer',
        'redirect_hops' => 'integer',
        'redirect_chain' => 'array',
        'load_time_ms' => 'integer',
        'title_count' => 'integer',
        'title_length' => 'integer',
        'description_length' => 'integer',
        'h1_count' => 'integer',
        'has_meta_refresh' => 'boolean',
        'word_count' => 'integer',
        'internal_links_count' => 'integer',
        'external_links_count' => 'integer',
        'issues_count' => 'integer',
        'crawled_at' => 'datetime',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(ShrawanozAuditRun::class, 'run_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(ShrawanozAuditIssue::class, 'page_id');
    }
}
