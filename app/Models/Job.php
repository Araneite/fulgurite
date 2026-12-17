<?php

namespace App\Models;

use App\Traits\TracksResourceChanges;
use Database\Factories\JobFactory;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'name', 'enabled', 'jobable_type', 'jobable_id',
    'project_id', 'source_host_id', 'destination_repo_id',
])]
class Job extends Model
{
    /** @use HasFactory<JobFactory> */
    use HasFactory, TracksResourceChanges;
    
    protected $table = 'fg_jobs';
    
    protected function casts(): array {
        return [
            'name'=> 'string',
            'enabled'=> 'boolean',
            'jobable_type'=> 'string',
            'jobable_id'=> 'integer',
            'created_by'=> 'integer',
            'updated_by'=> 'integer',
            'deleted_by'=> 'integer',
            'created_at'=> 'datetime',
            'updated_at'=> 'datetime',
            'deleted_at'=> 'datetime',
            'project_id'=> 'integer',
            'source_host_id'=> 'integer',
            'destination_repo_id'=> 'integer',
        ];
    }
    
    protected static function booted(): void
    {
        static::saving(function (self $job): void {
            if ($job->exists && !$job->isDirty(['project_id', 'source_host_id', 'destination_repo_id', 'jobable_id', 'jobable_type'])) {
                return;
            }

            if (!in_array($job->jobable_type, ['backup', 'copy'], true)) {
                return;
            }

            $configuration = $job->jobable()->first();

            if ($job->project_id === null || $configuration === null) {
                throw new DomainException('The job requires a project and a matching configuration.');
            }

            if ($configuration instanceof BackupJob) {
                if ($job->source_host_id === null || $job->destination_repo_id === null) {
                    throw new DomainException('A backup job requires a source host and a destination repository.');
                }

                $configuration->ensureRetentionPolicyAppliesTo($job->project_id);
            }

            if ($configuration instanceof CopyJob) {
                $configuration->ensureResourcesBelongTo($job->project_id);
            }
        });
    }

    public function project(): BelongsTo {
        return $this->belongsTo(Project::class);
    }
    
    public function sourceHost(): BelongsTo {
        return $this->belongsTo(Host::class, 'source_host_id');
    }
    
    public function destinationRepository(): BelongsTo {
        return $this->belongsTo(Repository::class, 'destination_repo_id');
    }
    
    public function schedules(): BelongsToMany
    {
        return $this->belongsToMany(JobSchedule::class, 'fg_job_schedule_jobs', 'job_id', 'schedule_id')
            ->withPivot('project_id');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(JobRun::class);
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
