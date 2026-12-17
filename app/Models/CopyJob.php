<?php

namespace App\Models;

use App\Traits\TracksResourceChanges;
use Database\Factories\CopyJobFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphOne;

#[Fillable([
    'name', 'description', 'dest_path', 'schedule_enabled',
    'notification_policy', 'retry_policy', 'repo_src_id',
    'host_id', 'repo_src_password_ref', 'repo_dest_password_ref', 
    'src_ssh_key_ref', 'dest_ssh_key_ref', 'src_sudo_password_ref', 'dest_sudo_password_ref',
])]
class CopyJob extends Model
{
    /** @use HasFactory<CopyJobFactory> */
    use HasFactory, TracksResourceChanges;
    
    protected $table = 'fg_copy_jobs';
    
    protected function casts(): array {
        return [
            'name'=> 'string',
            'description'=> 'string',
            'dest_path'=> 'string',
            'schedule_enabled'=> 'boolean',
            'notification_policy'=> 'json',
            'retry_policy'=> 'json',
            'repo_src_id'=> 'integer',
            'host_id'=> 'integer',
            'repo_src_password_ref'=> 'integer',
            'repo_dest_password_ref'=> 'integer',
            'src_ssh_key_ref'=> 'integer',
            'dest_ssh_key_ref'=> 'integer',
            'src_sudo_password_ref'=> 'integer',
            'dest_sudo_password_ref'=> 'integer',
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
        static::saving(function (self $copy): void {
            if ($copy->exists && $copy->isDirty(['repo_src_id', 'host_id'])) {
                $projectId = $copy->job()->withTrashed()->value('project_id');

                if ($projectId !== null) {
                    $copy->ensureResourcesBelongTo((int) $projectId);
                }
            }
        });
    }

    public function ensureResourcesBelongTo(int $projectId): void
    {
        if ($this->sourceRepo()->value('project_id') !== $projectId
            || $this->host()->value('project_id') !== $projectId) {
            throw new DomainException('The copy job, repository and destination host must belong to the same project.');
        }
    }

    public function sourceRepo(): BelongsTo {
        return $this->belongsTo(Repository::class, 'repo_src_id');
    }
    
    public function job(): MorphOne {
        return $this->morphOne(Job::class, 'jobable');
    }
    
    public function host(): BelongsTo {
        return $this->belongsTo(Host::class, 'host_id');
    }
    
    public function sourceRepoPasswordRef(): BelongsTo {
        return $this->belongsTo(SecretReference::class, 'repo_src_password_ref');
    }
    
    public function destinationRepoPasswordRef(): BelongsTo {
        return $this->belongsTo(SecretReference::class, 'repo_dest_password_ref');
    }
    
    public function sourceSshKeyRef(): BelongsTo {
        return $this->belongsTo(SshKey::class, 'src_ssh_key_ref');
    }
    
    public function destinationSshKeyRef(): BelongsTo {
        return $this->belongsTo(SshKey::class, 'dest_ssh_key_ref');
    }
    
    public function sourceSudoPasswordRef(): BelongsTo {
        return $this->belongsTo(SecretReference::class, 'src_sudo_password_ref');
    }
    
    public function destinationSudoPasswordRef(): BelongsTo {
        return $this->belongsTo(SecretReference::class, 'dest_sudo_password_ref');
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
