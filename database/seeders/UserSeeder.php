<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'first_name' => 'Chii',
            'middle_name' => 'Ka',
            'last_name' => 'Awa',
            'username' => 'chiika.awa.jp',
            'email' => 'chii123@examplemail.com',
            'email_verified_at' => now(),
            'password' => Hash::make('TagumAdmin1'),
            'role' => 'admin',
            'acc_status' => 'active',
        ]);
        User::create([
            'first_name' => 'Penelope',
            'middle_name' => null,
            'last_name' => 'Delos Reyes',
            'username' => 'penelope.dlsrys',
            'email' => 'penelope.delosreyes@examplemail.com',
            'email_verified_at' => now(),
            'password' => Hash::make('TagumMember1'),
            'role' => 'member',
            'acc_status' => 'active',
        ]);
        User::create([
            'first_name' => 'Jeremiah',
            'middle_name' => null,
            'last_name' => 'Ong',
            'username' => 'ong.jeremiah',
            'email' => 'jeo.ong@tagumpay.com',
            'email_verified_at' => now(),
            'password' => Hash::make('TagumEmployee1'),
            'role' => 'employee',
            'acc_status' => 'active',
        ]);
        User::create([
            'first_name' => 'Gehlee',
            'middle_name' => 'Gimena',
            'last_name' => 'Dangca',
            'username' => 'ohjellygehlee',
            'email' => 'gehlee.dangca@tagumpay.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'employee',
            'acc_status' => 'active',
        ]);
        User::create([
            'first_name' => 'Christopher',
            'middle_name' => null,
            'last_name' => 'Bang',
            'username' => 'gnabnahc',
            'email' => 'christopher.bang@examplemail.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'member',
            'acc_status' => 'active',
        ]);
        User::create([
            'first_name' => 'Sylus',
            'middle_name' => 'Che',
            'last_name' => 'Qin',
            'username' => 'sy.418',
            'email' => 'sylus.qin@examplemail.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'role' => 'member',
            'acc_status' => 'active',
        ]);
    }
}
