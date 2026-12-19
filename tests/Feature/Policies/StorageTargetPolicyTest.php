<?php

namespace Tests\Feature\Policies;

use App\Models\Project;
use App\Models\Repository;
use App\Models\StorageTarget;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\Support\ResourcePolicyTestCase;

class StorageTargetPolicyTest extends ResourcePolicyTestCase
{
    protected const MODEL = StorageTarget::class;

    public static function abilities(): array
    {
        return [
            'view' => ['view', 'repositories:view', ['repositories:update']],
            'update' => ['update', 'repositories:update', ['repositories:view']],
            'attach' => ['attachToRepository', 'repositories:update', ['repositories:view']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        $repository = Repository::factory()->for($project)->create();
        if ($ability === 'attachToRepository') {
            return [StorageTarget::class, $repository];
        }

        $this->actingAs(User::factory()->create());
        return [$repository->storageTargets()->create([
            'path' => '/backup', 'label' => 'Backups', 'backend_type' => 'local',
        ])];
    }

    public function test_mount_is_readable_only_by_its_owner_and_cannot_be_reattached(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->attachSystemRole($other, ['repositories:*']);
        $target = new StorageTarget(['target_type' => 'host_mount']);
        $target->owner()->associate($owner);

        $this->assertTrue(Gate::forUser($owner)->allows('view', $target));
        $this->assertFalse(Gate::forUser($other)->allows('view', $target));
        $this->assertFalse(Gate::forUser($owner)->allows('update', $target));

        [$repoTarget] = $this->arguments('update', $this->createProject());
        $this->assertFalse(Gate::forUser($other)->allows('update', [$repoTarget, ['owner_id' => $owner->id]]));
    }
}
