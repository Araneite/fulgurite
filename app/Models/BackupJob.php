<?php

namespace App\Models;

use App\Traits\TracksResourceChanges;
use Database\Factories\BackupJobFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[Fillable([
    'name', 'description', 'source_paths',
    'tags', 'excludes', 'remote_repo_path',
    'hostname_override', 'retention_enabled', 'retention_override_json',
    'schedule_enabled', 'notification_policy', 'retry_policy', 'retention_policy_id',
])]
class BackupJob extends Model
{
    /** @use HasFactory<BackupJobFactory> */
    use HasFactory, TracksResourceChanges;
    
    protected $table = 'fg_backup_jobs';
    
    protected function casts(): array {
        return [
            'name' => 'string',
            'description' => 'string',
            'source_paths' => 'array',
            'tags' => 'array',
            'excludes' => 'array',
            'remote_repo_path'=> 'string',
            'hostname_override'=> 'string',
            'retention_enabled'=> 'boolean',
            'retention_override_json'=> 'json',
            'schedule_enabled'=> 'boolean',
            'notification_policy'=> 'json',
            'retry_policy'=> 'json',
            'retention_policy_id'=> 'integer',
            'created_at'=> 'datetime',
            'updated_at'=> 'datetime',
            'deleted_at'=> 'datetime',
            'created_by'=> 'integer',
            'updated_by'=> 'integer',
            'deleted_by'=> 'integer',
        ];
    }
    
    protected static function booted(): void
    {
        static::saving(function (self $backup): void {
            if ($backup->exists && $backup->isDirty('retention_policy_id') && $backup->retention_policy_id !== null) {
                $projectId = $backup->job()->value('project_id');

                if ($projectId !== null) {
                    $backup->ensureRetentionPolicyAppliesTo((int) $projectId);
                }
            }
        });
    }

    public function ensureRetentionPolicyAppliesTo(int $projectId): void
    {
        if ($this->retention_policy_id !== null && !$this->retentionPolicy()->first()?->isUsableByProject($projectId)) {
            throw new DomainException('The retention policy is unavailable for this project.');
        }
    }

    public function retentionPolicy(): BelongsTo {
        return $this->belongsTo(RetentionPolicy::class, 'retention_policy_id');
    }
    
    public function job(): MorphOne
    {
        return $this->morphOne(Job::class, 'jobable');
    }

    // === Users stamps ===
    public function author(): BelongsTo {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    public function updater(): BelongsTo {
        return $this->belongsTo(User::class, 'updated_by');
    }
    
    public function deleter(): BelongsTo {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
