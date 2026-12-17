<?php

namespace Database\Seeders;

use App\Models\Job;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CopyJobSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($count = 5): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        
        Job::factory()->copy()->count($count)->create();
    }
}
