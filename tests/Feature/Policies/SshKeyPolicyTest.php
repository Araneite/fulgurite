<?php

namespace Tests\Feature\Policies;

use App\Models\SshKey;
use App\Models\Project;
use Tests\Support\ResourcePolicyTestCase;

class SshKeyPolicyTest extends ResourcePolicyTestCase
{
    protected const MODEL = SshKey::class;
    protected const GLOBAL_LIST_ARGUMENTS = [SshKey::class];
    protected const SYSTEM_ONLY = ['view'];
    protected const SCOPED_LIST = false;
    protected const PROJECT_ROLE_CAN_LIST_GLOBALLY = false;

    public static function abilities(): array
    {
        return [
            'list' => ['viewAny', 'sshKeys:list', ['sshKeys:view', 'sshKeys:update']],
            'view' => ['view', 'sshKeys:view', ['sshKeys:list', 'sshKeys:update']],
        ];
    }

    protected function arguments(string $ability, Project $project): array
    {
        return [SshKey::factory()->create()];
    }
}
