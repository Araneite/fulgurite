<?php

namespace App\Policies;

use App\Enums\Repository\RepositoryPermissions;
use App\Enums\Log\RestoreLogDestinationTypes;
use App\Models\Host;
use App\Models\Project;
use App\Models\Repository;
use App\Models\User;
use App\Services\Authorization\PermissionChecker;

class RepositoryPolicy
{
    public function __construct(
        private readonly PermissionChecker $permissions,
    ) {}
    
    public function viewAny(User $user, ?Project $project = null): bool {
        if ($project !== null) {
            return $this->permissions->allows(
                user: $user,
                permission: RepositoryPermissions::list->value,
                project: $project,
            );
        }
        
        return $this->permissions->hasSystemPermission($user, RepositoryPermissions::list->value)
            || $this->permissions->authorizedProjectIds($user, RepositoryPermissions::list->value) !== [];
    }
    
    public function view(User $user, Repository $repository): bool {
        return $this->allowsOnRepository($user, $repository, RepositoryPermissions::view->value);
    }
    
    public function create(User $user, Project $project): bool {
        return $this->permissions->allows(
            user: $user,
            permission: RepositoryPermissions::create->value,
            project: $project,
        );
    }
    
    public function update(User $user, Repository $repository): bool {
        return $this->allowsOnRepository($user, $repository, RepositoryPermissions::update->value);
    }
    
    public function delete(User $user, Repository $repository): bool {
        return $this->allowsOnRepository($user, $repository, RepositoryPermissions::delete->value);
    }

    public function restore(User $user, Repository $repository): bool {
        return $this->allowsOnRepository($user, $repository, RepositoryPermissions::restore->value);
    }
    
    public function forceDelete(User $user, Repository $repository): bool {
        return $this->permissions->hasSystemPermission($user, RepositoryPermissions::forceDelete->value);
    }


    public function restoreSnapshot(
        User $user,
        Repository $repository,
        ?Host $destination = null,
        RestoreLogDestinationTypes $type = RestoreLogDestinationTypes::remote,
    ): bool {
        if ($repository->trashed() || !$this->allowsOnRepository($user, $repository, RepositoryPermissions::restoreSnapshot->value)) {
            return false;
        }

        return match ($type) {
            RestoreLogDestinationTypes::local => $destination === null,
            RestoreLogDestinationTypes::remote => $destination !== null
                && !$destination->trashed()
                && $repository->project->is($destination->project)
                && $user->can('restoreSnapshot', $destination),
            default => false,
        };
    }
    
    private function allowsOnRepository(User $user, Repository $repository, string $permission): bool {
        $project = $repository->project;
        
        return $project !== null
            && $this->permissions->allows($user, $permission, $project);
    }
}
