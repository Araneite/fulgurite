<?php


namespace Tests\Feature\Policies;

use App\Enums\Log\ActionLogPermissions;
use App\Enums\Log\ActionLogProjectRelationContext as Context;
use App\Jobs\ArchiveActionLogsJob;
use App\Models\Logs\ActionLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Gate;
use Tests\Support\ResourcePolicyTestCase;

class ActionLogPolicyTest extends ResourcePolicyTestCase
{
    protected const GLOBAL_LIST_ARGUMENTS = [ActionLog::class];
    protected const SCOPED_LIST = false;
    protected const SYSTEM_ONLY = ['archive', 'bulkArchive', 'delete', 'bulkDelete'];

    public function test_system_role_can_list_logs_with_or_without_a_project(): void
    {
        $actor = User::factory()->create();
        $project = $this->createLogProject($actor);
        $globalLog = ActionLog::factory()->create();
        $projectLog = ActionLog::factory()->create();
        $this->linkProject($projectLog, $project);

        $this->attachSystemRole($actor, [ActionLogPermissions::list->value]);

        $this->assertTrue(Gate::forUser($actor)->allows('viewAny', ActionLog::class));
        $this->assertEqualsCanonicalizing(
            [$globalLog->getKey(), $projectLog->getKey()],
            $this->listableLogIds($actor),
        );
    }

    public function test_project_roles_can_list_only_logs_whose_projects_are_all_authorized(): void
    {
        $actor = User::factory()->create();
        $projectA = $this->createLogProject($actor);
        $projectB = $this->createLogProject($actor);

        $logA = ActionLog::factory()->create();
        $logB = ActionLog::factory()->create();
        $moveLog = ActionLog::factory()->create();
        ActionLog::factory()->create();

        $this->linkProject($logA, $projectA);
        $this->linkProject($logB, $projectB);
        $this->linkProject($moveLog, $projectA, Context::source);
        $this->linkProject($moveLog, $projectB, Context::destination);

        $this->attachProjectRole($actor, $projectA, [ActionLogPermissions::list->value]);

        $this->assertTrue(Gate::forUser($actor)->allows('viewAny', ActionLog::class));
        $this->assertSame([$logA->getKey()], $this->listableLogIds($actor));

        $this->attachProjectRole($actor, $projectB, [ActionLogPermissions::list->value]);

        $this->assertEqualsCanonicalizing(
            [$logA->getKey(), $logB->getKey(), $moveLog->getKey()],
            $this->listableLogIds($actor),
        );
    }

    public function test_role_without_list_permission_cannot_list_logs(): void
    {
        $actor = User::factory()->create();
        ActionLog::factory()->create();

        $this->assertFalse(Gate::forUser($actor)->allows('viewAny', ActionLog::class));
        $this->assertSame([], $this->listableLogIds($actor));

        $this->attachSystemRole($actor, [ActionLogPermissions::view->value]);

        $this->assertFalse(Gate::forUser($actor)->allows('viewAny', ActionLog::class));
        $this->assertSame([], $this->listableLogIds($actor));
    }

    public function test_system_role_can_view_logs_with_or_without_a_project(): void
    {
        $actor = User::factory()->create();
        $project = $this->createLogProject($actor);
        $globalLog = ActionLog::factory()->create();
        $projectLog = ActionLog::factory()->create();
        $this->linkProject($projectLog, $project);

        $this->attachSystemRole($actor, [ActionLogPermissions::view->value]);

        $this->assertTrue(Gate::forUser($actor)->allows('view', $globalLog));
        $this->assertTrue(Gate::forUser($actor)->allows('view', $projectLog));
    }

    public function test_project_roles_can_view_only_logs_whose_projects_are_all_authorized(): void
    {
        $actor = User::factory()->create();
        $projectA = $this->createLogProject($actor);
        $projectB = $this->createLogProject($actor);

        $globalLog = ActionLog::factory()->create();
        $logA = ActionLog::factory()->create();
        $logB = ActionLog::factory()->create();
        $moveLog = ActionLog::factory()->create();

        $this->linkProject($logA, $projectA);
        $this->linkProject($logB, $projectB);
        $this->linkProject($moveLog, $projectA, Context::source);
        $this->linkProject($moveLog, $projectB, Context::destination);

        $this->attachProjectRole($actor, $projectA, [ActionLogPermissions::view->value]);

        $this->assertTrue(Gate::forUser($actor)->allows('view', $logA));
        $this->assertFalse(Gate::forUser($actor)->allows('view', $logB));
        $this->assertFalse(Gate::forUser($actor)->allows('view', $moveLog));
        $this->assertFalse(Gate::forUser($actor)->allows('view', $globalLog));

        $this->attachProjectRole($actor, $projectB, [ActionLogPermissions::view->value]);

        $this->assertTrue(Gate::forUser($actor)->allows('view', $logB));
        $this->assertTrue(Gate::forUser($actor)->allows('view', $moveLog));
        $this->assertFalse(Gate::forUser($actor)->allows('view', $globalLog));
    }

