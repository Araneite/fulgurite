<?php

namespace Database\Seeders;

use App\Models\Repository;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RepositorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($count = 7): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        
        Repository::factory()->count($count)->create();
    }
}
