<?php

namespace Database\Seeders;

use App\Models\SshHostTrust;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SshHostTrustSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($count = 3): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        
        SshHostTrust::factory()->count($count)->create();
    }
}
