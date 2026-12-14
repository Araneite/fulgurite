<?php

namespace Tests\Feature;

use App\Enums\Role\RoleScopes;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Policies\InvitationPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationPolicyTest extends TestCase
{
    use RefreshDatabase;
    
    private InvitationPolicy $policy;
    
    protected function setUp(): void {
        parent::setUp();
        
        $this->policy = App(InvitationPolicy::class);
    }
    
    // === Test functions ===
    public function test_system_role_can_view_global_invitation_list(): void {
        $actor = User::factory()->create();
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:list'],
            level:  10
        );
        
        $this->assertTrue($this->policy->viewAny($actor));
    }
    
    public function test_project_role_can_only_view_their_invitation_list(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10, permissions: ['invites:list']);
        $roleB = $this->createProjectRole(project: $projectB, level: 10, permissions: ['invites:list']);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachProjectRole(
            user: $actor,
            project: $projectB,
            permissions: ['invites:list'],
            level:  10
        );

        $this->assertTrue($this->policy->viewAny($actor));

        $visibleInvitationIds = Invitation::query()
            ->listableBy($actor)
            ->get()
            ->modelKeys();

        $this->assertSame([$invitationB->getKey()], $visibleInvitationIds);
    }
    
    public function test_unauthorized_user_cannot_list_invitations(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10, permissions: ['invites:list']);
        $roleB = $this->createProjectRole(project: $projectB, level: 10, permissions: ['invites:*']);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachSystemRole(
            user: $actor,
            permissions: [],
            level:  10
        );
        
        $this->assertFalse($this->policy->viewAny($actor));
    }
    
    public function test_system_role_can_view_details_of_invitations(): void {
        $actor = User::factory()->create();
        $project = $this->createProject();
        $role = $this->createProjectRole(project: $project, level: 10, permissions: []);
        
        $invitation = Invitation::factory()->create([
            'payload'=> ['roles'=> [$role->getKey()]]
        ]);
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:view'],
            level:  10
        );
        
        $this->assertTrue($this->policy->view($actor, $invitation));
    }
    
    public function test_system_role_can_view_invitation_preview(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:view'],
            level:  10
        );
        
        $this->assertTrue($this->policy->viewPreview($actor, $invitationA, $projectA));
        $this->assertTrue($this->policy->viewPreview($actor, $invitationB, $projectB));
    }
    
    public function test_project_role_can_view_related_project_invitation_only(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachProjectRole(
            user: $actor,
            project: $projectB,
            permissions: ['invites:view'],
            level:  10
        );
        
        $this->assertFalse($this->policy->viewPreview($actor, $invitationA, $projectA));
        $this->assertTrue($this->policy->viewPreview($actor, $invitationB, $projectB));
    }
    
    public function test_unauthorized_user_cannot_view_invitation_preview(): void {
        $actor = User::factory()->create();
        $project = $this->createProject();
        
        $invitation = Invitation::factory()->create();
        
        $this->attachSystemRole(
            user: $actor,
            permissions: [],
            level:  10
        );
        
        $this->assertFalse($this->policy->viewPreview($actor, $invitation, $project));
    }
    
    public function test_system_role_can_create_invitation(): void {
        $actor = User::factory()->create();
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:create'],
            level:  10
        );
        
        $this->assertTrue($this->policy->create($actor));
    }
    
    public function test_project_role_cannot_create_invitation(): void {
        $actor = User::factory()->create();
        $project = Project::factory()->create();
        
        $this->attachProjectRole(
            user: $actor,
            project: $project,
            permissions: ['invites:create'],
            level: 10
        );
        
        $this->assertFalse($this->policy->create($actor));
    }
    
    public function test_unauthorized_user_cannot_create_invitation(): void {
        $actor = User::factory()->create();
        
        $this->assertFalse($this->policy->create($actor));
    }
    
    public function test_system_role_can_send_invitation(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([]);
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:send'],
            level:  10
        );
        
        $this->assertTrue($this->policy->send($actor, $invitationA));
        $this->assertTrue($this->policy->send($actor, $invitationB));
    }
    
    public function test_project_role_can_send_invitation_to_related_project_invitation(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachProjectRole(
            user: $actor,
            project: $projectB,
            permissions: ['invites:send'],
            level:  10
        );
        
        $this->assertFalse($this->policy->send($actor, $invitationA));
        $this->assertTrue($this->policy->send($actor, $invitationB));
    }
    
    public function test_unauthorized_user_cannot_send_invitation(): void {
        $actor = User::factory()->create();
        $invitation = Invitation::factory()->create();
        
        $this->assertFalse($this->policy->send($actor, $invitation));
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:view'],
            level:  10
        );
        
        $this->assertFalse($this->policy->send($actor, $invitation));
    }
    
    public function test_system_role_can_renew_invitation_expiration(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:renew'],
            level:  10
        );
        
        $this->assertTrue($this->policy->renew($actor, $invitationA));
        $this->assertTrue($this->policy->renew($actor, $invitationB));
    }
    
    public function test_project_role_cannot_renew_invitation_expiration(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachProjectRole(
            user: $actor,
            project: $projectB,
            permissions: ['invites:renew'],
            level:  10
        );
        
        $this->assertFalse($this->policy->renew($actor, $invitationA));
        $this->assertFalse($this->policy->renew($actor, $invitationB));
    }
    
    public function test_unauthorized_user_cannot_renew_invitation_expiration(): void {
        $actor = User::factory()->create();
        $invitation = Invitation::factory()->create();
        
        $this->assertFalse($this->policy->renew($actor, $invitation));
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:view', 'invites:send'],
            level:  10
        );
        
        $this->assertFalse($this->policy->renew($actor, $invitation));
    }
    
    public function test_system_role_can_revoke_invitation(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:revoke'],
            level:  10
        );
        
        $this->assertTrue($this->policy->revoke($actor, $invitationA));
        $this->assertTrue($this->policy->revoke($actor, $invitationB));
    }
    
    public function test_project_role_cannot_revoke_invitation(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachProjectRole(
            user: $actor,
            project: $projectB,
            permissions: ['invites:revoke'],
            level:  10
        );
        
        $this->assertFalse($this->policy->revoke($actor, $invitationA));
        $this->assertFalse($this->policy->revoke($actor, $invitationB));
    }
    
    public function test_unauthorized_user_cannot_revoke_invitation(): void {
        $actor = User::factory()->create();
        $invitation = Invitation::factory()->create();
        
        $this->assertFalse($this->policy->revoke($actor, $invitation));
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:renew', 'invites:send'],
            level:  10
        );
        
        $this->assertFalse($this->policy->revoke($actor, $invitation));
    }
    
    public function test_system_role_can_delete_invitation(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:delete'],
            level:  10
        );
        
        $this->assertTrue($this->policy->delete($actor, $invitationA));
        $this->assertTrue($this->policy->delete($actor, $invitationB));
    }
    
    public function test_project_role_cannot_delete_invitation(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachProjectRole(
            user: $actor,
            project: $projectB,
            permissions: ['invites:delete'],
            level:  10
        );
        
        $this->assertFalse($this->policy->delete($actor, $invitationA));
        $this->assertFalse($this->policy->delete($actor, $invitationB));
    }
    
    public function test_unauthorized_user_cannot_delete_invitation(): void {
        $actor = User::factory()->create();
        $invitation = Invitation::factory()->create();
        
        $this->assertFalse($this->policy->delete($actor, $invitation));
    }
    
    public function test_system_role_can_restore_invitation(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:restore'],
            level:  10
        );
        
        $this->assertTrue($this->policy->restore($actor, $invitationA));
        $this->assertTrue($this->policy->restore($actor, $invitationB));
    }
    
    public function test_project_role_cannot_restore_invitation(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachProjectRole(
            user: $actor,
            project: $projectB,
            permissions: ['invites:restore'],
            level:  10
        );
        
        $this->assertFalse($this->policy->restore($actor, $invitationA));
        $this->assertFalse($this->policy->restore($actor, $invitationB));
    }
    
    public function test_unauthorized_user_cannot_restore_invitation(): void {
        $actor = User::factory()->create();
        $invitation = Invitation::factory()->create();
        
        $this->assertFalse($this->policy->restore($actor, $invitation));
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:view', 'invites:list'],
            level:  10
        );
        
        $this->assertFalse($this->policy->restore($actor, $invitation));
    }
    
    public function test_system_role_can_force_delete_invitation(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:force-delete'],
            level:  10
        );
        
        $this->assertTrue($this->policy->forceDelete($actor, $invitationA));
        $this->assertTrue($this->policy->forceDelete($actor, $invitationB));
    }
    
    public function test_project_role_cannot_force_delete_invitation(): void {
        $actor = User::factory()->create();
        $projectA = $this->createProject();
        $projectB = $this->createProject();
        $roleA = $this->createProjectRole(project: $projectA, level: 10);
        $roleB = $this->createProjectRole(project: $projectB, level: 10);
        
        $invitationA = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleA->getKey()]]
        ]);
        $invitationB = Invitation::factory()->create([
            'payload'=> ['roles'=> [$roleB->getKey()]]
        ]);
        
        $this->attachProjectRole(
            user: $actor,
            project: $projectB,
            permissions: ['invites:force-delete'],
            level:  10
        );
        
        $this->assertFalse($this->policy->forceDelete($actor, $invitationA));
        $this->assertFalse($this->policy->forceDelete($actor, $invitationB));
    }
    
    public function test_unauthorized_user_cannot_force_delete_invitation(): void {
        $actor = User::factory()->create();
        $invitation = Invitation::factory()->create();
        
        $this->assertFalse($this->policy->forceDelete($actor, $invitation));
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:renew', 'invites:view'],
            level:  10
        );
        
        $this->assertFalse($this->policy->forceDelete($actor, $invitation));
    }
    
    // === Utils functions ===
    
    private function attachSystemRole(User $user, array $permissions, int $level): Role {
        $role = $this->createSystemRole(level: $level, permissions: $permissions);
        
        $this->attachRole($user, $role);
        
        return $role;
    }
    
    private function attachProjectRole(User $user, Project $project, array $permissions, int $level): Role {
        $role = $this->createProjectRole(
            project: $project,
            level: $level,
            permissions: $permissions
        );
        
        $this->attachRole($user, $role);
        
        return $role;
    }
    
    private function attachRole(User $user, Role $role): void {
        $user->roles()->attach($role);
        $user->unsetRelation('roles');
    }
    
    private function createSystemRole(
        int $level,
        array $permissions = [],
        bool $locked = false
    ):  Role {
        return Role::factory()->create([
            'scope'=> RoleScopes::System,
            'project_id'=> null,
            'permissions'=> $permissions,
            'level'=> $level,
            'locked'=> $locked
        ]);
    }
    
    private function createProjectRole(
        Project $project,
        int $level,
        array $permissions = [],
        bool $locked = false,
    ): Role {
        return Role::factory()->create([
            'scope'=> RoleScopes::Project,
            'project_id'=> $project->getKey(),
            'permissions'=> $permissions,
            'level'=> $level,
            'locked'=> $locked
        ]);
    }
    
    private function createProject(): Project {
        return Project::factory()->create(['deleted_at'=> null]);
    }
}
