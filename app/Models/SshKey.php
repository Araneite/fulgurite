<?php

namespace App\Models;

use App\Traits\TracksResourceChanges;
use Database\Factories\SshKeyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name', 'description',
    'public_key', 'checksum_public_key', 'private_key_ref',
])]
class SshKey extends Model
{
    /** @use HasFactory<SshKeyFactory> */
    use HasFactory, TracksResourceChanges;
    
    protected $table = 'fg_ssh_keys';
    
    protected function casts(): array {
        return [
            'name'=> 'string',
            'description'=> 'string',
            'public_key'=> 'string',
            'checksum_public_key'=> 'string',
            'private_key_ref'=> 'integer',
            'created_at'=> 'datetime',
            'updated_at'=> 'datetime',
            'deleted_at'=> 'datetime',
            'created_by'=> 'integer',
            'updated_by'=> 'integer',
            'deleted_by'=> 'integer',
        ];
    }
    
    public function privateKeyReference(): BelongsTo
    {
        return $this->belongsTo(SecretReference::class, 'private_key_ref');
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
