<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // This account is a shared fixture for the disposable QA demo.
        User::firstOrCreate(
            ['email' => 'qa@example.test'],
            ['name' => 'QA Demo', 'password' => 'AutoQA-Demo-2026!'],
        );
    }
}
