<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShrawanozAuditRun extends Model
{
    protected $table = 'shrawanoz_audit_runs';

    protected $fillable = [
        'target_url',
        'domain',
        'status',
        'max_pages',
        'health_score',
        'total_discovered',
        'total_crawled',
        'total_errors',
        'total_warnings',
        'total_notices',
        'total_issues',
        'avg_load_time_ms',
        'issue_summary',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'max_pages' => 'integer',
        'health_score' => 'integer',
        'total_discovered' => 'integer',
        'total_crawled' => 'integer',
        'total_errors' => 'integer',
        'total_warnings' => 'integer',
        'total_notices' => 'integer',
        'total_issues' => 'integer',
        'avg_load_time_ms' => 'integer',
        'issue_summary' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function pages(): HasMany
    {
        return $this->hasMany(ShrawanozAuditPage::class, 'run_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(ShrawanozAuditIssue::class, 'run_id');
    }
}
