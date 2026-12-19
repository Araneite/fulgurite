<?php

namespace Tests\Feature\Policies;

use App\Models\Host;
use Tests\Support\ResourcePolicyTestCase;

class HostPolicyTest extends ResourcePolicyTestCase
{
    protected const MODEL = Host::class;
    protected const GLOBAL_LIST_ARGUMENTS = [Host::class];

    public static function abilities(): array
    {
        return [
            'viewAny' => ['viewAny', 'hosts:list', ['hosts:view']],
            'view' => ['view', 'hosts:view', ['hosts:list']],
            'create' => ['create', 'hosts:create', ['hosts:view']],
            'update' => ['update', 'hosts:update', ['hosts:view']],
            'delete' => ['delete', 'hosts:delete', ['hosts:view']],
            'restore' => ['restore', 'hosts:restore', ['hosts:view']],
            'forceDelete' => ['forceDelete', 'hosts:force-delete', ['hosts:view']],
            'testConnection' => ['testConnection', 'hosts:test-connection', ['hosts:view']],
            'restoreSnapshot' => ['restoreSnapshot', 'repositories:restore-snapshot', ['hosts:*']],
        ];
    }
}
