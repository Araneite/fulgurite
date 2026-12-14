<?php

namespace Database\Seeders;

use App\Models\AuditIdentityLink;
use App\Models\Logs\ActionLog;
use Illuminate\Database\Seeder;

class AuditIdentityLinkSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $logs = ActionLog::query()
            ->with('user.contact')
            ->where('metadata->seed', 'project-demo')
            ->get();

        foreach ($logs as $log) {
            $user = $log->user;
            if ($user === null) {
                continue;
            }

            AuditIdentityLink::firstOrCreate(
                ['action_log_id' => $log->id],
                [
                    'user_id_snapshot' => $user->id,
                    'actor_identifier' => 'user#'.$user->id,
                    'actor_username_snapshot' => $user->username,
                    'email_encrypted' => $user->email,
                    'first_name_encrypted' => $user->contact?->first_name,
                    'last_name_encrypted' => $user->contact?->last_name,
                    'company_name_encrypted' => null,
                    'purpose' => 'legal_defense',
                    'retention_until' => now()->addYear(),
                    'created_by' => $user->id,
                ],
            );
        }
    }
}
