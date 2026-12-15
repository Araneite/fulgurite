<?php

namespace App\Models;

use App\Enums\Secrets\SecretRefProvider;
use App\Enums\Secrets\SecretRefUsage;
use Database\Factories\SecretReferenceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'usage', 'provider', 'path_ref',
    'owner_type', 'owner_id',
    'created_at', 'updated_at', 'deleted_at',
    'created_by', 'updated_by', 'deleted_by',
])]
class SecretReference extends Model
{
    /** @use HasFactory<SecretReferenceFactory> */
    use HasFactory;
    
    protected $table = 'fg_secret_refs';
    
    protected function casts(): array {
        return [
            'usage'=> SecretRefUsage::class,
            'provider'=> SecretRefProvider::class,
            'path_ref'=> 'string',
            'owner_type'=> 'string',
            'owner_id'=> 'integer',
            'created_at'=> 'datetime',
            'updated_at'=> 'datetime',
            'deleted_at'=> 'datetime',
            'created_by'=> 'integer',
            'updated_by'=> 'integer',
            'deleted_by'=> 'integer',
        ];
    }
    
    public function owner(): MorphTo {
        return $this->morphTo();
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
