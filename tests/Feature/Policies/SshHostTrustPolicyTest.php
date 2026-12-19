<?php

namespace Tests\Feature\Policies;

use App\Models\SshHostTrust;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use DomainException;
use Tests\Support\ResourcePolicyTestCase;

class SshHostTrustPolicyTest extends ResourcePolicyTestCase
{
    protected const MODEL = SshHostTrust::class;
    protected const GLOBAL_LIST_ARGUMENTS = [SshHostTrust::class];

    public static function abilities(): array
    {
        return [
            'list' => ['viewAny', 'sshHostTrusts:list', ['sshHostTrusts:view', 'sshHostTrusts:update']],
            'view' => ['view', 'sshHostTrusts:view', ['sshHostTrusts:list', 'sshHostTrusts:update']],
            'approve' => ['approve', 'sshHostTrusts:approve', ['sshHostTrusts:reject', 'sshHostTrusts:update']],
            'reject' => ['reject', 'sshHostTrusts:reject', ['sshHostTrusts:approve', 'sshHostTrusts:update']],
        ];
    }

    public function test_rejected_detection_requires_a_new_fingerprint_before_another_decision(): void
    {
        $trust = SshHostTrust::factory()->create();
        $actor = User::factory()->create();
        $this->attachProjectRole($actor, $trust->project, ['sshHostTrusts:*']);
        $gate = Gate::forUser($actor);
        $fingerprint = $trust->detected_fingerprint;
        $type = $trust->detected_key_type;
        $gate->authorize('reject', $trust);
        $trust->rejectDetectedFingerprint($type, $fingerprint);

        $this->assertNotNull($trust->rejected_at);
        $this->assertFalse($trust->trustsFingerprint($fingerprint));
        $this->assertFalse($gate->allows('approve', $trust));
        $this->assertFalse($gate->allows('reject', $trust));

        $trust->update(['detected_fingerprint' => 'new-fingerprint']);
        $this->assertNull($trust->rejected_at);
        $this->assertTrue($gate->allows('approve', $trust));

        $this->expectException(DomainException::class);
        $trust->rejectDetectedFingerprint($type, $fingerprint);
    }
}