    public function test_listing_permission_does_not_grant_access_to_log_details(): void
    {
        $actor = User::factory()->create();
        $log = ActionLog::factory()->create();

        $this->assertFalse(Gate::forUser($actor)->allows('view', $log));

        $this->attachSystemRole($actor, [ActionLogPermissions::list->value]);

        $this->assertTrue(Gate::forUser($actor)->allows('viewAny', ActionLog::class));
        $this->assertFalse(Gate::forUser($actor)->allows('view', $log));
    }

    public function test_historical_project_id_is_used_when_the_live_reference_is_missing(): void
    {
        $actor = User::factory()->create();
        $project = $this->createLogProject($actor);
        $log = ActionLog::factory()->create();

        $this->linkProject($log, $project);
        $log->projectsAtAction()->update(['project_id' => null]);

        $this->attachProjectRole(
            $actor,
            $project,
            [ActionLogPermissions::list->value, ActionLogPermissions::view->value],
        );

        $this->assertSame([$log->getKey()], $this->listableLogIds($actor));
        $this->assertTrue(Gate::forUser($actor)->allows('view', $log));
    }

    public function test_api_lists_only_allowed_logs_and_checks_the_viewed_log(): void
    {
        $actor = User::factory()->create(['active' => true]);
        $projectA = $this->createLogProject($actor);
        $projectB = $this->createLogProject($actor);
        $logA = ActionLog::factory()->create(['target_type' => null, 'target_id' => null]);
        $logB = ActionLog::factory()->create(['target_type' => null, 'target_id' => null]);
        $globalLog = ActionLog::factory()->create(['target_type' => null, 'target_id' => null]);
        $this->linkProject($logA, $projectA);
        $this->linkProject($logB, $projectB);
        $this->attachProjectRole($actor, $projectA, [ActionLogPermissions::list->value]);

        $this->actingAs($actor, 'sanctum');
        $this->getJson(route('logs.list', ['per_page' => 1]))
            ->assertOk()
            ->assertJsonPath('data.list.0.id', $logA->id)
            ->assertJsonPath('meta.total', 1);
        $this->getJson(route('logs.view', ['log' => $logA->id]))->assertForbidden();

        $this->attachProjectRole($actor, $projectA, [ActionLogPermissions::view->value]);

        $this->getJson(route('logs.view', ['log' => $logA->id]))->assertOk();
        $this->getJson(route('logs.view', ['log' => $logB->id]))->assertForbidden();
        $this->getJson(route('logs.view', ['log' => $globalLog->id]))->assertForbidden();
    }

    public function test_archive_endpoint_requires_bulk_archive_permission(): void
    {
        $actor = User::factory()->create(['active' => true]);
        $this->attachSystemRole($actor, [ActionLogPermissions::archive->value]);

        $this->actingAs($actor, 'sanctum');
        $this->postJson(route('logs.archive'), ['date' => '2000-01-01'])->assertForbidden();

        $this->attachSystemRole($actor, [ActionLogPermissions::bulkArchive->value]);
        $this->postJson(route('logs.archive'), ['date' => '2000-01-01'])->assertOk();

        Queue::fake();
        ActionLog::factory()->create(['created_at' => '1999-12-31 00:00:00']);
        $this->postJson(route('logs.archive'), ['date' => '2000-01-01'])->assertAccepted();
        Queue::assertPushed(ArchiveActionLogsJob::class);
    }

    private function createLogProject(User $creator): Project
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

    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', 'actionLogs:list', ['actionLogs:view']],
            'view' => ['view', 'actionLogs:view', ['actionLogs:list']],
            'archive' => ['archive', 'actionLogs:archive', ['actionLogs:bulk-archive']],
            'bulkArchive' => ['bulkArchive', 'actionLogs:bulk-archive', ['actionLogs:archive']],
            'delete' => ['delete', 'actionLogs:delete', ['actionLogs:bulk-delete']],
            'bulkDelete' => ['bulkDelete', 'actionLogs:bulk-delete', ['actionLogs:delete']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        if (in_array($ability, ['bulkDelete', 'bulkArchive'], true)) {
            return [ActionLog::class];
        }

        $log = ActionLog::factory()->create();
        $this->linkProject($log, $project);

        return [$log];
    }
}
