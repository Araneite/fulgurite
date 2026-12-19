<?php

namespace Tests\Feature\Policies;

use App\Models\Billing\Customer;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\Support\ResourcePolicyTestCase;

class CustomerPolicyTest extends ResourcePolicyTestCase
{
    protected const GLOBAL_LIST_ARGUMENTS = [Customer::class];
    protected const SCOPED_LIST = false;
    protected const SYSTEM_ONLY = [];

    public function test_view_requires_one_linked_project_and_mutations_require_all_linked_projects(): void
    {
        $actor = User::factory()->create();
        $first = $this->createProject();
        $second = $this->createProject();
        $customer = Customer::create(['name' => 'Shared customer', 'slug' => 'shared-customer']);
        $customer->projects()->saveMany([$first, $second]);
        $projectIds = [$first->getKey(), $second->getKey()];
        $gate = Gate::forUser($actor);

        $this->attachProjectRole($actor, $first, ['customers:*']);
        $this->assertTrue($gate->allows('view', $customer));
        $this->assertFalse($gate->allows('create', [Customer::class, $projectIds]));
        $this->assertFalse($gate->allows('update', $customer));

        $this->attachProjectRole($actor, $second, ['customers:*']);
        $this->assertTrue($gate->allows('create', [Customer::class, $projectIds]));
        $this->assertTrue($gate->allows('update', $customer));
    }


    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', 'customers:list', ['customers:view']],
            'view' => ['view', 'customers:view', ['customers:list']],
            'create' => ['create', 'customers:create', ['customers:view']],
            'update' => ['update', 'customers:update', ['customers:view']],
            'delete' => ['delete', 'customers:delete', ['customers:view']],
            'restore' => ['restore', 'customers:restore', ['customers:view']],
            'forceDelete' => ['forceDelete', 'customers:force-delete', ['customers:view']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        if ($ability === 'create') {
            return [Customer::class, [$project->getKey()]];
        }

        $customer = Customer::create(['name' => $project->name, 'slug' => 'customer-'.$project->getKey()]);
        $customer->projects()->save($project);

        return [$customer];
    }
}
