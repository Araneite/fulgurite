<?php

namespace Tests\Support;

use App\Enums\Role\RoleScopes;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class PolicyTestCase extends TestCase
{
    use RefreshDatabase;

    protected function attachSystemRole(
        User $user,
        array $permissions,
        int $level = 10,
    ): Role {
        $role = $this->createSystemRole(
            level: $level,
            permissions: $permissions,
        );

        $this->attachRole($user, $role);

        return $role;
    }

    protected function attachProjectRole(
        User $user,
        Project $project,
        array $permissions,
        int $level = 10,
    ): Role {
        $role = $this->createProjectRole(
            project: $project,
            level: $level,
            permissions: $permissions,
        );

        $this->attachRole($user, $role);

        return $role;
    }

    protected function attachRole(
        User $user,
        Role $role,
    ): void {
        $user->roles()->attach($role);
        $user->unsetRelation('roles');
    }

    protected function createSystemRole(
        int $level,
        array $permissions = [],
        bool $locked = false,
    ): Role {
        return Role::factory()->create([
            'scope' => RoleScopes::System,
            'project_id' => null,
            'permissions' => $permissions,
            'level' => $level,
            'locked' => $locked,
        ]);
    }

    protected function createProjectRole(
        Project $project,
        int $level,
        array $permissions = [],
        bool $locked = false,
    ): Role {
        return Role::factory()->create([
            'scope' => RoleScopes::Project,
            'project_id' => $project->getKey(),
            'permissions' => $permissions,
            'level' => $level,
            'locked' => $locked,
        ]);
    }

    protected function createProject(): Project
    {
        return Project::factory()->create([
            'deleted_at' => null,
        ]);
    }
}
