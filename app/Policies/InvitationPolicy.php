<?php

namespace App\Policies;

use App\Enums\Invitation\InvitationPermissions;
use App\Enums\Role\RoleScopes;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class InvitationPolicy
{
    public function __construct(
        private readonly PermissionChecker $permissions,
    ) {}

    /**
     * Check if user can view invitations globally or scoped to a project
     * 
     * @param User $user
     * @return bool
     */
    public function viewAny(User $user): bool {
        $permission = InvitationPermissions::list->value;
        
        return $this->permissions->hasSystemPermission($user, $permission)
            || $this->permissions->authorizedProjectIds($user, $permission) !== [];
    }
    
    public function view(User $user, Invitation $model): bool {
        return $this->allowsSystemAction($user, InvitationPermissions::view->value);
    }
    
    public function viewPreview(User $user, Invitation $model, Project $project): bool {
        if (!$this->permissions->allows($user, InvitationPermissions::view->value, $project))return false;
        
        return Role::query()
            ->whereKey($model->payload['roles'] ?? [])
            ->where('scope', RoleScopes::Project->value)
            ->where('project_id', $project->getKey())
            ->exists();
    }
    
    public function create(User $user): bool {
        return $this->allowsSystemAction($user, InvitationPermissions::create->value);
    }
    
    public function send(User $user, Invitation $model): bool {
        $permission = InvitationPermissions::send->value;
        
        if ($this->allowsSystemAction($user, $permission)) return true;
        
        $roleIds = collect($model->payload['roles'] ?? [])
            ->unique()
            ->values()
            ->all();
        
        
        if ($roleIds === []) return false;
        
        $roles = Role::query()
            ->with(['project'])
            ->whereKey($roleIds)
            ->get();
        
        
        if ($roles->count() !== count($roleIds)) return false;
        
        $allowedProjectIds = $this->permissions->authorizedProjectIds($user, $permission);
        
        return $roles->every(
            fn (Role $role): bool => $role->isProject()
                && $role->project !== null
                && in_array($role->project_id, $allowedProjectIds, true)
        );
    }
    
    public function renew(User $user, Invitation $model): bool {
        return $this->allowsSystemAction($user, InvitationPermissions::renew->value);
    }
    
    public function revoke(User $user, Invitation $model): bool {
        return $this->allowsSystemAction($user, InvitationPermissions::revoke->value);
    }
    
    public function delete(User $user, Invitation $model): bool {
        return $this->allowsSystemAction($user, InvitationPermissions::delete->value);
    }
    
    public function restore(User $user, Invitation $model): bool {
        return $this->allowsSystemAction($user, InvitationPermissions::restore->value);
    }
    
    public function forceDelete(User $user, Invitation $model): bool {
        return $this->allowsSystemAction($user, InvitationPermissions::forceDelete->value);
    }
    
    private function allowsSystemAction(User $user, string $permission): bool {
        return $this->permissions->allows(user: $user, permission: $permission);
    }
    
    private function allowsProjectAction(User $user, Project $project, string $permission): bool {
        return $this->permissions->allows(user: $user, permission: $permission, project: $project);
    }
}
