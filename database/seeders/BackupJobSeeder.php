<?php

namespace Database\Seeders;

use App\Models\BackupJob;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BackupJobSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($count = 5): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        
        BackupJob::factory()->count($count)->create();
    }
}
