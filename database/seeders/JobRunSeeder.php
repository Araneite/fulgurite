<?php

namespace Database\Seeders;

use App\Models\JobRun;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class JobRunSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($count = 10): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        
        JobRun::factory()->count($count)->create();
    }
}
