<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->call([
            ProjectDemoSeeder::class,
            AuditIdentityLinkSeeder::class,
            HostSeeder::class,
            SshKeySeeder::class,
            RepositorySeeder::class,
            SecretReferenceSeeder::class,
            JobSeeder::class,
            BackupJobSeeder::class,
            CopyJobSeeder::class,
        ]);
    }
}
