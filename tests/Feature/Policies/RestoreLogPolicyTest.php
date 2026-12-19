<?php

namespace Tests\Feature\Policies;

use App\Models\RestoreLog;
use App\Models\Project;
use App\Models\User;
use App\Models\Repository;
use Illuminate\Support\Facades\Gate;
use Tests\Support\ResourcePolicyTestCase;

class RestoreLogPolicyTest extends ResourcePolicyTestCase
{
    protected const MODEL = RestoreLog::class;
    protected const GLOBAL_LIST_ARGUMENTS = [RestoreLog::class];

    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', 'restoreLogs:list', ['restoreLogs:view']],
            'view' => ['view', 'restoreLogs:view', ['restoreLogs:list']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        if ($ability === 'view') {
            return [RestoreLog::factory()->for(Repository::factory()->for($project), 'repository')->create()];
        }

        return parent::arguments($ability, $project);
    }

    public function test_list_accepts_explicit_null_and_omitted_project(): void
    {
        $user = User::factory()->create();
        $this->attachProjectRole($user, $this->createProject(), ['restoreLogs:list']);
        $gate = Gate::forUser($user);

        $this->assertTrue($gate->allows('viewAny', [RestoreLog::class, null]));
        $this->assertTrue($gate->allows('viewAny', RestoreLog::class));
    }

    public function test_history_remains_accessible_after_source_soft_deletion(): void
    {
        $project = $this->createProject();
        [$record] = $this->arguments('view', $project);
        $record->repository->delete();
        $actor = User::factory()->create();
        $this->attachProjectRole($actor, $project, ['restoreLogs:view']);

        $this->assertTrue(Gate::forUser($actor)->allows('view', $record->fresh()));
    }
}
