<?php

namespace App\Policies;

use App\Enums\Ssh\SshKeyPermissions;
use App\Models\SshKey;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class SshKeyPolicy
{
    public function __construct(private readonly PermissionChecker $permissions) {}

    public function viewAny(User $user): bool
    {
        return $this->permissions->hasSystemPermission($user, SshKeyPermissions::list->value);
    }

    public function view(User $user, SshKey $resource): bool
    {
        return $this->permissions->hasSystemPermission($user, SshKeyPermissions::view->value);
    }
}
