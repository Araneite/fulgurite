<?php

namespace Database\Seeders;

use App\Models\SshKey;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SshKeySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($count = 5): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        
        SshKey::factory()->count($count)->create();
    }
}
