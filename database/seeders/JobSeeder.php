<?php

namespace Database\Seeders;

use App\Models\Job;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class JobSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($count = 10): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        
        Job::factory()->count($count)->create();
    }
}
