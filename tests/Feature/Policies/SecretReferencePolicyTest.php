<?php

namespace Tests\Feature\Policies;

use App\Models\SecretReference;
use App\Models\Project;
use Tests\Support\ResourcePolicyTestCase;

class SecretReferencePolicyTest extends ResourcePolicyTestCase
{
    protected const MODEL = SecretReference::class;
    protected const GLOBAL_LIST_ARGUMENTS = [SecretReference::class];
    protected const SYSTEM_ONLY = ['view'];
    protected const SCOPED_LIST = false;
    protected const PROJECT_ROLE_CAN_LIST_GLOBALLY = false;

    public static function abilities(): array
    {
        return [
            'view' => ['view', 'secretReferences:view', ['secretReferences:list', 'secretReferences:update']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        return [SecretReference::factory()->create()];
    }
}
