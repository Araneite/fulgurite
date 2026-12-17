<?php

namespace App\Models;

use App\Traits\TracksResourceChanges;
use Database\Factories\HostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


#[Fillable([
    'name', 'description', 'hostname', 'port',
    'user', 'restore_allowed_paths', 'restore_origin_enabled',
    'ssh_key_id', 'sudo_pass_ref', 'project_id',
])]
class Host extends Model
{
    /** @use HasFactory<HostFactory> */
    use HasFactory, TracksResourceChanges;
    
    protected $table = 'fg_hosts';
    
    protected function casts(): array {
        return [
            'name'=> 'string',
            'description'=> 'string',
            'hostname'=> 'string',
            'port'=> 'integer',
            'user'=> 'string',
            'restore_allowed_paths' => 'array',
            'restore_origin_enabled' => 'boolean',
            'ssh_key_id'=> 'integer',
            'sudo_pass_ref'=> 'integer',
            'project_id'=> 'integer',
            'created_at'=> 'datetime',
            'updated_at'=> 'datetime',
            'deleted_at'=> 'datetime',
            'created_by'=> 'integer',
            'updated_by'=> 'integer',
            'deleted_by'=> 'integer',
        ];
    }
    
    public function project(): BelongsTo {
        return $this->belongsTo(Project::class, 'project_id');
    }
    
    public function sshKey(): BelongsTo {
        return $this->belongsTo(SshKey::class, 'ssh_key_id');
    }
    
    public function sudoPasswordReference(): BelongsTo
    {
        return $this->belongsTo(SecretReference::class, 'sudo_pass_ref');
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
