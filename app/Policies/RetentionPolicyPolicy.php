<?php

namespace App\Policies;

use App\Enums\Retention\RetentionPermissions;
use App\Models\RetentionPolicy;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class RetentionPolicyPolicy
{
    public function __construct(private readonly PermissionChecker $permissions) {}

    public function viewAny(User $user, ?Project $project = null): bool
    {
        $permission = RetentionPermissions::list->value;

        if ($project !== null) {
            return $this->permissions->allows($user, $permission, $project);
        }

        return $this->permissions->hasSystemPermission($user, $permission)
            || $this->permissions->authorizedProjectIds($user, $permission) !== [];
    }

    public function view(User $user, RetentionPolicy $policy, ?Project $consumer = null): bool
    {
        if ($policy->trashed()) {
            return false;
        }

        $permission = RetentionPermissions::view->value;

        if ($policy->is_system && $policy->project_id === null) {
            return $this->permissions->hasSystemPermission($user, $permission)
                || ($consumer !== null && $policy->is_active && $this->permissions->allows($user, $permission, $consumer));
        }

        return !$policy->is_system && $policy->project !== null
            && ($consumer === null || $consumer->is($policy->project))
            && $this->permissions->allows($user, $permission, $policy->project);
    }

    public function create(User $user, ?Project $project = null): bool
    {
        return $this->permissions->allows($user, RetentionPermissions::create->value, $project);
    }

    public function update(User $user, RetentionPolicy $policy, array $changes = []): bool
    {
        if ($policy->trashed() || array_diff(array_keys($changes), [
            'name', 'description', 'keep_last', 'keep_daily', 'keep_weekly', 'keep_monthly',
            'keep_yearly', 'prune', 'is_active',
        ]) !== []) {
            return false;
        }

        $permission = RetentionPermissions::update->value;
        if ($policy->is_system) {
            return $policy->project_id === null && $this->permissions->hasSystemPermission($user, $permission);
        }

        return $policy->project !== null && $this->permissions->allows($user, $permission, $policy->project);
    }

    public function useInJob(User $user, RetentionPolicy $policy, Project $consumer): bool
    {
        return $policy->isUsableByProject($consumer->getKey())
            && $this->permissions->allows($user, RetentionPermissions::useInJob->value, $consumer);
    }

    public function overrideInJob(User $user, Project $consumer): bool
    {
        return $this->permissions->allows($user, RetentionPermissions::overrideInJob->value, $consumer);
    }
}
