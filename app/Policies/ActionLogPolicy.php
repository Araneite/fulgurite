<?php

namespace App\Policies;

use App\Enums\ActionLog\ActionLogPermissions;
use App\Models\Logs\ActionLog;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class ActionLogPolicy
{
    public function __construct(
        private readonly PermissionChecker $permissions,
    ) {}
    
    public function viewAny(User $user): bool {
        $permission = ActionLogPermissions::list->value;
        
        
        return $this->allowsSystemAction($user, $permission)
            || $this->permissions->authorizedProjectIds($user, $permission) !== [];
    }

    public function view(User $user, ?ActionLog $log = null): bool {
        $permission = ActionLogPermissions::view->value;
        
        if ($this->allowsSystemAction($user, $permission)) return true;
        
        $allowedProjectIds = $this->permissions->authorizedProjectIds($user, $permission);
        
        if ($log === null || $allowedProjectIds === []) return false;
        
        $logProjectIds = $log->projectsAtAction()
            ->distinct()
            ->pluck('project_id_snapshot')
            ->all();
        
        return $logProjectIds !== []
            && array_diff($logProjectIds, $allowedProjectIds) === [];
    }

    public function archive(User $user, ActionLog $log): bool {
        return $this->allowsSystemAction($user, ActionLogPermissions::archive->value);
    }
    
    public function bulkArchive(User $user): bool {
        return $this->allowsSystemAction($user, ActionLogPermissions::bulkArchive->value);
    }
    
    public function delete(User $user, ActionLog $log): bool {
        return $this->allowsSystemAction($user, ActionLogPermissions::delete->value);
    }
    
    public function bulkDelete(User $user): bool {
        return $this->allowsSystemAction($user, ActionLogPermissions::bulkDelete->value);
    }
    
    private function allowsSystemAction(User $user, string $permission): bool {
        return $this->permissions->hasSystemPermission($user, $permission);
    }
}
