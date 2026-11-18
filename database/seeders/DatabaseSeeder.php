<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * One test account per role, password is "password".
     */
    public function run(): void
    {
        $accounts = [
            ['first_name' => 'Admin', 'last_name' => 'User', 'username' => 'admin', 'email' => 'admin@example.com', 'role' => 'admin'],
            ['first_name' => 'Employee', 'last_name' => 'User', 'username' => 'employee', 'email' => 'employee@example.com', 'role' => 'employee'],
            ['first_name' => 'Test', 'last_name' => 'User', 'username' => 'testuser', 'email' => 'test@example.com', 'role' => 'member'],
        ];

        foreach ($accounts as $account) {
            if (User::where('username', $account['username'])->doesntExist()) {
                User::factory()->create($account);
            }
        }
    }
}
