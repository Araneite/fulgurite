<?php

namespace App\Policies;

use App\Enums\Host\HostPermissions;
use App\Models\Host;
use App\Models\Project;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class HostPolicy
{
    /**
     * Create a new policy instance.
     */
    public function __construct(
        private readonly PermissionChecker $permissions
    ) {}
    
    public function viewAny(User $user, ?Project $project = null):  bool {
        if ($project !== null) {
            return $this->permissions->allows(
                user: $user,
                permission: HostPermissions::list->value,
                project: $project
            );
        }
        
        return $this->permissions->hasSystemPermission($user, HostPermissions::list->value)
            || $this->permissions->authorizedProjectIds($user, HostPermissions::list->value) !== [];
    }
    
    public function view(User $user, Host $host): bool {
        return $this->allowsOnHost($user, $host, HostPermissions::view->value);
    }
    
    public function create(User $user, Project $project): bool {
        return $this->permissions->allows(
            user: $user,
            permission: HostPermissions::create->value,
            project: $project
        );
    }
    
    public function update(User $user, Host $host): bool {
        return $this->allowsOnHost($user, $host, HostPermissions::update->value);
    }
    
    public function delete(User $user, Host $host): bool {
        return $this->allowsOnHost($user, $host, HostPermissions::delete->value);
    }
    
    public function restore(User $user, Host $host): bool {
        return $this->allowsOnHost($user, $host, HostPermissions::restore->value);
    }
    
    public function forceDelete(User $user, Host $host): bool {
        return $this->permissions->hasSystemPermission($user, HostPermissions::forceDelete->value);
    }
    
    
    public function testConnection(User $user, Host $host): bool {
        return $this->allowsOnHost($user, $host, HostPermissions::testConnection->value);
    }

    public function restoreSnapshot(User $user, Host $host): bool
    {
        $project = $host->project;

        return $project !== null
            && $this->permissions->allows($user, 'repositories:restore-snapshot', $project);
    }
    
    private function allowsOnHost(User $user, Host $host, string $permission): bool {
        $project = $host->project;
        
        return $project !== null
            && $this->permissions->allows(
                user: $user,
                permission: $permission,
                project: $project
            );
    }
}
