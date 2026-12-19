<?php

namespace Tests\Feature\Policies;

use App\Models\Project;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Support\Facades\Gate;
use Tests\Support\ResourcePolicyTestCase;

class UserPolicyTest extends ResourcePolicyTestCase
{
    protected const GLOBAL_LIST_ARGUMENTS = [User::class];
    protected const SCOPED_LIST = false;
    protected const PROJECT_ROLE_CAN_LIST_GLOBALLY = false;
    protected const SYSTEM_ONLY = ['create'];

    public function test_system_role_can_view_any_user(): void {
        $actor = User::factory()->create();
        
        $this->attachSystemRole($actor, ['users:list'], 10);
        
        $this->assertTrue(Gate::forUser($actor)->allows('viewAny', User::class));
    }
    
    public function test_project_role_cannot_view_global_list_before_query_scoping(): void {
        $actor = User::factory()->create();
        $project = $this->createProject();
        
        $this->attachProjectRole($actor, $project, ['users:list'], 10);
        
        $this->assertFalse(Gate::forUser($actor)->allows('viewAny', User::class));
    }
    
    public function test_project_role_can_view_user_from_same_project(): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $project = $this->createProject();
        
        $this->attachProjectRole($actor, $project, ['users:view'], 10);
        $this->attachProjectRole($target, $project, [], 20);
        
