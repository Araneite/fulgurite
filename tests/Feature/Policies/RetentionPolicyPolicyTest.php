<?php

namespace Tests\Feature\Policies;

use App\Models\RetentionPolicy;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ResourcePolicyTestCase;

class RetentionPolicyPolicyTest extends ResourcePolicyTestCase
{
    protected const MODEL = RetentionPolicy::class;
    protected const GLOBAL_LIST_ARGUMENTS = [RetentionPolicy::class];

    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', 'retentionPolicies:list', ['retentionPolicies:update']],
            'view' => ['view', 'retentionPolicies:view', ['retentionPolicies:list']],
            'create' => ['create', 'retentionPolicies:create', ['retentionPolicies:update']],
            'update' => ['update', 'retentionPolicies:update', ['retentionPolicies:view']],
            'useInJob' => ['useInJob', 'retentionPolicies:use-in-job', ['retentionPolicies:update']],
            'overrideInJob' => ['overrideInJob', 'retentionPolicies:override-in-job', ['retentionPolicies:update']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        if ($ability === 'useInJob') {
            return [RetentionPolicy::factory()->for($project)->create(), $project];
        }
        if ($ability === 'overrideInJob') {
            return [RetentionPolicy::class, $project];
        }

        return parent::arguments($ability, $project);
    }

    public function test_list_accepts_explicit_null_and_omitted_project(): void
    {
        $user = User::factory()->create();
        $this->attachProjectRole($user, $this->createProject(), ['retentionPolicies:list']);
        $gate = Gate::forUser($user);

        $this->assertTrue($gate->allows('viewAny', [RetentionPolicy::class, null]));
        $this->assertTrue($gate->allows('viewAny', RetentionPolicy::class));
    }

    public static function systemConfigurationAbilities(): array
    {
        return [
            ['create', 'retentionPolicies:create'],
            ['update', 'retentionPolicies:update'],
            ['view', 'retentionPolicies:view'],
        ];
    }

    #[DataProvider('systemConfigurationAbilities')]
    public function test_global_configuration_requires_system_permission(string $ability, string $permission): void
    {
        $project = $this->createProject();
        $global = RetentionPolicy::factory()->system()->create(['is_active' => false]);
        $target = $ability === 'create' ? RetentionPolicy::class : $global;
        foreach ([[], ['retentionPolicies:list'], [$permission], ['retentionPolicies:*']] as $grants) {
            $actor = User::factory()->create();
            $this->attachProjectRole($actor, $project, $grants);
            $this->assertFalse(Gate::forUser($actor)->allows($ability, $target));

            $admin = User::factory()->create();
            $this->attachSystemRole($admin, $grants);
            $expected = in_array($permission, $grants, true) || in_array('retentionPolicies:*', $grants, true);
            $this->assertSame($expected, Gate::forUser($admin)->allows($ability, $target));
        }
    }

    public function test_global_templates_are_consumed_in_project_context_but_managed_by_system(): void
    {
        $project = $this->createProject();
        $other = $this->createProject();
        $global = RetentionPolicy::factory()->system()->create();
        $private = RetentionPolicy::factory()->for($other)->create();
        $actor = User::factory()->create();
        $this->attachProjectRole($actor, $project, ['retentionPolicies:*']);
        $gate = Gate::forUser($actor);

        $this->assertTrue($gate->allows('view', [$global, $project]));
        $this->assertFalse($gate->allows('view', $global));
        $this->assertTrue($gate->allows('useInJob', [$global, $project]));
        $this->assertFalse($gate->allows('useInJob', [$global, $other]));
        $this->assertFalse($gate->allows('useInJob', [$private, $project]));
        $this->assertFalse($gate->allows('update', $global));
        $this->assertFalse($gate->allows('create', RetentionPolicy::class));
        $global->update(['is_active' => false]);
        $this->assertFalse($gate->allows('view', [$global, $project]));
        $this->assertFalse($gate->allows('useInJob', [$global, $project]));

        $admin = User::factory()->create();
        $this->attachSystemRole($admin, ['retentionPolicies:*']);
        $system = Gate::forUser($admin);
        $this->assertTrue($system->allows('update', $global));
        $this->assertFalse($system->allows('update', [$global, ['project_id' => $project->id]]));
        $this->assertTrue($system->allows('create', RetentionPolicy::class));
        $this->assertTrue($system->allows('view', $global));
        $this->assertFalse($system->allows('useInJob', [$global, $project]));
        $this->assertFalse($system->allows('useInJob', [$private, $project]));
        $private->delete();
        $this->assertFalse($system->allows('useInJob', [$private, $other]));
    }
}
