<?php

namespace App\Policies;

use App\Enums\Job\JobPermissions;
use App\Enums\Job\JobSchedulePermissions as Permission;
use App\Models\Job;
use App\Models\JobSchedule;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class JobSchedulePolicy
{
    private const TIMING = ['frequency_type', 'run_days', 'run_hours', 'timezone', 'interval_minutes'];

    public function __construct(private readonly PermissionChecker $permissions) {}

    public function viewAny(User $user, ?Project $project = null): bool
    {
        $permission = Permission::list->value;
        return $this->permissions->allows($user, $permission, $project)
            || ($project === null && $this->permissions->authorizedProjectIds($user, $permission) !== []);
    }

    public function view(User $user, JobSchedule $schedule): bool
    {
        return $this->allows($user, $schedule, Permission::view);
    }

    public function create(User $user, Project $project, array $fields = []): bool
    {
        return array_diff(array_keys($fields), self::TIMING) === []
            && $this->permissions->allows($user, Permission::create->value, $project);
    }

    public function update(User $user, JobSchedule $schedule, array $fields = []): bool
    {
        return array_diff(array_keys($fields), self::TIMING) === []
            && $this->allows($user, $schedule, Permission::update)
            && (!$schedule->enabled || $this->permissions->allows($user, JobPermissions::enable->value, $schedule->project));
    }

    public function enable(User $user, JobSchedule $schedule): bool
    {
        return $this->allows($user, $schedule, Permission::enable);
    }

    public function disable(User $user, JobSchedule $schedule): bool
    {
        return $this->allows($user, $schedule, Permission::disable);
    }

    public function attachJob(User $user, JobSchedule $schedule, Job $job): bool
    {
        return $this->allows($user, $schedule, Permission::attachJob)
            && $this->canChangeLink($user, $schedule, $job)
            && (!$schedule->enabled || $user->can('enable', $job));
    }

    public function detachJob(User $user, JobSchedule $schedule, Job $job): bool
    {
        return $this->allows($user, $schedule, Permission::detachJob)
            && $this->canChangeLink($user, $schedule, $job)
            && $schedule->jobs()->whereKey($job->getKey())->exists();
    }

    private function canChangeLink(User $user, JobSchedule $schedule, Job $job): bool
    {
        return $job->exists && !$job->trashed() && $schedule->project_id === $job->project_id
            && $user->can('update', $job);
    }

    private function allows(User $user, JobSchedule $schedule, Permission $permission): bool
    {
        return $schedule->exists && !$schedule->trashed() && $schedule->project !== null
            && $this->permissions->allows($user, $permission->value, $schedule->project);
    }
}
