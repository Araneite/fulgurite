<?php

namespace App\Models;

use Database\Factories\BackupJobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name', 'description', 'source_paths',
    'tags', 'excludes', 'remote_repo_path',
    'hostname_override', 'retention_enabled', 'retention_override_json',
    'schedule_enabled', 'notification_policy', 'retry_policy', 'retention_policy_id',
    'created_at', 'updated_at', 'deleted_at',
    'created_by', 'updated_by', 'deleted_by'
])]
class BackupJob extends Model
{
    /** @use HasFactory<BackupJobFactory> */
    use HasFactory;
    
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
    
    public function retentionPolicy(): BelongsTo {
        // TODO : Relation when RetentionPolicy Model exist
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
