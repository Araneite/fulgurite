<?php

namespace Tests\Feature\Policies;

use App\Models\Job;
use App\Models\JobSchedule;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ResourcePolicyTestCase;

class JobSchedulePolicyTest extends ResourcePolicyTestCase
{
    protected const MODEL = JobSchedule::class;
    protected const GLOBAL_LIST_ARGUMENTS = [JobSchedule::class];

    public static function abilities(): array
    {
        return [
            ['viewAny', 'jobSchedules:list', ['jobSchedules:view']],
            ['view', 'jobSchedules:view', ['jobSchedules:list']],
            ['create', 'jobSchedules:create', ['jobSchedules:update']],
            ['update', 'jobSchedules:update', ['jobSchedules:create']],
            ['enable', 'jobSchedules:enable', ['jobSchedules:update', 'jobs:enable']],
            ['disable', 'jobSchedules:disable', ['jobSchedules:update', 'jobs:disable']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        if (in_array($ability, ['viewAny', 'create'], true)) {
            return parent::arguments($ability, $project);
        }

        return [JobSchedule::factory()->for($project)->create(['enabled' => false])];
    }

    public static function scopes(): array
    {
        return [[true], [false]];
    }

    public function test_execution_requires_an_enabled_schedule_and_an_enabled_job(): void
    {
        $project = $this->createProject();
        $schedule = JobSchedule::factory()->for($project)->create(['enabled' => true]);
        $enabled = Job::factory()->for($project)->create(['enabled' => true]);
        $disabled = Job::factory()->copy()->for($project)->create(['enabled' => false]);
        $enabled->jobable->update(['schedule_enabled' => false]);
        $disabled->jobable->update(['schedule_enabled' => true]);
        $schedule->attachJob($enabled);
        $schedule->attachJob($disabled);
        $this->assertSame([$enabled->id], $schedule->enabledJobsForExecution()->get()->modelKeys());
        $schedule->update(['enabled' => false]);
        $this->assertFalse($schedule->enabledJobsForExecution()->exists());
        $this->assertCount(2, $schedule->jobs()->get());
    }

    #[DataProvider('scopes')]
    public function test_schedule_links_require_each_permission_and_matching_project(bool $system): void
    {
        $project = $this->createProject();
        $schedule = JobSchedule::factory()->for($project)->create(['enabled' => true]);
        $job = Job::factory()->for($project)->create();
        $other = Job::factory()->for($this->createProject())->create();
        $schedule->attachJob($job);
        foreach ([
            ['attachJob', ['jobSchedules:attach-job', 'jobs:update', 'jobs:enable']],
            ['detachJob', ['jobSchedules:detach-job', 'jobs:update']],
        ] as [$ability, $required]) {
            $grants = [$required, ['jobSchedules:*', 'jobs:*'], [], ['jobs:run'], ['jobSchedules:update']];
            foreach ($required as $permission) {
                $grants[] = array_diff($required, [$permission]);
            }
            foreach ($grants as $index => $permissions) {
                $actor = User::factory()->create();
                if ($system) {
                    $this->attachSystemRole($actor, array_values($permissions));
                } else {
                    $this->attachProjectRole($actor, $project, array_values($permissions));
                }
                $gate = Gate::forUser($actor);
                $this->assertSame($index < 2, $gate->allows($ability, [$schedule, $job]));
                $this->assertFalse($gate->allows($ability, [$schedule, $other]));
            }
        }
    }

    public function test_active_timing_changes_require_automatic_execution_authority(): void
    {
        $project = $this->createProject();
        $schedule = JobSchedule::factory()->for($project)->create(['enabled' => true]);
        $actor = User::factory()->create();
        $this->attachProjectRole($actor, $project, ['jobSchedules:update', 'jobs:run']);
        $gate = Gate::forUser($actor);
        $this->assertFalse($gate->allows('update', [$schedule, ['timezone' => 'UTC']]));
        $this->attachProjectRole($actor, $project, ['jobs:enable']);
        $this->assertTrue($gate->allows('update', [$schedule, ['timezone' => 'UTC']]));
        $this->assertFalse($gate->allows('update', [$schedule, ['enabled' => true]]));
    }
}