        $this->assertTrue(Gate::forUser($actor)->allows('view', [$target, $project]));
    }
    
    public function test_project_role_cannot_view_user_from_another_project(): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        
        $this->attachProjectRole($actor, $projectA, ['users:view'], 10);
        $this->attachProjectRole($target, $projectB, ['users:view'], 20);
        
        $this->assertFalse(Gate::forUser($actor)->allows('view', [$target, $projectA]));
    }
    
    public function test_view_does_not_require_hierarchy(): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $project = $this->createProject();
        
        $this->attachProjectRole($actor, $project, ['users:view'], 20);
        $this->attachProjectRole($target, $project, ['users:view'], 10);
        
        $this->assertTrue(Gate::forUser($actor)->allows('view', [$target, $project]));
    }

    public function test_view_sensitive_requires_its_own_permission(): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $project = $this->createProject();

        $this->attachProjectRole($actor, $project, ['users:view'], 10);

        $this->attachProjectRole($target, $project, [], 20);

        $this->assertFalse(Gate::forUser($actor)->allows('viewSensitive', [$target, $project]),
        );
    }

    public function test_system_permission_can_create_user(): void
    {
        $actor = User::factory()->create();

        $this->attachSystemRole(
            $actor,
            ['users:create'],
            10,
        );

        $this->assertTrue(
            Gate::forUser($actor)->allows('create', User::class),
        );
    }

    public function test_project_permission_cannot_create_global_user(): void
    {
        $actor = User::factory()->create();
        $project = $this->createProject();

        $this->attachProjectRole(
            $actor,
            $project,
            ['users:create'],
            10,
        );

        $this->assertFalse(
            Gate::forUser($actor)->allows('create', User::class),
        );
    }
    
    #[DataProvider('managedAbilities')]
    public function test_system_actor_can_manage_lower_system_user(string $ability, string $permission): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        
        $this->attachSystemRole($actor, [$permission], 10);
        
        $this->attachSystemRole($target, [], 20);
        
        $this->assertTrue(Gate::forUser($actor)->allows($ability, $target));
    }
    
    #[DataProvider('managedAbilities')]
    public function test_missing_permissions_is_always_denied(string $ability, string $permission): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        
        $this->attachSystemRole($actor, [], 10);
        $this->attachSystemRole($target, [], 20);
        
        $this->assertFalse(Gate::forUser($actor)->allows($ability, $target));
    }
    
    #[DataProvider('managedAbilities')]
    public function test_same_system_level_is_denied(string $ability, string $permission): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        
        $this->attachSystemRole($actor, [$permission], 10);
        $this->attachSystemRole($target, [$permission], 10);
        
        $this->assertFalse(Gate::forUser($actor)->allows($ability, $target));
    }
    
    #[DataProvider('managedAbilities')]
    public function test_lower_system_role_cannot_manage_higher_system_role(string $ability, string $permission): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        
        $this->attachSystemRole($actor, [$permission], 20);
        $this->attachSystemRole($target, [], 10);
        
        $this->assertFalse(Gate::forUser($actor)->allows($ability, $target));
    }
    
    #[DataProvider('managedAbilities')]
    public function test_project_actor_can_manage_lower_user_in_same_project(string $ability, string $permission): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $project = $this->createProject();
        
        $this->attachProjectRole($actor, $project, [$permission], 10);
        $this->attachProjectRole($target, $project, [], 20);
        
        $this->assertTrue(Gate::forUser($actor)->allows($ability, [$target, $project]));
    }
    
    #[DataProvider('managedAbilities')]
    public function test_project_permission_requires_project_context(string $ability, string $permission): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $project = $this->createProject();
        
        $this->attachProjectRole($actor, $project, [$permission], 10);
        $this->attachProjectRole($target, $project, [], 20);
        
        $this->assertFalse(Gate::forUser($actor)->allows($ability, $target));
    }
    
    #[DataProvider('managedAbilities')]
    public function test_project_actor_cannot_manage_user_from_another_project(string $ability, string $permission): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        
        $this->attachProjectRole($actor, $projectA, [$permission], 10);
        $this->attachProjectRole($actor, $projectB, [], 20);
        
        $this->assertFalse(Gate::forUser($actor)->allows($ability, [$target, $projectA]));
    }
    
    #[DataProvider('managedAbilities')]
    public function test_project_actor_cannot_manage_same_level_user(string $ability, string $permission): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $project = $this->createProject();
        
        $this->attachProjectRole($actor, $project, [$permission], 10);
        $this->attachProjectRole($target, $project, [], 10);
        
        $this->assertFalse(Gate::forUser($actor)->allows($ability, [$target, $project]));
    }
    
    public function test_wildcard_can_authorize_update(): void {
        $actor = User::factory()->create();
        $target = User::factory()->create();
        $project = $this->createProject();
        
        $this->attachProjectRole($actor, $project, ['users:*'], 10);
        $this->attachProjectrole($target, $project, [], 20);
        
        $this->assertTrue(Gate::forUser($actor)->allows('update', [$target, $project]));
    }
    
    public function test_user_cannot_manage_itself_at_same_level(): void {
        $actor = User::factory()->create();
        $project = $this->createProject();
        
        $this->attachProjectRole($actor, $project, ['users:update'], 10);
        
        $this->assertFalse(Gate::forUser($actor)->allows('update', [$actor, $project]));
    }
    
    public static function managedAbilities(): array {
        return [
            'update'=> ['update', 'users:update'],
            'manage'=> ['manage', 'users:manage'],
            'delete'=> ['delete', 'users:delete'],
            'restore'=> ['restore', 'users:restore'],
            'force delete'=> ['forceDelete', 'users:force-delete'],
        ];
    }

    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', 'users:list', ['users:view']],
            'view' => ['view', 'users:view', ['users:list']],
            'viewSensitive' => ['viewSensitive', 'users:view-sensitive', ['users:view']],
            'create' => ['create', 'users:create', ['users:view']],
            'update' => ['update', 'users:update', ['users:view']],
            'manage' => ['manage', 'users:manage', ['users:view']],
            'delete' => ['delete', 'users:delete', ['users:view']],
            'restore' => ['restore', 'users:restore', ['users:view']],
            'forceDelete' => ['forceDelete', 'users:force-delete', ['users:view']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        if ($ability === 'create') {
            return [User::class];
        }

        $target = User::factory()->create();
        $this->attachProjectRole($target, $project, [], level: 30);

        return [$target, $project];
    }
}
