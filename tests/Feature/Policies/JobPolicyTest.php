<?php

namespace Tests\Feature\Policies;

use App\Models\Job;
use App\Models\BackupJob;
use App\Models\Host;
use App\Models\JobSchedule;
use App\Models\Repository;
use App\Models\SecretReference;
use App\Models\RetentionPolicy;
use App\Models\User;
use App\Enums\Secret\SecretRefUsage;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ResourcePolicyTestCase;

class JobPolicyTest extends ResourcePolicyTestCase
{
    protected const MODEL = Job::class;
    protected const GLOBAL_LIST_ARGUMENTS = [Job::class, null];

    public static function configurationGrants(): array
    {
        return [
            'project exact' => [false, false], 'system exact' => [true, false],
            'project wildcard' => [false, true], 'system wildcard' => [true, true],
        ];
    }

    #[DataProvider('configurationGrants')]
    public function test_create_configured_backup_requires_all_grants_in_the_consumer_project(bool $system, bool $wildcard): void
    {
        $project = $this->createProject();
        $other = $this->createProject();
        $host = Host::factory()->for($project)->create();
        $repository = Repository::factory()->for($project)->create();
        $policy = RetentionPolicy::factory()->for($project)->create(['is_system' => false, 'is_active' => true]);
        $draft = new Job(['project_id' => $project->id, 'jobable_type' => 'backup',
            'source_host_id' => $host->id, 'destination_repo_id' => $repository->id, 'enabled' => false]);
        $configuration = new BackupJob(['retention_policy_id' => $policy->id]);
        $arguments = [Job::class, $project, $draft, $configuration];
        $create = $wildcard ? 'jobs:*' : 'jobs:create';
        $use = $wildcard ? 'retentionPolicies:*' : 'retentionPolicies:use-in-job';
        foreach ([[], [$create], [$use], ['jobs:update', $use], [$create, $use]] as $permissions) {
            $actor = User::factory()->create();
            if ($system) {
                $this->attachSystemRole($actor, $permissions);
            } else {
                $this->attachProjectRole($actor, $other, [$create, $use]);
                $this->attachProjectRole($actor, $project, $permissions);
            }
            $this->assertSame($permissions === [$create, $use], Gate::forUser($actor)->allows('createConfigured', $arguments));
        }
        $gate = Gate::forUser($actor);
        $draft->enabled = true;
        $this->assertSame($wildcard, $gate->allows('createConfigured', $arguments));
        $draft->enabled = false;
        $draft->destination_repo_id = Repository::factory()->for($other)->create()->id;
        $this->assertFalse($gate->allows('createConfigured', $arguments));
    }

    public function test_changing_a_scheduled_backup_requires_automatic_execution_and_retention_grants(): void
    {
        $project = $this->createProject();
        $job = Job::factory()->for($project)->create();
        $job->jobable->update(['retention_enabled' => true]);
        $schedule = JobSchedule::factory()->for($project)->create(['enabled' => true]);
        $schedule->attachJob($job);
        $actor = User::factory()->create();
        $this->attachProjectRole($actor, $project, ['jobs:update', 'jobs:run']);
        $gate = Gate::forUser($actor);
        $disable = [$job, [], ['retention_enabled' => false]];
        $this->assertFalse($gate->allows('updateConfiguration', $disable));
        $this->assertTrue($gate->allows('updateConfiguration', [$job, [], ['description' => 'Weekly backup']]));
        $this->attachProjectRole($actor, $project, ['jobs:enable']);
        $this->assertFalse($gate->allows('updateConfiguration', $disable));
        $this->attachProjectRole($actor, $project, ['retentionPolicies:override-in-job']);
        $this->assertTrue($gate->allows('updateConfiguration', $disable));
        $this->assertFalse($gate->allows('updateConfiguration', [$job, [], ['schedule_enabled' => true]]));
        $this->assertFalse($gate->allows('update', [$job, ['enabled' => true]]));
    }

    public function test_copy_uses_only_credentials_associated_with_its_resources(): void
    {
        $project = $this->createProject();
        $job = Job::factory()->for($project)->copy()->create();
        $source = $job->sourceHost;
        $source->sshKey->privateKeyReference->update(['usage' => SecretRefUsage::privateKey]);
        $copy = $job->jobable;
        $destination = Repository::factory()->for($project)->create();
        $reference = SecretReference::factory()->for($destination, 'owner')->create(['usage' => SecretRefUsage::repositoryPassword]);
        $jobChanges = ['destination_repo_id' => $destination->id];
        $changes = [
            'src_ssh_key_ref' => $source->ssh_key_id,
            'repo_dest_password_ref' => $reference->id,
            'dest_ssh_key_ref' => $copy->host->ssh_key_id,
        ];
        $actor = User::factory()->create();
        $this->attachProjectRole($actor, $project, ['jobs:update']);
        $gate = Gate::forUser($actor);
        $this->assertTrue($gate->allows('updateConfiguration', [$job, $jobChanges, $changes]));
        $other = Host::factory()->for($project)->create();
        foreach ([
            ['src_ssh_key_ref' => $other->ssh_key_id],
            ['dest_sudo_password_ref' => $other->sudo_pass_ref],
            ['repo_src_password_ref' => $other->sudo_pass_ref],
            ['host_id' => Host::factory()->for($this->createProject())->create()->id],
        ] as $invalid) {
            $this->assertFalse($gate->allows('updateConfiguration', [$job, $jobChanges, array_replace($changes, $invalid)]));
        }
    }

    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', 'jobs:list', ['jobs:view']],
            'view' => ['view', 'jobs:view', ['jobs:list']],
            'create' => ['create', 'jobs:create', ['jobs:view']],
            'update' => ['update', 'jobs:update', ['jobs:view']],
            'delete' => ['delete', 'jobs:delete', ['jobs:view']],
            'restore' => ['restore', 'jobs:restore', ['jobs:view']],
            'forceDelete' => ['forceDelete', 'jobs:force-delete', ['jobs:view']],
            'run' => ['run', 'jobs:run', ['jobs:enable', 'jobs:disable', 'jobs:update']],
            'enable' => ['enable', 'jobs:enable', ['jobs:run', 'jobs:disable', 'jobs:update']],
            'disable' => ['disable', 'jobs:disable', ['jobs:run', 'jobs:enable', 'jobs:update']],
        ];
    }
}
