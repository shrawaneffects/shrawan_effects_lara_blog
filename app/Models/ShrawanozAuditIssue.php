<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShrawanozAuditIssue extends Model
{
    protected $table = 'shrawanoz_audit_issues';

    protected $fillable = [
        'run_id',
        'page_id',
        'issue_key',
        'issue_label',
        'severity',
        'category',
        'page_url',
        'found_on_url',
        'status_code',
        'details',
        'recommendation',
    ];

    protected $casts = [
        'status_code' => 'integer',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(ShrawanozAuditRun::class, 'run_id');
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(ShrawanozAuditPage::class, 'page_id');
    }
}
