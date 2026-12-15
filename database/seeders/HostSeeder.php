<?php

namespace Database\Seeders;

use App\Models\Host;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HostSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($count = 5): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }

        Host::factory()->count($count)->create();
    }
}
