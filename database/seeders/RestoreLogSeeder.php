<?php

namespace Database\Seeders;

use App\Enums\Log\RestoreLogTypes;
use App\Models\RestoreLog;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RestoreLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($count = 10): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        
        
        RestoreLog::factory()->count($count)->create();
    }
}
