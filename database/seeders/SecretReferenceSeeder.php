<?php

namespace Database\Seeders;

use App\Models\SecretReference;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SecretReferenceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($count = 10): void
    {
        if (!app()->environment(['local', 'testing'])) {
            return;
        }
        
        SecretReference::factory()->count($count)->create();
    }
}
