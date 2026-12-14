<?php

namespace App\Policies\Billing;

use App\Enums\Customer\CustomerPermissions;
use App\Models\Billing\Customer;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class CustomerPolicy
{
    public function __construct(
        private readonly PermissionChecker $permissions
    ) {}
    
    public function viewAny(User $user): bool {
        $permission = CustomerPermissions::list->value;
        
        return $this->permissions->hasSystemPermission($user, $permission)
            || $this->permissions->authorizedProjectIds($user, $permission) !== [];
    }
    
    public function view(User $user, Customer $customer): bool {
        $permission = CustomerPermissions::view->value;
        
        if ($this->permissions->hasSystemPermission($user, $permission)) return true;
        
        $allowedProjectIds = $this->permissions->authorizedProjectIds($user, $permission);
        
        return $customer->projects()
            ->whereIn('fg_project_id', $allowedProjectIds)
            ->exists();
    }
    
    public function create(User $user, array $projectIds = []): bool {
        $permission = CustomerPermissions::create->value;
        
        if ($this->permissions->hasSystemPermission($user, $permission)) return true;
        
        $allowedProjectIds = $this->permissions->authorizedProjectIds($user, $permission);
        
        return $projectIds !== []
            && array_diff($projectIds, $allowedProjectIds) === [];
    }
    
    public function update(User $user, Customer $customer): bool {
        return $this->allowsMutation($user, $customer, CustomerPermissions::update->value);
    }
    
    public function delete(User $user, Customer $customer): bool {
        return $this->allowsMutation($user, $customer, CustomerPermissions::delete->value);
    }
    
    public function restore(User $user, Customer $customer): bool {
        return $this->allowsMutation($user, $customer, CustomerPermissions::restore->value);
    }
    
    public function forceDelete(User $user): bool {
        return $user->hasPermission('customers:forceDelete');
    public function forceDelete(User $user, Customer $customer): bool {
        return $this->allowsMutation($user, $customer, CustomerPermissions::forceDelete->value);
    }
    
    
    public function allowsSystemAction(User $user, string $permission): bool {
        return $this->permissions->allows(user: $user, permission: $permission);
    }
    
    private function allowsMutation(User $user, Customer $customer, string $permission): bool {
        if ($this->permissions->hasSystemPermission($user, $permission)) return true;
        
        $allowedProjectIds = $this->permissions->authorizedProjectIds($user, $permission);
        
        $customerProjectIds = $customer->projects()
            ->withTrashed()
            ->pluck('fg_projects.id')
            ->all();
        
        return $customerProjectIds !== []
            && array_diff($customerProjectIds, $allowedProjectIds) === [];
    }
}
