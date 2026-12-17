<?php

namespace App\Models;

use App\Enums\Job\JobRunStatus;
use App\Enums\Job\JobRunTriggerTypes;
use Database\Factories\JobRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'trigger_type', 'status', 'scheduled_for',
    'started_at', 'completed_at', 'attempts',
    'exit_code', 'summary', 'details_json',
    'job_id', 'created_at', 'schedule_id',
    'snapshot_repo_id', 'snapshot_id' 
])]
class JobRun extends Model
{
    /** @use HasFactory<JobRunFactory> */
    use HasFactory;
    
    protected $table = 'fg_job_runs';
    public $timestamps = false;
    
    protected function casts(): array {
        return [
            'trigger_type'=> JobRunTriggerTypes::class,
            'status'=> JobRunStatus::class,
            'scheduled_for'=> 'datetime',
            'started_at'=> 'datetime',
            'completed_at'=> 'datetime',
            'attempts'=> 'integer',
            'exit_code'=> 'string',
            'summary'=> 'string',
            'details'=> 'json',
            'job_id'=> 'integer',
            'created_at'=> 'datetime',
            'schedule_id'=> 'integer',
            'snapshot_repo_id'=> 'integer',
            'snapshot_id'=> 'string',
        ];
    }
    
    public function job(): BelongsTo {
        return $this->belongsTo(Job::class, 'job_id');
    }
    
    public function schedule(): BelongsTo {
        // TODO: Relation when Schedule model is ready
    }
    
    public function snapshotRepo(): BelongsTo {
        // TODO: Relation when SnapshotRepo model is ready
    }
}
