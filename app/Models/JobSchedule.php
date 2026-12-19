<?php

namespace App\Models;

use App\Enums\Job\JobScheduleFrequencyTypes;
use InvalidArgumentException;
use App\Traits\TracksResourceChanges;
use Database\Factories\JobScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'frequency_type', 'run_days', 'run_hours',
    'next_run_at', 'last_run_at',
    'project_id', 'enabled', 'timezone', 'interval_minutes',
])]
class JobSchedule extends Model
{
    /** @use HasFactory<JobScheduleFactory> */
    use HasFactory, TracksResourceChanges;
    
    protected $table = 'fg_job_schedules';
    protected $attributes = ['enabled' => false];
    
    protected function casts(): array {
        return [
            'frequency_type'=> JobScheduleFrequencyTypes::class,
            'run_days'=> 'array',
            'run_hours'=> 'array',
            'next_run_at'=> 'datetime',
            'last_run_at'=> 'datetime',
            'created_at'=> 'datetime',
            'updated_at'=> 'datetime',
            'deleted_at'=> 'datetime',
            'project_id'=> 'integer',
            'enabled'=> 'boolean',
            'timezone'=> 'string',
            'interval_minutes'=> 'integer',
            'created_by'=> 'integer',
            'updated_by'=> 'integer',
            'deleted_by'=> 'integer',
        ];
    }
    
    public function project(): BelongsTo {
        return $this->belongsTo(Project::class, 'project_id');
    }
    
    public function jobs(): BelongsToMany {
        return $this->belongsToMany(Job::class, 'fg_job_schedule_jobs', 'schedule_id', 'job_id')
            ->withPivot('project_id');
    }
    
    public function enabledJobsForExecution(): BelongsToMany
    {
        return $this->jobs()
            ->where('fg_jobs.enabled', true)
            ->whereExists(fn ($query) => $query->selectRaw('1')->from('fg_job_schedules')
                ->whereColumn('fg_job_schedules.id', 'fg_job_schedule_jobs.schedule_id')
                ->where('fg_job_schedules.enabled', true)
                ->whereNull('fg_job_schedules.deleted_at'));
    }

    public function attachJob(Job $job): void
    {
        if (!$this->exists || !$job->exists || $job->project_id !== $this->project_id) {
            throw new InvalidArgumentException('The schedule and job must belong to the same project.');
        }

        $this->jobs()->syncWithoutDetaching([$job->getKey() => ['project_id' => $this->project_id]]);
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
