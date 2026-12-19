<?php

namespace Tests\Feature\Policies;

use App\Models\Invitation;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\Support\ResourcePolicyTestCase;

class InvitationPolicyTest extends ResourcePolicyTestCase
{
    protected const GLOBAL_LIST_ARGUMENTS = [Invitation::class];
    protected const SCOPED_LIST = false;

    protected const SYSTEM_ONLY = ['view', 'create', 'renew', 'revoke', 'delete', 'restore', 'forceDelete'];

    public function test_system_role_can_view_global_invitation_list(): void {
        $actor = User::factory()->create();
        
        $this->attachSystemRole(
            user: $actor,
            permissions: ['invites:list'],
            level:  10
        );
        
        $this->assertTrue(Gate::forUser($actor)->allows('viewAny', Invitation::class));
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

        $this->assertTrue(Gate::forUser($actor)->allows('viewAny', Invitation::class));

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
        
        $this->assertFalse(Gate::forUser($actor)->allows('viewAny', Invitation::class));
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
        
        $this->assertTrue(Gate::forUser($actor)->allows('viewPreview', [$invitationA, $projectA]));
        $this->assertTrue(Gate::forUser($actor)->allows('viewPreview', [$invitationB, $projectB]));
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
        
        $this->assertFalse(Gate::forUser($actor)->allows('viewPreview', [$invitationA, $projectA]));
        $this->assertTrue(Gate::forUser($actor)->allows('viewPreview', [$invitationB, $projectB]));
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
        
        $this->assertFalse(Gate::forUser($actor)->allows('viewPreview', [$invitation, $project]));
    }

    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', 'invites:list', ['invites:view']],
            'viewPreview' => ['viewPreview', 'invites:view', ['invites:list']],
            'view' => ['view', 'invites:view', ['invites:list']],
            'create' => ['create', 'invites:create', ['invites:view']],
            'send' => ['send', 'invites:send', ['invites:view']],
            'renew' => ['renew', 'invites:renew', ['invites:view']],
            'revoke' => ['revoke', 'invites:revoke', ['invites:view']],
            'delete' => ['delete', 'invites:delete', ['invites:view']],
            'restore' => ['restore', 'invites:restore', ['invites:view']],
            'forceDelete' => ['forceDelete', 'invites:force-delete', ['invites:view']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        if ($ability === 'create') {
            return [Invitation::class];
        }

        $role = $this->createProjectRole($project, level: 10);

        $invitation = Invitation::factory()->create(['payload' => ['roles' => [$role->getKey()]]]);

        return $ability === 'viewPreview' ? [$invitation, $project] : [$invitation];
    }
}
