<?php

namespace Tests\Feature\Policies;

use App\Models\JobRun;
use App\Models\Project;
use App\Models\User;
use App\Models\Job;
use Illuminate\Support\Facades\Gate;
use Tests\Support\ResourcePolicyTestCase;

class JobRunPolicyTest extends ResourcePolicyTestCase
{
    protected const MODEL = JobRun::class;
    protected const GLOBAL_LIST_ARGUMENTS = [JobRun::class];

    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', 'jobRuns:list', ['jobRuns:view']],
            'view' => ['view', 'jobRuns:view', ['jobRuns:list']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        if ($ability === 'view') {
            return [JobRun::factory()->for(Job::factory()->for($project), 'job')->create()];
        }

        return parent::arguments($ability, $project);
    }

    public function test_list_accepts_explicit_null_and_omitted_project(): void
    {
        $user = User::factory()->create();
        $this->attachProjectRole($user, $this->createProject(), ['jobRuns:list']);
        $gate = Gate::forUser($user);

        $this->assertTrue($gate->allows('viewAny', [JobRun::class, null]));
        $this->assertTrue($gate->allows('viewAny', JobRun::class));
    }

    public function test_history_remains_accessible_after_source_soft_deletion(): void
    {
        $project = $this->createProject();
        [$record] = $this->arguments('view', $project);
        $record->job->delete();
        $actor = User::factory()->create();
        $this->attachProjectRole($actor, $project, ['jobRuns:view']);

        $this->assertTrue(Gate::forUser($actor)->allows('view', $record->fresh()));
    }
}
