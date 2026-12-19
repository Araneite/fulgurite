<?php

namespace App\Policies;

use App\Enums\Ssh\SshHostTrustPermissions;
use App\Models\Project;
use App\Models\SshHostTrust;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class SshHostTrustPolicy
{
    public function __construct(private readonly PermissionChecker $permissions) {}

    public function viewAny(User $user, ?Project $project = null): bool
    {
        $permission = SshHostTrustPermissions::list->value;
        if ($project !== null) {
            return $this->permissions->allows($user, $permission, $project);
        }

        return $this->permissions->hasSystemPermission($user, $permission)
            || $this->permissions->authorizedProjectIds($user, $permission) !== [];
    }

    public function view(User $user, SshHostTrust $resource): bool
    {
        return $resource->project !== null
            && $this->permissions->allows($user, SshHostTrustPermissions::view->value, $resource->project);
    }

    public function approve(User $user, SshHostTrust $resource): bool
    {
        return $resource->project !== null
            && $resource->status === 'pending'
            && $this->permissions->allows($user, SshHostTrustPermissions::approve->value, $resource->project);
    }

    public function reject(User $user, SshHostTrust $resource): bool
    {
        return $resource->project !== null
            && $resource->status === 'pending'
            && $this->permissions->allows($user, SshHostTrustPermissions::reject->value, $resource->project);
    }
}
