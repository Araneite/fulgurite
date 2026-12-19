<?php

namespace App\Policies;

use App\Enums\Job\JobRunPermissions;
use App\Models\JobRun;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class JobRunPolicy
{
    public function __construct(private readonly PermissionChecker $permissions) {}

    public function viewAny(User $user, ?Project $project = null): bool
    {
        $permission = JobRunPermissions::list->value;

        if ($project !== null) {
            return $this->permissions->allows($user, $permission, $project);
        }

        return $this->permissions->hasSystemPermission($user, $permission)
            || $this->permissions->authorizedProjectIds($user, $permission) !== [];
    }

    public function view(User $user, JobRun $record): bool
    {
        $project = $record->job?->project;

        return $project !== null && $this->permissions->allows($user, JobRunPermissions::view->value, $project);
    }
}
