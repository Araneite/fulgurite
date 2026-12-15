<?php

namespace App\Models;

use Database\Factories\SshKeyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'id', 'name', 'description',
    'public_key', 'checksum_public_key', 'private_key_ref',
    'created_at', 'updated_at', 'deleted_at',
    'created_by', 'updated_by', 'deleted_by',
])]
class SshKey extends Model
{
    /** @use HasFactory<SshKeyFactory> */
    use HasFactory;
    
    protected $table = 'fg_ssh_keys';
    
    protected function casts(): array {
        return [
            'name'=> 'string',
            'description'=> 'string',
            'public_key'=> 'string',
            'checksum_public_key'=> 'string',
            'private_key_ref'=> 'string',
            'created_at'=> 'datetime',
            'updated_at'=> 'datetime',
            'deleted_at'=> 'datetime',
            'created_by'=> 'integer',
            'updated_by'=> 'integer',
            'deleted_by'=> 'integer',
        ];
    }
    
    // TODO : secret reference function
    
    // === Users stamps ===
    public function author(): BelongsTo {
        return $this->belongsTo(User::class, 'created_by');;
    }
    
    public function updater(): BelongsTo {
        return $this->belongsTo(User::class, 'updated_by');;
    }
    
    public function deleter(): BelongsTo {
        return $this->belongsTo(User::class, 'deleted_by');;
    }
}
