<?php

namespace Tests\Feature\Policies;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\Support\ResourcePolicyTestCase;

class ProjectPolicyTest extends ResourcePolicyTestCase
{
    protected const GLOBAL_LIST_ARGUMENTS = [Project::class];
    protected const SCOPED_LIST = false;

    protected const SYSTEM_ONLY = ['create', 'delete', 'restore', 'forceDelete'];

    public function test_system_permission_can_view_global_project_list(): void
    {
        $actor = User::factory()->create();

        $this->attachSystemRole(
            user: $actor,
            permissions: ['projects:list'],
        );

        $this->assertTrue(
            Gate::forUser($actor)->allows('viewAny', Project::class),
        );
    }

    public function test_project_permission_cannot_view_unfiltered_global_list(): void
    {
        $actor = User::factory()->create();
        $project = $this->createProject();

        $this->attachProjectRole(
            user: $actor,
            project: $project,
            permissions: ['projects:view'],
        );

        $this->assertFalse(
            Gate::forUser($actor)->allows('viewAny', Project::class),
        );
    }

    public function test_missing_permission_cannot_view_global_project_list(): void
    {
        $actor = User::factory()->create();

        $this->attachSystemRole(
            user: $actor,
            permissions: [],
        );

        $this->assertFalse(
            Gate::forUser($actor)->allows('viewAny', Project::class),
        );
    }

    public function test_permissions_from_multiple_project_roles_are_combined(): void
    {
        $actor = User::factory()->create();
        $project = $this->createProject();

        $this->attachProjectRole(
            user: $actor,
            project: $project,
            permissions: ['projects:view'],
        );

        $this->attachProjectRole(
            user: $actor,
            project: $project,
            permissions: ['projects:update'],
        );

        $this->assertTrue(
            Gate::forUser($actor)->allows('view', $project),
        );

        $this->assertTrue(
            Gate::forUser($actor)->allows('update', $project),
        );

        $this->assertFalse(
            Gate::forUser($actor)->allows('manage', $project),
        );
    }

    public function test_system_and_project_permissions_are_combined(): void
    {
        $actor = User::factory()->create();
        $project = $this->createProject();

        $this->attachSystemRole(
            user: $actor,
            permissions: ['projects:view'],
        );

        $this->attachProjectRole(
            user: $actor,
            project: $project,
            permissions: ['projects:update'],
        );

        $this->assertTrue(
            Gate::forUser($actor)->allows('view', $project),
        );

        $this->assertTrue(
            Gate::forUser($actor)->allows('update', $project),
        );
    }

    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', 'projects:list', ['projects:view']],
            'view' => ['view', 'projects:view', ['projects:list']],
            'create' => ['create', 'projects:create', ['projects:view']],
            'update' => ['update', 'projects:update', ['projects:view']],
            'manage' => ['manage', 'projects:manage', ['projects:view']],
            'delete' => ['delete', 'projects:delete', ['projects:view']],
            'restore' => ['restore', 'projects:restore', ['projects:view']],
            'forceDelete' => ['forceDelete', 'projects:force-delete', ['projects:view']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        return $ability === 'create' ? [Project::class] : [$project];
    }
}
