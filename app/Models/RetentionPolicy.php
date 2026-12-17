<?php

namespace App\Models;

use App\Traits\TracksResourceChanges;
use Database\Factories\RetentionPolicyFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name', 'description', 'keep_last',
    'keep_daily', 'keep_weekly', 'keep_monthly',
    'keep_yearly', 'prune', 'is_active', 'is_system', 
    'project_id',
])]
class RetentionPolicy extends Model
{
    /** @use HasFactory<RetentionPolicyFactory> */
    use HasFactory, TracksResourceChanges;
    
    protected $table = 'fg_retention_policies';
    
    protected function casts(): array {
        return [
            'name'=> 'string',
            'description'=> 'string',
            'keep_last'=> 'integer',
            'keep_daily'=> 'integer',
            'keep_weekly'=> 'integer',
            'keep_monthly'=> 'integer',
            'keep_yearly'=> 'integer',
            'prune'=> 'boolean',
            'is_active'=> 'boolean',
            'is_system'=> 'boolean',
            'created_at'=> 'datetime',
            'updated_at'=> 'datetime',
            'deleted_at'=> 'datetime',
            'created_by'=> 'integer',
            'updated_by'=> 'integer',
            'deleted_by'=> 'integer',
            'project_id'=> 'integer',
        ];
    }
    
    protected static function booted(): void
    {
        static::saving(function (self $policy): void {
            if ((bool) $policy->is_system !== ($policy->project_id === null)) {
                throw new DomainException('System retention policies must be global and all other policies must belong to a project.');
            }
        });
    }

    public function isUsableByProject(int $projectId): bool
    {
        return !$this->trashed() && $this->is_active && (
            ($this->is_system && $this->project_id === null)
            || (!$this->is_system && $this->project_id === $projectId)
        );
    }

    public function project(): BelongsTo {
        return $this->belongsTo(Project::class, 'project_id');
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
