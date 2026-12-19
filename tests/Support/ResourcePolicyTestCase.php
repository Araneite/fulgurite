<?php

namespace Tests\Support;

use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;

abstract class ResourcePolicyTestCase extends PolicyTestCase
{
    protected const SYSTEM_ONLY = ['forceDelete'];

    protected const SCOPED_LIST = true;
    protected const PROJECT_ROLE_CAN_LIST_GLOBALLY = true;

    abstract public static function abilities(): array;

    #[DataProvider('abilities')]
    public function test_system_role_permissions(string $ability, string $permission, array $different): void
    {
        $this->checkPermissions($ability, $permission, $different, system: true);
    }

    #[DataProvider('abilities')]
    public function test_project_role_permissions(string $ability, string $permission, array $different): void
    {
        $this->checkPermissions($ability, $permission, $different, system: false);
    }

    private function checkPermissions(string $ability, string $permission, array $different, bool $system): void
    {
        $project = $this->createProject();
        $other = $this->createProject();
        $globalListOnly = $ability === 'viewAny' && !static::SCOPED_LIST;
        if (!$globalListOnly) {
            $target = $this->arguments($ability, $project);
            $otherTarget = $this->arguments($ability, $other);
        }
        $wildcard = explode(':', $permission)[0].':*';

        foreach ([null, ...$different, $permission, $wildcard] as $grant) {
            $actor = User::factory()->create();
            $permissions = $grant === null ? [] : [$grant];
            if ($system) {
                $this->attachSystemRole($actor, $permissions);
            } else {
                $this->attachProjectRole($actor, $project, $permissions);
            }
            $gate = Gate::forUser($actor);
            $matches = in_array($grant, [$permission, $wildcard], true);
            $message = $grant ?? 'empty permissions';

            if ($ability === 'viewAny') {
                $canList = $system || static::PROJECT_ROLE_CAN_LIST_GLOBALLY;
                $this->assertSame($matches && $canList, $gate->allows($ability, static::GLOBAL_LIST_ARGUMENTS), $message);
            }

            if (!$globalListOnly) {
                $canAct = $system || !in_array($ability, static::SYSTEM_ONLY, true);
                $this->assertSame($matches && $canAct, $gate->allows($ability, $target), $message);
                $this->assertSame($matches && $system, $gate->allows($ability, $otherTarget), $message);
            }
        }
    }

    protected function arguments(string $ability, Project $project): array
    {
        if (in_array($ability, ['viewAny', 'create'], true)) {
            return [static::MODEL, $project];
        }

        return [static::MODEL::factory()->for($project)->create()];
    }
}
