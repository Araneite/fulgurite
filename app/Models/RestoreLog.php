<?php

namespace App\Models;

use App\Enums\Log\RestoreLogDestinationTypes;
use App\Enums\Log\RestoreLogOverwritePolicy;
use App\Enums\Log\RestoreLogStatus;
use App\Enums\Log\RestoreLogTypes;
use Database\Factories\RestoreLogFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'type', 'status', 'reason', 
    'snapshot_id', 'snapshot_host', 'snapshot_path',
    'target_path', 'destination_type', 
    'requested_path', 'requested_paths_json',
    'overwrite_policy', 'include_deleted', 'files_restored',
    'bytes_restored', 'exit_code', 'error_code', 'error_message', 
    'started_at', 'finished_at', 'repo_id', 'restored_by', 'host_id',
    'project_id'
])]
class RestoreLog extends Model
{
    /** @use HasFactory<RestoreLogFactory> */
    use HasFactory;
    
    protected $table = 'fg_restore_logs';
    public $timestamps = false;
    
    protected function casts(): array {
        return [
            'type'=> RestoreLogTypes::class,
            'status'=> RestoreLogStatus::class,
            'reason'=> 'string',
            'snapshot_id'=> 'string',
            'snapshot_host'=> 'string',
            'snapshot_path'=> 'string',
            'target_path'=> 'string',
            'destination_type'=> RestoreLogDestinationTypes::class,
            'requested_path'=> 'string',
            'requested_paths_json'=> 'array',
            'overwrite_policy'=> RestoreLogOverwritePolicy::class,
            'include_deleted'=> 'boolean',
            'files_restored'=> 'integer',
            'bytes_restored'=> 'integer',
            'exit_code'=> 'integer',
            'error_code'=> 'string',
            'error_message'=> 'string',
            'started_at'=> 'datetime',
            'finished_at'=> 'datetime',
            'repo_id'=> 'integer',
            'restored_by'=> 'integer',
            'host_id'=> 'integer',
            'project_id'=> 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $restore): void {
            if ($restore->destination_type === RestoreLogDestinationTypes::remote && $restore->host_id === null) {
                throw new DomainException('A remote restore requires a destination host.');
            }
        });
    }

    public function repository(): BelongsTo {
        return $this->belongsTo(Repository::class, 'repo_id')->withTrashed();
    }
    
    public function host(): BelongsTo {
        return $this->belongsTo(Host::class, 'host_id')->withTrashed();
    }
    
    public function project(): BelongsTo {
        return $this->belongsTo(Project::class, 'project_id');
    }
    
    public function restorer(): BelongsTo {
        return $this->belongsTo(User::class, 'restored_by');
    }
}
