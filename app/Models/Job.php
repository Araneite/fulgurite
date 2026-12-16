<?php

namespace App\Models;

use App\Enums\Jobs\JobJobableType;
use Database\Factories\JobFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'name', 'enabled', 'jobable_type', 'jobable_id',
    'created_by', 'updated_by', 'deleted_by', 
    'created_at', 'updated_at', 'deleted_at',
    'project_id', 'source_host_id', 'destination_host_id',
])]
class Job extends Model
{
    /** @use HasFactory<JobFactory> */
    use HasFactory;
    
    protected $table = 'fg_jobs';
    
    protected function casts(): array {
        return [
            'name'=> 'string',
            'enabled'=> 'boolean',
            'jobable_type'=> JobJobableType::values(),
            'jobable_id'=> 'integer',
            'created_by'=> 'integer',
            'updated_by'=> 'integer',
            'deleted_by'=> 'integer',
            'created_at'=> 'datetime',
            'updated_at'=> 'datetime',
            'deleted_at'=> 'datetime',
            'project_id'=> 'integer',
            'source_host_id'=> 'integer',
            'destination_host_id'=> 'integer',
        ];
    }
    
    public function project(): BelongsTo {
        return $this->belongsTo(Project::class);
    }
    
    public function sourceHost(): BelongsTo {
        return $this->belongsTo(Host::class, 'source_host_id');
    }
    
    public function destinationHost(): BelongsTo {
        return $this->belongsTo(Host::class, 'destination_host_id');
    }
    
    public function jobable(): MorphTo {
        return $this->morphTo();
    }
    
    // === Users stamps ===
    public function author(): BelongsTo {
        return $this->belongsTo(User::class, 'created_by');
    }
    
    public function updater():  BelongsTo {
        return $this->belongsTo(User::class, 'updated_by');
    }
    public function deleter(): BelongsTo {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
