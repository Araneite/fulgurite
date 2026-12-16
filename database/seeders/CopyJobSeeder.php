<?php

namespace Database\Seeders;

use App\Models\CopyJob;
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
        
        CopyJob::factory()->count($count)->create();
    }
}
