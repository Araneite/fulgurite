<?php

namespace Database\Seeders;

use App\Models\RetentionPolicy;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RetentionPolicySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($count = 5): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        
        RetentionPolicy::factory()->count($count)->create();
    }
}
