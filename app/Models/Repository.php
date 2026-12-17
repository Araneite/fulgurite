<?php

namespace App\Models;

use App\Traits\TracksResourceChanges;
use Database\Factories\RepositoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'name', 'description', 'alert_hours',
    'enabled', 'notifications_enabled', 'notifications_policies',
    'project_id',
])]
class Repository extends Model
{
    /** @use HasFactory<RepositoryFactory> */
    use HasFactory, TracksResourceChanges;
    
    protected $table = 'fg_repos';
    
    protected function casts(): array {
        return [
            'name'=> 'string',
            'description'=> 'string',
            'alert_hours'=> 'integer',
            'enabled'=> 'boolean',
            'notifications_enabled'=> 'boolean',
            'notifications_policies'=> 'json',
            'created_by'=> 'integer',
            'updated_by'=> 'integer',
            'deleted_by'=> 'integer',
            'created_at'=> 'datetime',
            'updated_at'=> 'datetime',
            'deleted_at'=> 'datetime',
        ];
    }
    
    public function project(): BelongsTo {
        return $this->belongsTo(Project::class, 'project_id');
    }
    
    public function storageTargets(): MorphMany
    {
        return $this->morphMany(StorageTarget::class, 'owner')->withAttributes(['target_type' => 'repo_path']);
    }

    public function passwordReferences(): MorphMany
    {
        return $this->morphMany(SecretReference::class, 'owner')->withAttributes(['usage' => 'repo_password']);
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
