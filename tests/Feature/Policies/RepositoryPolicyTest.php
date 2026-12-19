<?php

namespace Tests\Feature\Policies;

use App\Enums\Log\RestoreLogDestinationTypes;
use App\Models\Host;
use App\Models\Project;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ResourcePolicyTestCase;

class RepositoryPolicyTest extends ResourcePolicyTestCase
{
    protected const MODEL = Repository::class;
    protected const GLOBAL_LIST_ARGUMENTS = [Repository::class];

    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', 'repositories:list', ['repositories:view']],
            'view' => ['view', 'repositories:view', ['repositories:list']],
            'create' => ['create', 'repositories:create', ['repositories:view']],
            'update' => ['update', 'repositories:update', ['repositories:view']],
            'delete' => ['delete', 'repositories:delete', ['repositories:view']],
            'restore' => ['restore', 'repositories:restore', ['repositories:view']],
            'forceDelete' => ['forceDelete', 'repositories:force-delete', ['repositories:view']],
            'restoreSnapshot' => ['restoreSnapshot', 'repositories:restore-snapshot', ['repositories:restore']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        $arguments = parent::arguments($ability, $project);
        if ($ability === 'restoreSnapshot') {
            $arguments[] = Host::factory()->for($project)->create();
        }

        return $arguments;
    }

    #[DataProvider('snapshotPermissions')]
    public function test_cross_project_snapshot_is_refused_even_with_access_to_both_projects(string $permission): void
    {
        $source = $this->createProject();
        $destination = $this->createProject();
        $targets = [
            Repository::factory()->for($source)->create(),
            Host::factory()->for($destination)->create(),
        ];

        $actor = User::factory()->create();
        $this->attachProjectRole($actor, $source, [$permission]);
        $this->assertFalse(Gate::forUser($actor)->allows('restoreSnapshot', $targets));

        $this->attachProjectRole($actor, $destination, [$permission]);
        $this->assertFalse(Gate::forUser($actor)->allows('restoreSnapshot', $targets));

        $destinationOnly = User::factory()->create();
        $this->attachProjectRole($destinationOnly, $destination, [$permission]);
        $this->assertFalse(Gate::forUser($destinationOnly)->allows('restoreSnapshot', $targets));

        $system = User::factory()->create();
        $this->attachSystemRole($system, [$permission]);
        $this->assertFalse(Gate::forUser($system)->allows('restoreSnapshot', $targets));
    }

    #[DataProvider('snapshotPermissions')]
    public function test_local_restore_requires_an_explicit_destination_type_and_repository_permission(string $permission): void
    {
        $project = $this->createProject();
        $repository = Repository::factory()->for($project)->create();
        $host = Host::factory()->for($project)->create();
        $local = [$repository, null, RestoreLogDestinationTypes::local];
        $actor = User::factory()->create();
        $this->attachProjectRole($actor, $this->createProject(), [$permission]);
        $this->attachProjectRole($actor, $project, ['repositories:restore']);
        $gate = Gate::forUser($actor);
        $this->assertFalse($gate->allows('restoreSnapshot', $local));

        $this->attachProjectRole($actor, $project, [$permission]);
        $this->assertTrue($gate->allows('restoreSnapshot', $local));
        $this->assertFalse($gate->allows('restoreSnapshot', [$repository]));
        $this->assertFalse($gate->allows('restoreSnapshot', [$repository, $host, RestoreLogDestinationTypes::local]));
        $this->assertFalse($gate->allows('restoreSnapshot', [$repository, null, RestoreLogDestinationTypes::remote]));
    }

    public static function snapshotPermissions(): array
    {
        return [['repositories:restore-snapshot'], ['repositories:*']];
    }
}
