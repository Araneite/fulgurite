<?php

namespace Database\Seeders;

use App\Models\Project;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProjectDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        DB::transaction(function () {
            $this->call(CustomerSeeder::class);

            $now = CarbonImmutable::now('UTC');
            $core = $this->seedCoreData($now);
            $assets = $this->seedInfrastructureData($core, $now);
            $this->seedOperationalData($core, $assets, $now);
            $this->seedTemplateData($core, $now);
            $this->seedNotificationData($core, $assets, $now);
            $this->seedMonitoringData($core, $assets, $now);
            $this->seedActionLogs($core, $now);
        });
    }

    private function seedId(string $table, array $keys, array $row): int
    {
        $query = DB::table($table)->where(array_intersect_key($row, array_flip($keys)));

        return $query->value('id') ?? DB::table($table)->insertGetId($row);
    }

    private function seedRows(string $table, array $keys, array $rows): void
    {
        foreach (array_is_list($rows) ? $rows : [$rows] as $row) {
            $identity = array_intersect_key($row, array_flip($keys));

            if (! DB::table($table)->where($identity)->exists()) {
                DB::table($table)->insert($row);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function seedCoreData(CarbonImmutable $now): array
    {
        $adminId = $this->seedId('fg_users', ['username', 'email'], [
            'username' => 'admin',
            'email' => 'admin@fulgurite.local',
            'password' => Hash::make('Admin123!'),
            'admin_notes' => 'Compte principal de demonstration avec acces complet.',
            'suspended_until' => null,
            'suspension_reason' => null,
            'expire_at' => null,
            'active' => true,
            'password_set_at' => $now->subDays(120),
            'last_login' => $now->subMinutes(8),
            'contact_id' => null,
            'user_settings_id' => null,
            'created_by' => null,
            'updated_by' => null,
            'deleted_by' => null,
            'created_at' => $now->subDays(180),
            'updated_at' => $now->subDays(2),
            'deleted_at' => null,
        ]);

        $operatorId = $this->seedId('fg_users', ['username', 'email'], [
            'username' => 'ops_manager',
            'email' => 'ops.manager@fulgurite.local',
            'password' => Hash::make('OpsManager123!'),
            'admin_notes' => 'Responsable des sauvegardes et des restaurations quotidiennes.',
            'suspended_until' => null,
            'suspension_reason' => null,
            'expire_at' => null,
            'active' => true,
            'password_set_at' => $now->subDays(45),
            'last_login' => $now->subHours(3),
            'contact_id' => null,
            'user_settings_id' => null,
            'created_by' => $adminId,
            'updated_by' => $adminId,
            'deleted_by' => null,
            'created_at' => $now->subDays(90),
            'updated_at' => $now->subDay(),
            'deleted_at' => null,
        ]);

        $auditorId = $this->seedId('fg_users', ['username', 'email'], [
            'username' => 'security_audit',
            'email' => 'security.audit@fulgurite.local',
            'password' => Hash::make('Audit123!'),
            'admin_notes' => 'Compte en lecture pour verifier les incidents et les journaux.',
            'suspended_until' => null,
            'suspension_reason' => null,
            'expire_at' => null,
            'active' => true,
            'password_set_at' => $now->subDays(12),
            'last_login' => $now->subDays(1),
            'contact_id' => null,
            'user_settings_id' => null,
            'created_by' => $adminId,
            'updated_by' => $adminId,
            'deleted_by' => null,
            'created_at' => $now->subDays(35),
            'updated_at' => $now->subDays(1),
            'deleted_at' => null,
        ]);

        $acmeId = DB::table('fg_customers')->where('slug', 'acme-corporation')->value('id');
        $northwindId = DB::table('fg_customers')->where('slug', 'northwind-labs')->value('id');
        $projectIds = [];
        foreach ([
            'prod' => ['demo-finance', 'Finance Production', $acmeId, true],
            'stage' => ['demo-staging', 'Applications Staging', $northwindId, true],
            'internal' => ['demo-internal', 'Internal Operations', null, false],
            'reporting' => ['demo-reporting', 'Finance Reporting', $acmeId, false],
        ] as $key => [$slug, $name, $customerId, $statusPageEnabled]) {
            $projectIds[$key] = $this->seedId('fg_projects', ['slug'], [
                'slug' => $slug,
                'name' => $name,
                'description' => "Development fixtures for {$name}.",
                'customer_id' => $customerId,
                'status_page_enabled' => $statusPageEnabled,
                'created_by' => $adminId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $roleIds = [
            'super_admin' => $this->seedId('fg_roles', ['name', 'project_id'], [
                'name' => 'Super Administrator',
                'permissions' => json_encode(['users:*', 'roles:*', 'projects:*', 'invites:*', 'actionLogs:*', 'repos:*', 'hosts:*', 'jobs:*', 'restores:*', 'settings:*', 'customers:*'], JSON_THROW_ON_ERROR),
                'scope' => 'system',
                'project_id' => null,
                'level' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]),
            'operator' => $this->seedId('fg_roles', ['name', 'project_id'], [
                'name' => 'Operations Manager',
                'permissions' => json_encode(['projects:list', 'projects:view', 'repos:view', 'jobs:run', 'jobs:view', 'restores:create'], JSON_THROW_ON_ERROR),
                'scope' => 'project',
                'project_id' => $projectIds['prod'],
                'created_at' => $now,
                'updated_at' => $now,
            ]),
            'auditor' => $this->seedId('fg_roles', ['name', 'project_id'], [
                'name' => 'Security Auditor',
                'permissions' => json_encode(['projects:list', 'projects:view', 'repos:view', 'actionLogs:list', 'actionLogs:view'], JSON_THROW_ON_ERROR),
                'scope' => 'project',
                'project_id' => $projectIds['stage'],
                'created_at' => $now,
                'updated_at' => $now,
            ]),
        ];

        $roleIds['finance_audit'] = $this->seedId('fg_roles', ['name', 'project_id'], [
            'name' => 'Finance Audit Reader',
            'scope' => 'project',
            'project_id' => $projectIds['prod'],
            'permissions' => json_encode(['actionLogs:list', 'actionLogs:view'], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $clientRoleId = $this->seedId('fg_roles', ['name', 'project_id'], [
            'name' => 'Customer',
            'scope' => 'project',
            'project_id' => $projectIds['prod'],
            'permissions' => json_encode(['project-status:view'], JSON_THROW_ON_ERROR),
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        foreach ([
            ['acme_status', 'status@acme.example', 'Camille', 'Finance'],
            ['acme_contact', 'support@acme.example', 'Robin', 'Support'],
        ] as [$username, $email, $firstName, $lastName]) {
            $clientUserId = $this->seedId('fg_users', ['username', 'email'], [
                'username' => $username,
                'email' => $email,
                'password' => Hash::make('CustomerDemo123!'),
                'customer_id' => $acmeId,
                'active' => true,
                'password_set_at' => $now,
                'created_by' => $adminId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $contactId = $this->seedId('fg_contacts', ['user_id'], [
                'user_id' => $clientUserId,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $settingsId = $this->seedId('fg_user_settings', ['user_id'], [
                'user_id' => $clientUserId,
                'preferred_locale' => 'fr_FR',
                'primary_second_factor' => '0',
                'second_factor_methods' => '[]',
                'totp_secret_id' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('fg_users')->where('id', $clientUserId)->whereNull('user_settings_id')->update([
                'contact_id' => $contactId,
                'user_settings_id' => $settingsId,
            ]);

            if ($username === 'acme_status') {
                $this->seedRows('fg_user_roles', ['user_id', 'role_id'], [
                    'user_id' => $clientUserId,
                    'role_id' => $clientRoleId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $contactIds = [
            'admin' => $this->seedId('fg_contacts', ['user_id'], [
                'first_name' => 'Alice',
                'last_name' => 'Martin',
                'phone' => 612345678,
                'phone_extension' => 101,
                'job_title' => 'Platform Administrator',
                'user_id' => $adminId,
                'created_at' => $now->subDays(180),
                'updated_at' => $now->subDays(3),
            ]),
            'operator' => $this->seedId('fg_contacts', ['user_id'], [
                'first_name' => 'Benoit',
                'last_name' => 'Carpentier',
                'phone' => 623456789,
                'phone_extension' => 204,
                'job_title' => 'Backup Operations Lead',
                'user_id' => $operatorId,
                'created_at' => $now->subDays(90),
                'updated_at' => $now->subDays(2),
            ]),
            'auditor' => $this->seedId('fg_contacts', ['user_id'], [
                'first_name' => 'Claire',
                'last_name' => 'Roussel',
                'phone' => 634567891,
                'phone_extension' => 305,
                'job_title' => 'Security Auditor',
                'user_id' => $auditorId,
                'created_at' => $now->subDays(35),
                'updated_at' => $now->subDays(1),
            ]),
        ];

        $settingIds = [
            'admin' => $this->seedId('fg_user_settings', ['user_id'], [
                'preferred_locale' => 'fr_FR',
                'preferred_timezone' => 'Europe/Paris',
                'preferred_start_page' => 'dashboard',
                'repo_scope_mode' => 'all',
                'repo_scope_json' => json_encode(['include' => ['*']], JSON_THROW_ON_ERROR),
                'host_scope_mode' => 'all',
                'host_scope_json' => json_encode(['include' => ['*']], JSON_THROW_ON_ERROR),
                'force_actions_json' => json_encode([], JSON_THROW_ON_ERROR),
                'primary_second_factor' => '0',
                'second_factor_methods' => '[]',
                'totp_enabled' => false,
                'totp_secret_id' => 0,
                'user_id' => $adminId,
                'created_at' => $now->subDays(180),
                'updated_at' => $now->subDays(2),
            ]),
            'operator' => $this->seedId('fg_user_settings', ['user_id'], [
                'preferred_locale' => 'fr_FR',
                'preferred_timezone' => 'Europe/Paris',
                'preferred_start_page' => 'dashboard',
                'repo_scope_mode' => 'subset',
                'repo_scope_json' => json_encode(['include' => ['prod-finance', 'staging-apps']], JSON_THROW_ON_ERROR),
                'host_scope_mode' => 'subset',
                'host_scope_json' => json_encode(['include' => ['prod-node-01', 'staging-node-01']], JSON_THROW_ON_ERROR),
                'force_actions_json' => json_encode([], JSON_THROW_ON_ERROR),
                'primary_second_factor' => '0',
                'second_factor_methods' => '[]',
                'totp_enabled' => false,
                'totp_secret_id' => 0,
                'user_id' => $operatorId,
                'created_at' => $now->subDays(90),
                'updated_at' => $now->subDays(1),
            ]),
            'auditor' => $this->seedId('fg_user_settings', ['user_id'], [
                'preferred_locale' => 'en_US',
                'preferred_timezone' => 'UTC',
                'preferred_start_page' => 'dashboard',
                'repo_scope_mode' => 'all',
                'repo_scope_json' => json_encode(['include' => ['*']], JSON_THROW_ON_ERROR),
                'host_scope_mode' => 'all',
                'host_scope_json' => json_encode(['include' => ['*']], JSON_THROW_ON_ERROR),
                'force_actions_json' => json_encode([], JSON_THROW_ON_ERROR),
                'primary_second_factor' => '0',
                'second_factor_methods' => '[]',
                'totp_enabled' => false,
                'totp_secret_id' => 0,
                'user_id' => $auditorId,
                'created_at' => $now->subDays(35),
                'updated_at' => $now->subDays(1),
            ]),
        ];

        DB::table('fg_users')->where('id', $adminId)->whereNull('user_settings_id')->update([
            'contact_id' => $contactIds['admin'],
            'user_settings_id' => $settingIds['admin'],
            'updated_by' => $adminId,
        ]);

        DB::table('fg_users')->where('id', $operatorId)->whereNull('user_settings_id')->update([
            'contact_id' => $contactIds['operator'],
            'user_settings_id' => $settingIds['operator'],
        ]);

        DB::table('fg_users')->where('id', $auditorId)->whereNull('user_settings_id')->update([
            'contact_id' => $contactIds['auditor'],
            'user_settings_id' => $settingIds['auditor'],
        ]);

        $this->seedRows('fg_user_roles', ['user_id', 'role_id'], [
            [
                'user_id' => $adminId,
                'role_id' => $roleIds['super_admin'],
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => $operatorId,
                'role_id' => $roleIds['operator'],
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => $operatorId,
                'role_id' => $roleIds['finance_audit'],
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => $auditorId,
                'role_id' => $roleIds['auditor'],
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->seedRows('fg_user_invitations', ['token_hash'], [
            'token_hash' => hash('sha256', 'invite-ops-manager'),
            'expires_at' => $now->subDays(25),
            'accepted_at' => $now->subDays(28),
            'revoked_at' => null,
            'email' => 'ops.manager@fulgurite.local',
            'username' => 'ops_manager',
            'payload' => json_encode(['roles' => []], JSON_THROW_ON_ERROR),
            'status' => 'accepted',
            'accepted_user_id' => $operatorId,
            'invited_by' => $adminId,
            'created_at' => $now->subDays(29),
            'updated_at' => $now->subDays(20),
        ]);

        $this->seedRows('fg_active_sessions', ['session_token'], [
            [
                'session_token' => hash('sha256', 'admin-session'),
                'ip_address' => '192.168.10.15',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                'user_id' => $adminId,
                'created_at' => $now->subHours(4),
                'updated_at' => $now->subMinutes(8),
            ],
            [
                'session_token' => hash('sha256', 'ops-session'),
                'ip_address' => '192.168.10.28',
                'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64)',
                'user_id' => $operatorId,
                'created_at' => $now->subHours(9),
                'updated_at' => $now->subHours(3),
            ],
        ]);

        $this->seedRows('fg_activity_logs', ['user_id', 'action'], [
            [
                'username' => 'admin',
                'action' => 'user.created',
                'details' => json_encode(['target' => 'ops_manager', 'channel' => 'manual'], JSON_THROW_ON_ERROR),
                'ip_address' => '192.168.10.15',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                'severity' => 'info',
                'user_id' => $adminId,
                'created_at' => $now->subDays(29),
                'updated_at' => $now->subDays(29),
            ],
            [
                'username' => 'ops_manager',
                'action' => 'backup.run',
                'details' => json_encode(['job' => 'Nightly production backup', 'status' => 'success'], JSON_THROW_ON_ERROR),
                'ip_address' => '192.168.10.28',
                'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64)',
                'severity' => 'info',
                'user_id' => $operatorId,
                'created_at' => $now->subHours(12),
                'updated_at' => $now->subHours(12),
            ],
            [
                'username' => 'security_audit',
                'action' => 'audit.review',
                'details' => json_encode(['scope' => 'alerts', 'result' => 'warning reviewed'], JSON_THROW_ON_ERROR),
                'ip_address' => '192.168.10.44',
                'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_4)',
                'severity' => 'warning',
                'user_id' => $auditorId,
                'created_at' => $now->subDays(1),
                'updated_at' => $now->subDays(1),
            ],
        ]);

        $this->seedRows('fg_login_attempts', ['username', 'scope', 'success', 'ip_address'], [
            [
                'scope'=> 'Internal API',
                'ip_address' => '192.168.10.15',
                'user_agent' => 'Mozilla/5.0 (X11; Linux x86_64)',
                'success' => true,
                'username' => 'admin',
                'created_at' => $now->subMinutes(8),
                'updated_at' => $now->subMinutes(8),
            ],
            [
                'scope'=> 'Internal API',
                'ip_address' => '192.168.10.90',
                'user_agent'=> 'Mozilla/5.0 (X11; Linux x86_64)',
                'success' => false,
                'username' => 'admin',
                'created_at' => $now->subHours(7),
                'updated_at' => $now->subHours(7),
            ],
            [
                'scope'=> 'Public API',
                'ip_address' => '192.168.10.28',
                "user_agent" => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/147.0.0.0 Safari/537.36',
                'success' => true,
                'username' => 'ops_manager',
                'created_at' => $now->subHours(3),
                'updated_at' => $now->subHours(3),
            ],
        ]);

        $this->seedRows('fg_app_settings', ['setting_key'], [
            [
                'setting_key' => 'ui.default_locale',
                'value_format' => 'text',
                'value_text' => 'fr_FR',
                'value_json' => json_encode(['value' => 'fr_FR'], JSON_THROW_ON_ERROR),
                'category' => 'ui',
                'label' => 'Langue par defaut',
                'description' => 'Locale initiale appliquee aux nouveaux comptes.',
                'is_sensitive' => false,
                'is_locked' => false,
                'updated_by' => $adminId,
                'created_at' => $now->subDays(60),
                'updated_at' => $now->subDays(2),
            ],
            [
                'setting_key' => 'security.password_rotation_days',
                'value_format' => 'json',
                'value_text' => '90',
                'value_json' => json_encode(['days' => 90, 'enforced' => true], JSON_THROW_ON_ERROR),
                'category' => 'security',
                'label' => 'Rotation des mots de passe',
                'description' => 'Nombre de jours maximum avant une rotation obligatoire.',
                'is_sensitive' => false,
                'is_locked' => true,
                'updated_by' => $adminId,
                'created_at' => $now->subDays(60),
                'updated_at' => $now->subDays(2),
            ],
        ]);

        return [
            'users' => [
                'admin' => $adminId,
                'operator' => $operatorId,
                'auditor' => $auditorId,
            ],
            'projects' => $projectIds,
        ];
    }

    /**
     * @param array<string, mixed> $core
     * @return array<string, mixed>
     */
    private function seedInfrastructureData(array $core, CarbonImmutable $now): array
    {
        $adminId = $core['users']['admin'];
        $operatorId = $core['users']['operator'];

        $retentionIds = [
            'prod' => $this->seedId('fg_retention_policies', ['name'], [
                'name' => 'Production standard',
                'description' => 'Conserve les snapshots critiques pour les environnements de production.',
                'keep_last' => 14,
                'keep_daily' => 30,
                'keep_weekly' => 12,
                'keep_monthly' => 12,
                'keep_yearly' => 3,
                'prune' => true,
                'is_active' => true,
                'is_system' => true,
                'created_at' => $now->subDays(120),
                'updated_at' => $now->subDays(3),
            ]),
            'stage' => $this->seedId('fg_retention_policies', ['name'], [
                'name' => 'Staging court terme',
                'description' => 'Retention plus legere pour les environnements de validation.',
                'keep_last' => 7,
                'keep_daily' => 10,
                'keep_weekly' => 4,
                'keep_monthly' => 2,
                'keep_yearly' => 0,
                'prune' => true,
                'is_active' => true,
                'is_system' => false,
                'created_at' => $now->subDays(90),
                'updated_at' => $now->subDays(3),
            ]),
        ];

        $repoIds = [
            'prod-finance' => $this->seedId('fg_repos', ['name', 'project_id'], [
                'name' => 'prod-finance',
                'project_id' => $core['projects']['prod'],
                'description' => 'Depot Restic principal pour les donnees finance et reporting.',
                'alert_hours' => 6,
                'enabled' => true,
                'notifications_enabled' => true,
                'notifications_policies' => json_encode(['mail' => ['critical', 'warning'], 'slack' => ['failed']], JSON_THROW_ON_ERROR),
                'created_by' => $adminId,
                'updated_by' => $adminId,
                'deleted_by' => null,
                'created_at' => $now->subDays(100),
                'updated_at' => $now->subHours(6),
            ]),
            'staging-apps' => $this->seedId('fg_repos', ['name', 'project_id'], [
                'name' => 'staging-apps',
                'project_id' => $core['projects']['stage'],
                'description' => 'Depot Restic de preproduction pour les applications internes.',
                'alert_hours' => 12,
                'enabled' => true,
                'notifications_enabled' => false,
                'notifications_policies' => json_encode(['mail' => ['failed']], JSON_THROW_ON_ERROR),
                'created_by' => $adminId,
                'updated_by' => $operatorId,
                'deleted_by' => null,
                'created_at' => $now->subDays(70),
                'updated_at' => $now->subDays(1),
            ]),
        ];

        $secretRefIds = [
            'admin_private_key' => $this->seedId('fg_secret_refs', ['path_ref'], [
                'usage' => 'private_key',
                'provider' => 'vault',
                'path_ref' => 'kv/ssh/admin-prod',
                'owner_type' => 'App\Models\User',
                'owner_id' => $adminId,
                'created_by' => $adminId,
                'updated_by' => $adminId,
                'deleted_by' => null,
                'created_at' => $now->subDays(100),
                'updated_at' => $now->subDays(2),
            ]),
            'ops_private_key' => $this->seedId('fg_secret_refs', ['path_ref'], [
                'usage' => 'private_key',
                'provider' => 'vault',
                'path_ref' => 'kv/ssh/ops-stage',
                'owner_type' => 'App\Models\User',
                'owner_id' => $operatorId,
                'created_by' => $adminId,
                'updated_by' => $operatorId,
                'deleted_by' => null,
                'created_at' => $now->subDays(80),
                'updated_at' => $now->subDays(1),
            ]),
            'prod_repo_password' => $this->seedId('fg_secret_refs', ['path_ref'], [
                'usage' => 'repo_password',
                'provider' => 'vault',
                'path_ref' => 'kv/repos/prod-finance/password',
                'owner_type' => 'App\Models\Repos',
                'owner_id' => $repoIds['prod-finance'],
                'created_by' => $adminId,
                'updated_by' => $adminId,
                'deleted_by' => null,
                'created_at' => $now->subDays(100),
                'updated_at' => $now->subDays(2),
            ]),
            'staging_repo_password' => $this->seedId('fg_secret_refs', ['path_ref'], [
                'usage' => 'repo_password',
                'provider' => 'vault',
                'path_ref' => 'kv/repos/staging-apps/password',
                'owner_type' => 'App\Models\Repos',
                'owner_id' => $repoIds['staging-apps'],
                'created_by' => $adminId,
                'updated_by' => $operatorId,
                'deleted_by' => null,
                'created_at' => $now->subDays(70),
                'updated_at' => $now->subDays(1),
            ]),
            'sudo_prod' => $this->seedId('fg_secret_refs', ['path_ref'], [
                'usage' => 'sudo_password',
                'provider' => 'vault',
                'path_ref' => 'kv/hosts/prod-node-01/sudo',
                'owner_type' => 'App\Models\User',
                'owner_id' => $adminId,
                'created_by' => $adminId,
                'updated_by' => $adminId,
                'deleted_by' => null,
                'created_at' => $now->subDays(100),
                'updated_at' => $now->subDays(2),
            ]),
            'sudo_stage' => $this->seedId('fg_secret_refs', ['path_ref'], [
                'usage' => 'sudo_password',
                'provider' => 'vault',
                'path_ref' => 'kv/hosts/staging-node-01/sudo',
                'owner_type' => 'App\Models\User',
                'owner_id' => $operatorId,
                'created_by' => $adminId,
                'updated_by' => $operatorId,
                'deleted_by' => null,
                'created_at' => $now->subDays(70),
                'updated_at' => $now->subDays(1),
            ]),
            'approved_host_key' => $this->seedId('fg_secret_refs', ['path_ref'], [
                'usage' => 'private_key',
                'provider' => 'known_hosts',
                'path_ref' => 'known_hosts/prod-node-01/approved',
                'owner_type' => 'App\Models\User',
                'owner_id' => $adminId,
                'created_by' => $adminId,
                'updated_by' => $adminId,
                'deleted_by' => null,
                'created_at' => $now->subDays(60),
                'updated_at' => $now->subDays(2),
            ]),
            'detected_host_key' => $this->seedId('fg_secret_refs', ['path_ref'], [
                'usage' => 'private_key',
                'provider' => 'known_hosts',
                'path_ref' => 'known_hosts/prod-node-01/detected',
                'owner_type' => 'App\Models\User',
                'owner_id' => $adminId,
                'created_by' => $adminId,
                'updated_by' => $adminId,
                'deleted_by' => null,
                'created_at' => $now->subDays(1),
                'updated_at' => $now->subDays(1),
            ]),
        ];

        $sshKeyIds = [
            'prod' => $this->seedId('fg_ssh_keys', ['name'], [
                'name' => 'prod-admin-key',
                'description' => 'Cle publique pour les noeuds de production.',
                'public_key' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIFulguriteProdKey admin@fulgurite.local',
                'checksum_public_key' => hash('sha256', 'prod-admin-key'),
                'private_key_ref' => $secretRefIds['admin_private_key'],
                'created_at' => $now->subDays(100),
                'updated_at' => $now->subDays(2),
            ]),
            'stage' => $this->seedId('fg_ssh_keys', ['name'], [
                'name' => 'stage-ops-key',
                'description' => 'Cle publique pour les environnements de staging.',
                'public_key' => 'ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIFulguriteStageKey ops@fulgurite.local',
                'checksum_public_key' => hash('sha256', 'stage-ops-key'),
                'private_key_ref' => $secretRefIds['ops_private_key'],
                'created_at' => $now->subDays(80),
                'updated_at' => $now->subDays(1),
            ]),
        ];

        $hostIds = [
            'prod-node-01' => $this->seedId('fg_hosts', ['name', 'project_id'], [
                'name' => 'prod-node-01',
                'project_id' => $core['projects']['prod'],
                'description' => 'Serveur principal de restauration pour la finance.',
                'hostname' => 'prod-node-01.internal.local',
                'port' => 22,
                'user' => 'deploy',
                'restore_managed_root' => '/srv/restore/prod-finance',
                'restore_origin_enabled' => true,
                'ssh_key_id' => $sshKeyIds['prod'],
                'sudo_pass_ref' => $secretRefIds['sudo_prod'],
                'created_at' => $now->subDays(100),
                'updated_at' => $now->subDays(2),
            ]),
            'staging-node-01' => $this->seedId('fg_hosts', ['name', 'project_id'], [
                'name' => 'staging-node-01',
                'project_id' => $core['projects']['stage'],
                'description' => 'Serveur de validation pour les copies de depots.',
                'hostname' => 'staging-node-01.internal.local',
                'port' => 2222,
                'user' => 'backup',
                'restore_managed_root' => '/srv/restore/staging',
                'restore_origin_enabled' => false,
                'ssh_key_id' => $sshKeyIds['stage'],
                'sudo_pass_ref' => $secretRefIds['sudo_stage'],
                'created_at' => $now->subDays(70),
                'updated_at' => $now->subDays(1),
            ]),
            'prod-restore-01' => $this->seedId('fg_hosts', ['name', 'project_id'], [
                'name' => 'prod-restore-01',
                'project_id' => $core['projects']['prod'],
                'description' => 'Separate destination for recovery exercises.',
                'hostname' => 'prod-restore-01.example.test',
                'port' => 22,
                'user' => 'deploy',
                'restore_managed_root' => '/srv/restore/prod-finance',
                'ssh_key_id' => $sshKeyIds['prod'],
                'sudo_pass_ref' => $secretRefIds['sudo_prod'],
                'created_at' => $now,
                'updated_at' => $now,
            ]),
        ];

        $this->seedRows('fg_storage_targets', ['owner_id', 'owner_type', 'path'], [
            [
                'target_type' => 'repo_path',
                'path' => '/var/lib/restic/prod-finance',
                'label' => 'Production finance storage',
                'backend_type' => 'local',
                'owner_type' => 'App\Models\Repos',
                'owner_id' => $repoIds['prod-finance'],
                'created_by' => $adminId,
                'updated_by' => $adminId,
                'deleted_by' => null,
                'created_at' => $now->subDays(100),
                'updated_at' => $now->subDays(2),
            ],
            [
                'target_type' => 'host_mount',
                'path' => '/mnt/backups/staging-apps',
                'label' => 'Staging mounted target',
                'backend_type' => 'sftp',
                'owner_type' => 'App\Models\User',
                'owner_id' => $operatorId,
                'created_by' => $adminId,
                'updated_by' => $operatorId,
                'deleted_by' => null,
                'created_at' => $now->subDays(70),
                'updated_at' => $now->subDays(1),
            ],
        ]);

        $this->seedRows('fg_alert_logs', ['repo_id', 'alert_type'], [
            [
                'repo_name' => 'prod-finance',
                'alert_type' => 'stale_snapshot',
                'message' => 'Le depot de production a depasse le seuil de fraicheur de 6 heures.',
                'notified' => true,
                'repo_id' => $repoIds['prod-finance'],
                'created_by' => $adminId,
                'updated_by' => $operatorId,
                'deleted_by' => null,
                'created_at' => $now->subHours(7),
                'updated_at' => $now->subHours(6),
            ],
            [
                'repo_name' => 'staging-apps',
                'alert_type' => 'copy_job_failed',
                'message' => 'La copie du depot de staging a echoue lors du dernier transfert.',
                'notified' => false,
                'repo_id' => $repoIds['staging-apps'],
                'created_by' => $operatorId,
                'updated_by' => $operatorId,
                'deleted_by' => null,
                'created_at' => $now->subHours(4),
                'updated_at' => $now->subHours(4),
            ],
        ]);

        $this->seedRows('fg_theme_requests', ['store_entry_key'], [
            [
                'source_type' => 'url',
                'source_url' => 'https://themes.example.test/emerald-ops',
                'source_filename' => null,
                'store_entry_key' => 'emerald-ops',
                'name' => 'Emerald Ops',
                'description' => 'Theme sobre pour les ecrans de supervision.',
                'request_payoad_json' => json_encode(['primary' => '#0f766e', 'accent' => '#f59e0b'], JSON_THROW_ON_ERROR),
                'status' => 'approved',
                'review_notes' => 'Valide pour un deploiement interne.',
                'installed_theme_key' => 'emerald-ops-v1',
                'requested_by' => $operatorId,
                'reviewed_by' => $adminId,
                'reviewed_at' => $now->subDays(4),
                'created_at' => $now->subDays(5),
                'updated_at' => $now->subDays(4),
            ],
        ]);

        $this->seedRows('fg_ssh_host_trusts', ['remote_host', 'remote_port'], [
            'remote_host' => 'prod-node-01.internal.local',
            'remote_port' => 22,
            'approved_key_type' => 'ssh-ed25519',
            'approved_fingerprint' => 'SHA256:approvedProdFingerprint',
            'detected_key_type' => 'ssh-ed25519',
            'detected_fingerprint' => 'SHA256:detectedProdFingerprint',
            'previous_fingerprint' => 'SHA256:olderProdFingerprint',
            'status' => 'approved',
            'last_context' => 'scheduled backup verification',
            'last_seen_at' => $now->subHours(6),
            'approved_at' => $now->subDays(30),
            'rejected_at' => null,
            'approved_key_ref' => $secretRefIds['approved_host_key'],
            'detected_key_ref' => $secretRefIds['detected_host_key'],
            'approved_by' => $adminId,
            'created_at' => $now->subDays(30),
            'updated_at' => $now->subHours(6),
        ]);

        return [
            'retention_policies' => $retentionIds,
            'repos' => $repoIds,
            'secret_refs' => $secretRefIds,
            'ssh_keys' => $sshKeyIds,
            'hosts' => $hostIds,
        ];
    }

    /**
     * @param array<string, mixed> $core
     * @param array<string, mixed> $assets
     */
    private function seedOperationalData(array $core, array $assets, CarbonImmutable $now): void
    {
        $adminId = $core['users']['admin'];
        $operatorId = $core['users']['operator'];
        $repoProdId = $assets['repos']['prod-finance'];
        $repoStageId = $assets['repos']['staging-apps'];
        $hostProdId = $assets['hosts']['prod-node-01'];
        $hostStageId = $assets['hosts']['staging-node-01'];

        $backupJobIds = [
            'prod' => $this->seedId('fg_backup_jobs', ['name'], [
                'name' => 'Backup finance production',
                'description' => 'Sauvegarde nocturne du depot de production finance.',
                'source_paths' => json_encode(['/srv/finance', '/srv/reporting'], JSON_THROW_ON_ERROR),
                'tags' => json_encode(['prod', 'finance', 'nightly'], JSON_THROW_ON_ERROR),
                'excludes' => json_encode(['/srv/finance/tmp', '/srv/reporting/cache'], JSON_THROW_ON_ERROR),
                'remote_repo_path' => '/var/lib/restic/prod-finance',
                'hostname_override' => 'prod-finance.internal.local',
                'retention_enabled' => true,
                'retention_override_json' => json_encode(['keep_last' => 14], JSON_THROW_ON_ERROR),
                'schedule_enabled' => true,
                'notification_policy' => json_encode(['mail' => ['success', 'failed'], 'slack' => ['failed']], JSON_THROW_ON_ERROR),
                'retry_policy' => json_encode(['max_attempts' => 3, 'backoff_minutes' => 15], JSON_THROW_ON_ERROR),
                'rentention_policy_id' => $assets['retention_policies']['prod'],
                'created_at' => $now->subDays(60),
                'updated_at' => $now->subDays(1),
            ]),
            'stage' => $this->seedId('fg_backup_jobs', ['name'], [
                'name' => 'Backup staging applications',
                'description' => 'Sauvegarde reguliere des applications en preproduction.',
                'source_paths' => json_encode(['/srv/staging/apps'], JSON_THROW_ON_ERROR),
                'tags' => json_encode(['staging', 'apps'], JSON_THROW_ON_ERROR),
                'excludes' => json_encode(['/srv/staging/apps/tmp'], JSON_THROW_ON_ERROR),
                'remote_repo_path' => '/var/lib/restic/staging-apps',
                'hostname_override' => 'staging-apps.internal.local',
                'retention_enabled' => true,
                'retention_override_json' => json_encode(['keep_last' => 7], JSON_THROW_ON_ERROR),
                'schedule_enabled' => true,
                'notification_policy' => json_encode(['mail' => ['failed']], JSON_THROW_ON_ERROR),
                'retry_policy' => json_encode(['max_attempts' => 2, 'backoff_minutes' => 10], JSON_THROW_ON_ERROR),
                'rentention_policy_id' => $assets['retention_policies']['stage'],
                'created_at' => $now->subDays(50),
                'updated_at' => $now->subDays(1),
            ]),
        ];

        $productionProjectId = $core['projects']['prod'];
        $stagingProjectId = $core['projects']['stage'];
        $jobIds = [];
        foreach ([
            'backup-prod' => ['Nightly production backup', $productionProjectId, $hostProdId, $repoProdId, $backupJobIds['prod']],
            'backup-stage' => ['Staging application backup', $stagingProjectId, $hostStageId, $repoStageId, $backupJobIds['stage']],
        ] as $key => [$name, $projectId, $hostId, $repoId, $backupId]) {
            $jobIds[$key] = $this->seedId('fg_jobs', ['name', 'project_id'], [
                'name' => $name,
                'project_id' => $projectId,
                'source_host_id' => $hostId,
                'destination_repo_id' => $repoId,
                'enabled' => true,
                'jobable_type' => 'backup',
                'jobable_id' => $backupId,
                'created_by' => $adminId,
                'updated_by' => $operatorId,
                'created_at' => $now->subDays(60),
                'updated_at' => $now->subHours(12),
            ]);
        }

        // The copy configuration also references its parent job.
        $jobIds['copy-stage'] = $this->seedId('fg_jobs', ['name', 'project_id'], [
            'name' => 'Staging repo replication',
            'project_id' => $stagingProjectId,
            'source_host_id' => $hostStageId,
            'enabled' => true,
            'jobable_type' => 'copy',
            'jobable_id' => 0,
            'created_by' => $adminId,
            'updated_by' => $operatorId,
            'created_at' => $now->subDays(50),
            'updated_at' => $now->subHours(5),
        ]);

        $localTime = $now->setTimezone('Europe/Paris');
        $todaySlot = $localTime->setTime(1, 0);
        $nextSlot = $todaySlot->greaterThan($localTime) ? $todaySlot : $todaySlot->addDay();
        $lastSlot = $nextSlot->subDay()->utc();
        $productionScheduleId = $this->seedId('fg_job_schedules', ['project_id', 'frequency_type', 'timezone'], [
            'project_id' => $productionProjectId,
            'frequency_type' => 'daily',
            'timezone' => 'Europe/Paris',
            'run_hours' => '["01:00"]',
            'next_run_at' => $nextSlot->utc(),
            'last_run_at' => $lastSlot,
            'created_at' => $now->subDays(60),
            'updated_at' => $now->subHours(10),
        ]);

        $stagingScheduleId = $this->seedId('fg_job_schedules', ['project_id', 'frequency_type', 'interval_minutes'], [
            'project_id' => $stagingProjectId,
            'frequency_type' => 'interval',
            'interval_minutes' => 2880,
            'next_run_at' => $now->addHours(43),
            'last_run_at' => $now->subHours(5),
            'created_at' => $now->subDays(50),
            'updated_at' => $now->subHours(5),
        ]);

        foreach ([
            [$productionProjectId, $productionScheduleId, $jobIds['backup-prod']],
            [$stagingProjectId, $stagingScheduleId, $jobIds['backup-stage']],
            [$stagingProjectId, $stagingScheduleId, $jobIds['copy-stage']],
        ] as [$projectId, $scheduleId, $jobId]) {
            $this->seedRows('fg_job_schedule_jobs', ['schedule_id', 'job_id'], [
                'project_id' => $projectId,
                'schedule_id' => $scheduleId,
                'job_id' => $jobId,
            ]);
        }

        $snapshotId = hash('sha256', 'fulgurite-demo-finance-snapshot');

        $this->seedRows('fg_job_runs', ['job_id', 'trigger_type', 'status'], [
            [
                'trigger_type' => 'schedule',
                'status' => 'success',
                'scheduled_for' => $lastSlot,
                'started_at' => $lastSlot,
                'completed_at' => $lastSlot->addMinutes(10)->min($now),
                'attempts' => 1,
                'exit_code' => 0,
                'summary' => 'Sauvegarde terminee avec succes.',
                'details_json' => json_encode(['snapshots' => 1, 'files_changed' => 248], JSON_THROW_ON_ERROR),
                'job_id' => $jobIds['backup-prod'],
                'schedule_id' => $productionScheduleId,
                'snapshot_id' => $snapshotId,
                'snapshot_repo_id' => $repoProdId,
                'created_at' => $lastSlot,
                'updated_at' => $lastSlot->addMinutes(10)->min($now),
            ],
            [
                'trigger_type' => 'schedule',
                'status' => 'failed',
                'scheduled_for' => $now->subHours(5),
                'started_at' => $now->subHours(5)->addMinutes(2),
                'completed_at' => $now->subHours(4)->subMinutes(48),
                'attempts' => 2,
                'exit_code' => 12,
                'summary' => 'La replication de staging a echoue apres deux tentatives.',
                'details_json' => json_encode(['reason' => 'SSH handshake timeout'], JSON_THROW_ON_ERROR),
                'job_id' => $jobIds['copy-stage'],
                'schedule_id' => $stagingScheduleId,
                'created_at' => $now->subHours(5),
                'updated_at' => $now->subHours(4)->subMinutes(48),
            ],
        ]);

        $copyId = $this->seedId('fg_copy_jobs', ['job_id', 'name'], [
            'name' => 'Replication staging to validation host',
            'description' => 'Copie le depot staging vers le serveur de validation pour verification.',
            'dest_path' => '/srv/copies/staging-apps',
            'schedule_enabled' => true,
            'notification_policy' => json_encode(['mail' => ['failed'], 'ui' => ['failed', 'success']], JSON_THROW_ON_ERROR),
            'retry_policy' => json_encode(['max_attempts' => 2, 'backoff_minutes' => 20], JSON_THROW_ON_ERROR),
            'repo_src_id' => $repoStageId,
            'job_id' => $jobIds['copy-stage'],
            'host_id' => $hostStageId,
            'repo_src_password_ref' => $assets['secret_refs']['staging_repo_password'],
            'repo_dest_password_ref' => $assets['secret_refs']['staging_repo_password'],
            'src_ssh_key_ref' => $assets['ssh_keys']['stage'],
            'dest_ssh_key_ref' => $assets['ssh_keys']['stage'],
            'src_sudo_password_ref' => $assets['secret_refs']['sudo_stage'],
            'dest_sudo_password_ref' => $assets['secret_refs']['sudo_stage'],
            'created_at' => $now->subDays(45),
            'updated_at' => $now->subHours(4),
        ]);

        DB::table('fg_jobs')->where('id', $jobIds['copy-stage'])
            ->where('jobable_type', 'copy')->where('jobable_id', 0)->update(['jobable_id' => $copyId]);

        $this->seedRows('fg_hook_scripts', ['content_path'], [
            [
                'name' => 'Notify before backup',
                'description' => 'Prepare le contexte de notification avant lancement.',
                'status' => 'active',
                'content_path' => '/opt/fulgurite/hooks/pre_backup_notify.sh',
                'checksum' => hash('sha256', 'pre_backup_notify.sh'),
                'execution_hook' => 'pre_run',
                'created_by' => $adminId,
                'updated_by' => $operatorId,
                'deleted_by' => null,
                'created_at' => $now->subDays(30),
                'updated_at' => $now->subDays(2),
            ],
            [
                'name' => 'Archive failed copy logs',
                'description' => 'Archive les logs apres un echec de copie.',
                'status' => 'active',
                'content_path' => '/opt/fulgurite/hooks/archive_copy_failure.sh',
                'checksum' => hash('sha256', 'archive_copy_failure.sh'),
                'execution_hook' => 'on_failure',
                'created_by' => $adminId,
                'updated_by' => $operatorId,
                'deleted_by' => null,
                'created_at' => $now->subDays(25),
                'updated_at' => $now->subDays(1),
            ],
        ]);

        $this->seedRows('fg_hookables', ['hookable_type', 'hookable_id', 'event'], [
            [
                'event' => 'backup.completed',
                'enabled' => true,
                'priority' => 10,
                'config_json' => json_encode(['notify' => true], JSON_THROW_ON_ERROR),
                'hookable_type' => 'App\Models\Repos',
                'hookable_id' => $repoProdId,
                'created_at' => $now->subDays(30),
                'updated_at' => $now->subDays(2),
            ],
            [
                'event' => 'copy.failed',
                'enabled' => true,
                'priority' => 20,
                'config_json' => json_encode(['archive_logs' => true], JSON_THROW_ON_ERROR),
                'hookable_type' => 'App\Models\Repos',
                'hookable_id' => $repoStageId,
                'created_at' => $now->subDays(25),
                'updated_at' => $now->subHours(4),
            ],
        ]);

        $this->seedRows('fg_restore_logs', ['repo_id', 'snapshot_id', 'host_id', 'target_path'], [
            [
                'type' => 'partial',
                'status' => 'success',
                'reason' => 'Restauration d un export comptable demande par le support.',
                'snapshot_id' => $snapshotId,
                'project_id' => $productionProjectId,
                'snapshot_host' => 'prod-finance.internal.local',
                'snapshot_path' => '/srv/finance',
                'target_path' => '/srv/restore/prod-finance/export-2026-04-26',
                'destination_type' => 'remote',
                'requested_path' => '/srv/finance/exports',
                'requested_paths_json' => json_encode(['/srv/finance/exports/2026-04-26'], JSON_THROW_ON_ERROR),
                'overwrite_policy' => 'rename',
                'include_deleted' => false,
                'files_restored' => 84,
                'bytes_restored' => 18350080,
                'exit_code' => 0,
                'error_code' => null,
                'error_message' => null,
                'started_at' => $lastSlot->addMinutes(15)->min($now),
                'finished_at' => $lastSlot->addMinutes(25)->min($now),
                'repo_id' => $repoProdId,
                'restored_by' => $operatorId,
                'host_id' => $assets['hosts']['prod-restore-01'],
            ],
        ]);

    }

    /**
     * @param array<string, mixed> $core
     */
    private function seedTemplateData(array $core, CarbonImmutable $now): void
    {
        $adminId = $core['users']['admin'];
        $operatorId = $core['users']['operator'];

        $backupTemplateId = $this->seedId('fg_template_sets', ['template_key', 'version'], [
            'template_type' => 'backup',
            'template_key' => 'backup-linux-standard',
            'source_kind' => 'system',
            'name' => 'Linux standard backup',
            'description' => 'Modele pour sauvegarde de serveurs Linux classiques.',
            'category' => 'operations',
            'badges' => json_encode(['stable', 'recommended'], JSON_THROW_ON_ERROR),
            'is_editable' => true,
            'is_active' => true,
            'version' => '1.2.0',
            'parent_template_id' => null,
            'created_by' => $adminId,
            'updated_by' => $adminId,
            'deleted_by' => null,
            'created_at' => $now->subDays(40),
            'updated_at' => $now->subDays(3),
        ]);

        $notificationTemplateId = $this->seedId('fg_template_sets', ['template_key', 'version'], [
            'template_type' => 'notification',
            'template_key' => 'notification-backup-failure',
            'source_kind' => 'user',
            'name' => 'Backup failure notification',
            'description' => 'Modele de notification en cas d echec d une sauvegarde.',
            'category' => 'communication',
            'badges' => json_encode(['custom'], JSON_THROW_ON_ERROR),
            'is_editable' => true,
            'is_active' => true,
            'version' => '1.0.1',
            'parent_template_id' => $backupTemplateId,
            'created_by' => $adminId,
            'updated_by' => $operatorId,
            'deleted_by' => null,
            'created_at' => $now->subDays(20),
            'updated_at' => $now->subDays(1),
        ]);

        $this->seedRows('fg_template_payloads', ['template_set_id', 'checksum'], [
            [
                'payload' => json_encode([
                    'paths' => ['/srv/data'],
                    'exclude' => ['/srv/data/tmp'],
                    'retention' => ['keep_last' => 7],
                ], JSON_THROW_ON_ERROR),
                'checksum' => hash('sha256', 'backup-linux-standard-payload'),
                'template_set_id' => $backupTemplateId,
                'created_at' => $now->subDays(40),
                'updated_at' => $now->subDays(3),
            ],
            [
                'payload' => json_encode([
                    'title' => 'Backup failed on {{ repo }}',
                    'body' => 'The backup run failed with exit code {{ exit_code }}.',
                ], JSON_THROW_ON_ERROR),
                'checksum' => hash('sha256', 'notification-backup-failure-payload'),
                'template_set_id' => $notificationTemplateId,
                'created_at' => $now->subDays(20),
                'updated_at' => $now->subDays(1),
            ],
        ]);

        $this->seedRows('fg_template_usages', ['template_set_id', 'usage_kind'], [
            [
                'usage_kind' => 'create_form',
                'template_set_id' => $backupTemplateId,
                'created_at' => $now->subDays(39),
                'updated_at' => $now->subDays(39),
            ],
            [
                'usage_kind' => 'applied_to',
                'template_set_id' => $notificationTemplateId,
                'created_at' => $now->subDays(19),
                'updated_at' => $now->subDays(19),
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $core
     * @param array<string, mixed> $assets
     */
    private function seedNotificationData(array $core, array $assets, CarbonImmutable $now): void
    {
        $adminId = $core['users']['admin'];
        $operatorId = $core['users']['operator'];
        $auditorId = $core['users']['auditor'];

        $eventIds = [
            'backup_failed' => $this->seedId('fg_notification_events', ['dedupe_key'], [
                'profile_key' => 'default',
                'event_key' => 'failed',
                'dedupe_key' => 'repo-staging-copy-failed',
                'title_template' => 'Replication failed for staging-apps',
                'body_template' => 'The last copy run on staging-apps failed and requires attention.',
                'payload_json' => json_encode(['repo' => 'staging-apps', 'job' => 'Staging repo replication'], JSON_THROW_ON_ERROR),
                'context_type' => 'App\Models\Repos',
                'context_id' => $assets['repos']['staging-apps'],
                'created_at' => $now->subHours(4),
                'updated_at' => $now->subHours(4),
            ]),
            'backup_warning' => $this->seedId('fg_notification_events', ['dedupe_key'], [
                'profile_key' => 'default',
                'event_key' => 'warning',
                'dedupe_key' => 'repo-prod-stale',
                'title_template' => 'Repository freshness warning',
                'body_template' => 'The production repository has exceeded its freshness threshold.',
                'payload_json' => json_encode(['repo' => 'prod-finance', 'threshold_hours' => 6], JSON_THROW_ON_ERROR),
                'context_type' => 'App\Models\Repos',
                'context_id' => $assets['repos']['prod-finance'],
                'created_at' => $now->subHours(7),
                'updated_at' => $now->subHours(6),
            ]),
        ];

        $this->seedRows('fg_notification_deliveries', ['provider_message_id'], [
            [
                'channel' => 'mail',
                'status' => 'sent',
                'provider_message_id' => 'mail-001-prod-warning',
                'error_code' => null,
                'error_message' => null,
                'request_payload_json' => json_encode(['to' => 'admin@fulgurite.local'], JSON_THROW_ON_ERROR),
                'response_payload_json' => json_encode(['provider' => 'smtp', 'accepted' => true], JSON_THROW_ON_ERROR),
                'recipient_type' => 'App\Models\User',
                'recipient_id' => $adminId,
                'attempt_at' => $now->subHours(6),
                'processed_at' => $now->subHours(6),
                'created_at' => $now->subHours(6),
                'updated_at' => $now->subHours(6),
            ],
            [
                'channel' => 'ui',
                'status' => 'sent',
                'provider_message_id' => 'ui-002-stage-failed',
                'error_code' => null,
                'error_message' => null,
                'request_payload_json' => json_encode(['user_id' => $operatorId], JSON_THROW_ON_ERROR),
                'response_payload_json' => json_encode(['delivered' => true], JSON_THROW_ON_ERROR),
                'recipient_type' => 'App\Models\User',
                'recipient_id' => $operatorId,
                'attempt_at' => $now->subHours(4),
                'processed_at' => $now->subHours(4),
                'created_at' => $now->subHours(4),
                'updated_at' => $now->subHours(4),
            ],
        ]);

        $this->seedRows('fg_notifications_inbox', ['user_id', 'notification_event_id', 'title'], [
            [
                'title' => 'Replication failed for staging-apps',
                'body' => 'Relancer la copie du depot staging-apps depuis le tableau de bord.',
                'severity' => 'error',
                'link_url' => '/jobs/staging-repo-replication',
                'is_read' => false,
                'user_id' => $operatorId,
                'notification_event_id' => $eventIds['backup_failed'],
                'read_at' => null,
                'expires_at' => $now->addDays(7),
                'created_at' => $now->subHours(4),
                'updated_at' => $now->subHours(4),
            ],
            [
                'title' => 'Repository freshness warning',
                'body' => 'Verifier l etat du depot prod-finance et confirmer le prochain snapshot.',
                'severity' => 'warning',
                'link_url' => '/repositories/prod-finance',
                'is_read' => true,
                'user_id' => $adminId,
                'notification_event_id' => $eventIds['backup_warning'],
                'read_at' => $now->subHours(5),
                'expires_at' => $now->addDays(5),
                'created_at' => $now->subHours(7),
                'updated_at' => $now->subHours(5),
            ],
            [
                'title' => 'Staging replication incident reviewed',
                'body' => 'L incident a ete pris en compte par l equipe securite.',
                'severity' => 'info',
                'link_url' => '/alerts/staging-apps',
                'is_read' => false,
                'user_id' => $auditorId,
                'notification_event_id' => $eventIds['backup_failed'],
                'read_at' => null,
                'expires_at' => $now->addDays(10),
                'created_at' => $now->subHours(3),
                'updated_at' => $now->subHours(3),
            ],
        ]);
    }

    /**
     * @param array<string, mixed> $core
     * @param array<string, mixed> $assets
     */
    private function seedMonitoringData(array $core, array $assets, CarbonImmutable $now): void
    {
        $adminId = $core['users']['admin'];

        $this->seedRows('fg_repo_metrics_hostory', ['repo_id', 'bucket_granularity', 'source'], [
            [
                'bucket_granularity' => 'daily',
                'snapshot_count' => 42,
                'total_size_bytes' => 4831838208,
                'total_file_count' => 215204,
                'source' => 'restic snapshots',
                'last_error_message' => '',
                'repo_id' => $assets['repos']['prod-finance'],
                'bucket_start_at' => $now->subDay()->startOfDay(),
                'computed_at' => $now->subHours(6),
                'created_at' => $now->subHours(6),
                'updated_at' => $now->subHours(6),
            ],
            [
                'bucket_granularity' => 'daily',
                'snapshot_count' => 18,
                'total_size_bytes' => 1522049024,
                'total_file_count' => 88442,
                'source' => 'restic snapshots',
                'last_error_message' => 'SSH handshake timeout during copy validation.',
                'repo_id' => $assets['repos']['staging-apps'],
                'bucket_start_at' => $now->subDay()->startOfDay(),
                'computed_at' => $now->subHours(4),
                'created_at' => $now->subHours(4),
                'updated_at' => $now->subHours(4),
            ],
        ]);

        $this->seedRows('fg_repo_runtime_status', ['repo_id'], [
            [
                'snapshot_count' => 42,
                'freshness_hours' => 5.5,
                'total_size_bytes' => 4831838208,
                'total_files_count' => 215204,
                'last_error_int' => null,
                'last_error_message' => null,
                'status' => 'ok',
                'repo_id' => $assets['repos']['prod-finance'],
                'last_snapshot_at' => $now->subHours(5),
                'last_successfull_read_at' => $now->subHours(5),
                'computed_at' => $now->subHours(4),
                'created_at' => $now->subHours(4),
                'updated_at' => $now->subHours(4),
            ],
            [
                'snapshot_count' => 18,
                'freshness_hours' => 15.25,
                'total_size_bytes' => 1522049024,
                'total_files_count' => 88442,
                'last_error_int' => 12,
                'last_error_message' => 'Last copy validation failed on SSH timeout.',
                'status' => 'warning',
                'repo_id' => $assets['repos']['staging-apps'],
                'last_snapshot_at' => $now->subHours(15),
                'last_successfull_read_at' => $now->subDays(1),
                'computed_at' => $now->subHours(4),
                'created_at' => $now->subHours(4),
                'updated_at' => $now->subHours(4),
            ],
        ]);

        $this->seedRows('fg_storage_measurements', ['target_type', 'target_id', 'metric_kind'], [
            [
                'metric_kind' => 'directory_size',
                'status' => 'success',
                'total_bytes' => 8000000000,
                'free_bytes' => 3200000000,
                'used_bytes' => 4800000000,
                'available_bytes' => 3000000000,
                'files_count' => 215204,
                'usage_percent' => 60.00,
                'details_json' => json_encode(['path' => '/var/lib/restic/prod-finance'], JSON_THROW_ON_ERROR),
                'target_type' => 'App\Models\Repos',
                'target_id' => $assets['repos']['prod-finance'],
                'created_at' => $now->subHours(6),
                'updated_at' => $now->subHours(6),
            ],
            [
                'metric_kind' => 'filesystem',
                'status' => 'warning',
                'total_bytes' => 4000000000,
                'free_bytes' => 500000000,
                'used_bytes' => 3500000000,
                'available_bytes' => 450000000,
                'files_count' => 88442,
                'usage_percent' => 87.50,
                'details_json' => json_encode(['host' => 'staging-node-01'], JSON_THROW_ON_ERROR),
                'target_type' => 'App\Models\User',
                'target_id' => $core['users']['operator'],
                'created_at' => $now->subHours(4),
                'updated_at' => $now->subHours(4),
            ],
        ]);

        $this->seedRows('fg_secret_broker_status', ['cluster_name', 'node_id'], [
            [
                'cluster_name' => 'vault-eu-west',
                'node_id' => 'vault-01',
                'node_label' => 'Vault primary',
                'status' => 'ok',
                'error_code' => null,
                'error_message' => null,
                'last_seen_at' => $now->subMinutes(10),
                'last_change_at' => $now->subDays(14),
                'created_at' => $now->subDays(14),
                'updated_at' => $now->subMinutes(10),
            ],
            [
                'cluster_name' => 'vault-eu-west',
                'node_id' => 'vault-02',
                'node_label' => 'Vault secondary',
                'status' => 'down',
                'error_code' => 'TLS_TIMEOUT',
                'error_message' => 'Secondary node did not answer within the timeout window.',
                'last_seen_at' => $now->subHours(2),
                'last_change_at' => $now->subHours(2),
                'created_at' => $now->subDays(14),
                'updated_at' => $now->subHours(2),
            ],
        ]);

        $this->seedRows('fg_secret_broker_events', ['cluster_name', 'node_id', 'event_type', 'severity'], [
            [
                'endpoint' => 'https://vault-01.internal.local:8200',
                'cluster_name' => 'vault-eu-west',
                'node_id' => 'vault-01',
                'node_label' => 'Vault primary',
                'event_type' => 'healthcheck',
                'severity' => 'success',
                'message' => 'Healthcheck completed successfully.',
                'details_json' => json_encode(['latency_ms' => 41], JSON_THROW_ON_ERROR),
                'created_at' => $now->subMinutes(10),
                'updated_at' => $now->subMinutes(10),
            ],
            [
                'endpoint' => 'https://vault-02.internal.local:8200',
                'cluster_name' => 'vault-eu-west',
                'node_id' => 'vault-02',
                'node_label' => 'Vault secondary',
                'event_type' => 'healthcheck',
                'severity' => 'error',
                'message' => 'Healthcheck failed during TLS negotiation.',
                'details_json' => json_encode(['timeout_seconds' => 15], JSON_THROW_ON_ERROR),
                'created_at' => $now->subHours(2),
                'updated_at' => $now->subHours(2),
            ],
        ]);
    }

    private function seedActionLogs(array $core, CarbonImmutable $now): void
    {
        foreach ([
            ['prod', 'operator', 'demo.backup.completed', 'success', 'Sauvegarde Finance terminée.'],
            ['stage', 'admin', 'demo.copy.failed', 'error', 'La réplication de staging a échoué.'],
            ['prod', 'operator', 'demo.restore.reviewed', 'info', 'Restauration Finance vérifiée.'],
        ] as [$projectKey, $actorKey, $action, $severity, $description]) {
            $project = Project::query()->findOrFail($core['projects'][$projectKey]);
            $logId = $this->seedId('fg_action_logs', ['user_id', 'action', 'target_type', 'target_id'], [
                'user_id' => $core['users'][$actorKey],
                'severity' => $severity,
                'action' => $action,
                'description' => $description,
                'target_type' => Project::class,
                'target_id' => $project->id,
                'metadata' => json_encode(['seed' => 'project-demo'], JSON_THROW_ON_ERROR),
                'archived' => $action === 'demo.restore.reviewed',
                'created_at' => $now->subHours(4),
                'updated_at' => $now->subHours(4),
            ]);

            $this->seedRows('fg_action_log_projects', ['action_log_id', 'project_id_snapshot', 'context'], [
                'action_log_id' => $logId,
                'project_id' => $project->id,
                'project_id_snapshot' => $project->id,
                'project_name_snapshot' => $project->name,
                'context' => 'related',
            ]);
        }
    }
}
