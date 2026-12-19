<?php

namespace App\Policies;

use App\Enums\Log\RestoreLogPermissions;
use App\Models\RestoreLog;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class RestoreLogPolicy
{
    public function __construct(private readonly PermissionChecker $permissions) {}

    public function viewAny(User $user, ?Project $project = null): bool
    {
        $permission = RestoreLogPermissions::list->value;

        if ($project !== null) {
            return $this->permissions->allows($user, $permission, $project);
        }

        return $this->permissions->hasSystemPermission($user, $permission)
            || $this->permissions->authorizedProjectIds($user, $permission) !== [];
    }

    public function view(User $user, RestoreLog $record): bool
    {
        $project = $record->project;

        return $project !== null && $this->permissions->allows($user, RestoreLogPermissions::view->value, $project);
    }
}
