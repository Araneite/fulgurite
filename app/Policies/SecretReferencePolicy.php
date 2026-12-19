<?php

namespace App\Policies;

use App\Enums\Secret\SecretReferencePermissions;
use App\Models\SecretReference;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class SecretReferencePolicy
{
    public function __construct(private readonly PermissionChecker $permissions) {}

    public function view(User $user, SecretReference $resource): bool
    {
        return $this->permissions->hasSystemPermission($user, SecretReferencePermissions::view->value);
    }
}
