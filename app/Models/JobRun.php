<?php

namespace App\Models;

use App\Enums\Job\JobRunStatus;
use App\Enums\Job\JobRunTriggerTypes;
use Database\Factories\JobRunFactory;
use DomainException;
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
    public const UPDATED_AT = null;
    
    protected function casts(): array {
        return [
            'trigger_type'=> JobRunTriggerTypes::class,
            'status'=> JobRunStatus::class,
            'scheduled_for'=> 'datetime',
            'started_at'=> 'datetime',
            'completed_at'=> 'datetime',
            'attempts'=> 'integer',
            'exit_code'=> 'integer',
            'summary'=> 'string',
            'details_json'=> 'array',
            'job_id'=> 'integer',
            'created_at'=> 'datetime',
            'schedule_id'=> 'integer',
            'snapshot_repo_id'=> 'integer',
            'snapshot_id'=> 'string',
        ];
    }
    
    protected static function booted(): void
    {
        static::saving(function (self $run): void {
            if ($run->schedule_id !== null && (!$run->exists || $run->isDirty(['schedule_id', 'job_id']))) {
                $attached = $run->getConnection()->table('fg_job_schedule_jobs')
                    ->where('schedule_id', $run->schedule_id)->where('job_id', $run->job_id)->exists();

                if (!$attached) {
                    throw new DomainException('The schedule must be attached to the job.');
                }
            }

            if ($run->snapshot_repo_id !== null && (!$run->exists || $run->isDirty(['snapshot_repo_id', 'job_id']))) {
                if ($run->job()->value('project_id') !== $run->snapshotRepo()->value('project_id')) {
                    throw new DomainException('The snapshot repository must belong to the job project.');
                }
            }
        });
    }

    public function job(): BelongsTo {
        return $this->belongsTo(Job::class, 'job_id')->withTrashed();
    }
    
    public function schedule(): BelongsTo {
        return $this->belongsTo(JobSchedule::class, 'schedule_id')->withTrashed();
    }
    
    public function snapshotRepo(): BelongsTo {
        return $this->belongsTo(Repository::class, 'snapshot_repo_id')->withTrashed();
    }
}
