<?php


namespace Tests\Feature;

use App\Enums\ActionLog\ActionLogPermissions;
use App\Enums\ActionLog\ActionLogProjectRelationContext as Context;
use App\Enums\Role\RoleScopes;
use App\Jobs\ArchiveActionLogsJob;
use App\Models\Logs\ActionLog;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Policies\ActionLogPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ActionLogPolicyTest extends TestCase
{
    use RefreshDatabase;

    private ActionLogPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = app(ActionLogPolicy::class);
    }

    public function test_system_role_can_list_logs_with_or_without_a_project(): void
    {
        $actor = User::factory()->create();
        $project = $this->createProject($actor);
        $globalLog = ActionLog::factory()->create();
        $projectLog = ActionLog::factory()->create();
        $this->linkProject($projectLog, $project);

        $this->attachRole($actor, [ActionLogPermissions::list]);

        $this->assertTrue($this->policy->viewAny($actor));
        $this->assertEqualsCanonicalizing(
            [$globalLog->getKey(), $projectLog->getKey()],
            $this->listableLogIds($actor),
        );
    }

    public function test_project_roles_can_list_only_logs_whose_projects_are_all_authorized(): void
    {
        $actor = User::factory()->create();
        $projectA = $this->createProject($actor);
        $projectB = $this->createProject($actor);

        $logA = ActionLog::factory()->create();
        $logB = ActionLog::factory()->create();
        $moveLog = ActionLog::factory()->create();
        ActionLog::factory()->create();

        $this->linkProject($logA, $projectA);
        $this->linkProject($logB, $projectB);
        $this->linkProject($moveLog, $projectA, Context::source);
        $this->linkProject($moveLog, $projectB, Context::destination);

        $this->attachRole($actor, [ActionLogPermissions::list], $projectA);

        $this->assertTrue($this->policy->viewAny($actor));
        $this->assertSame([$logA->getKey()], $this->listableLogIds($actor));

        $this->attachRole($actor, [ActionLogPermissions::list], $projectB);

        $this->assertEqualsCanonicalizing(
            [$logA->getKey(), $logB->getKey(), $moveLog->getKey()],
            $this->listableLogIds($actor),
        );
    }

    public function test_role_without_list_permission_cannot_list_logs(): void
    {
        $actor = User::factory()->create();
        ActionLog::factory()->create();

        $this->assertFalse($this->policy->viewAny($actor));
        $this->assertSame([], $this->listableLogIds($actor));

        $this->attachRole($actor, [ActionLogPermissions::view]);

        $this->assertFalse($this->policy->viewAny($actor));
        $this->assertSame([], $this->listableLogIds($actor));
    }

    public function test_system_role_can_view_logs_with_or_without_a_project(): void
    {
        $actor = User::factory()->create();
        $project = $this->createProject($actor);
        $globalLog = ActionLog::factory()->create();
        $projectLog = ActionLog::factory()->create();
        $this->linkProject($projectLog, $project);

        $this->attachRole($actor, [ActionLogPermissions::view]);

        $this->assertTrue($this->policy->view($actor, $globalLog));
        $this->assertTrue($this->policy->view($actor, $projectLog));
    }

    public function test_project_roles_can_view_only_logs_whose_projects_are_all_authorized(): void
    {
        $actor = User::factory()->create();
        $projectA = $this->createProject($actor);
        $projectB = $this->createProject($actor);

        $globalLog = ActionLog::factory()->create();
        $logA = ActionLog::factory()->create();
        $logB = ActionLog::factory()->create();
        $moveLog = ActionLog::factory()->create();

        $this->linkProject($logA, $projectA);
        $this->linkProject($logB, $projectB);
        $this->linkProject($moveLog, $projectA, Context::source);
        $this->linkProject($moveLog, $projectB, Context::destination);

        $this->attachRole($actor, [ActionLogPermissions::view], $projectA);

        $this->assertTrue($this->policy->view($actor, $logA));
        $this->assertFalse($this->policy->view($actor, $logB));
        $this->assertFalse($this->policy->view($actor, $moveLog));
        $this->assertFalse($this->policy->view($actor, $globalLog));

        $this->attachRole($actor, [ActionLogPermissions::view], $projectB);

        $this->assertTrue($this->policy->view($actor, $logB));
        $this->assertTrue($this->policy->view($actor, $moveLog));
        $this->assertFalse($this->policy->view($actor, $globalLog));
    }

    public function test_listing_permission_does_not_grant_access_to_log_details(): void
    {
        $actor = User::factory()->create();
        $log = ActionLog::factory()->create();

        $this->assertFalse($this->policy->view($actor, $log));

        $this->attachRole($actor, [ActionLogPermissions::list]);

        $this->assertTrue($this->policy->viewAny($actor));
        $this->assertFalse($this->policy->view($actor, $log));
    }

    public function test_historical_project_id_is_used_when_the_live_reference_is_missing(): void
    {
        $actor = User::factory()->create();
        $project = $this->createProject($actor);
        $log = ActionLog::factory()->create();

        $this->linkProject($log, $project);
        $log->projectsAtAction()->update(['project_id' => null]);

        $this->attachRole(
            $actor,
            [ActionLogPermissions::list, ActionLogPermissions::view],
            $project,
        );

        $this->assertSame([$log->getKey()], $this->listableLogIds($actor));
        $this->assertTrue($this->policy->view($actor, $log));
    }

    public function test_api_lists_only_allowed_logs_and_checks_the_viewed_log(): void
    {
        $actor = User::factory()->create(['active' => true]);
        $projectA = $this->createProject($actor);
        $projectB = $this->createProject($actor);
        $logA = ActionLog::factory()->create(['target_type' => null, 'target_id' => null]);
        $logB = ActionLog::factory()->create(['target_type' => null, 'target_id' => null]);
        $globalLog = ActionLog::factory()->create(['target_type' => null, 'target_id' => null]);
        $this->linkProject($logA, $projectA);
        $this->linkProject($logB, $projectB);
        $this->attachRole($actor, [ActionLogPermissions::list], $projectA);

        $this->actingAs($actor, 'sanctum');
        $this->getJson(route('logs.list', ['per_page' => 1]))
            ->assertOk()
            ->assertJsonPath('data.list.0.id', $logA->id)
            ->assertJsonPath('meta.total', 1);
        $this->getJson(route('logs.view', ['log' => $logA->id]))->assertForbidden();

        $this->attachRole($actor, [ActionLogPermissions::view], $projectA);

        $this->getJson(route('logs.view', ['log' => $logA->id]))->assertOk();
        $this->getJson(route('logs.view', ['log' => $logB->id]))->assertForbidden();
        $this->getJson(route('logs.view', ['log' => $globalLog->id]))->assertForbidden();
    }

    public function test_archive_endpoint_requires_bulk_archive_permission(): void
    {
        $actor = User::factory()->create(['active' => true]);
        $this->attachRole($actor, [ActionLogPermissions::archive]);

        $this->actingAs($actor, 'sanctum');
        $this->postJson(route('logs.archive'), ['date' => '2000-01-01'])->assertForbidden();

        $this->attachRole($actor, [ActionLogPermissions::bulkArchive]);
        $this->postJson(route('logs.archive'), ['date' => '2000-01-01'])->assertOk();

        Queue::fake();
        ActionLog::factory()->create(['created_at' => '1999-12-31 00:00:00']);
        $this->postJson(route('logs.archive'), ['date' => '2000-01-01'])->assertAccepted();
        Queue::assertPushed(ArchiveActionLogsJob::class);
    }

    #[DataProvider('systemOnlyActions')]
    public function test_management_action_requires_the_matching_system_permission(
        string               $ability,
        ActionLogPermissions $permission,
        ActionLogPermissions $otherPermission,
        bool                 $requiresLog,
    ): void
    {
        $actor = User::factory()->create();
        $project = $this->createProject($actor);
        $log = ActionLog::factory()->create();
        $this->linkProject($log, $project);

        $arguments = $requiresLog ? [$actor, $log] : [$actor];

        $this->assertFalse($this->policy->{$ability}(...$arguments));

        $this->attachRole($actor, [$permission], $project);
        $this->assertFalse($this->policy->{$ability}(...$arguments));

        $this->attachRole($actor, [$otherPermission]);
        $this->assertFalse($this->policy->{$ability}(...$arguments));

        $this->attachRole($actor, [$permission]);
        $this->assertTrue($this->policy->{$ability}(...$arguments));
    }

    public static function systemOnlyActions(): array
    {
        return [
            'archive' => [
                'archive', ActionLogPermissions::archive, ActionLogPermissions::bulkArchive, true,
            ],
            'bulk archive' => [
                'bulkArchive', ActionLogPermissions::bulkArchive, ActionLogPermissions::archive, false,
            ],
            'delete' => [
                'delete', ActionLogPermissions::delete, ActionLogPermissions::bulkDelete, true,
            ],
            'bulk delete' => [
                'bulkDelete', ActionLogPermissions::bulkDelete, ActionLogPermissions::delete, false,
            ],
        ];
    }

    /**
     * @param list<ActionLogPermissions> $permissions
     */
    private function attachRole(User $user, array $permissions, ?Project $project = null): void
    {
        $role = Role::factory()->create([
            'scope' => $project === null ? RoleScopes::System : RoleScopes::Project,
            'project_id' => $project?->getKey(),
            'permissions' => array_map(
                fn(ActionLogPermissions $permission): string => $permission->value,
                $permissions,
            ),
            'level' => 30,
            'locked' => false,
        ]);

        $user->roles()->attach($role);
        $user->unsetRelation('roles');
    }

    private function createProject(User $creator): Project
    {
        return Project::factory()->create([
            'created_by' => $creator->getKey(),
            'updated_by' => null,
            'deleted_by' => null,
            'deleted_at' => null,
        ]);
    }

    private function linkProject(
        ActionLog $log,
        Project   $project,
        Context   $context = Context::related,
    ): void
    {
        $log->projectsAtAction()->create([
            'project_id' => $project->getKey(),
            'project_id_snapshot' => $project->getKey(),
            'project_name_snapshot' => $project->name,
            'context' => $context->value,
        ]);
    }

    private function listableLogIds(User $user): array
    {
        return ActionLog::query()->listableBy($user)->get()->modelKeys();
    }
}
