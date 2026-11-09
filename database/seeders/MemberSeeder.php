<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Member::create([
            'user_id' => User::where('username', 'sy.418')->value('user_id'),
            'first_name' => 'Sylus',
            'middle_name' => 'Che',
            'last_name' => 'Qin',
            'contact_no' => '09671234567',
            'house_no' => '123',
            'street' => 'Main Avenue',
            'barangay' => 'N109',
            'city' => 'Deepspace City',
            'province' => 'Province A',
            'zip_code' => '0844',
        ]);
        Member::create([
            'user_id' => User::where('username', 'gnabnahc')->value('user_id'),
            'first_name' => 'Christopher',
            'middle_name' => null,
            'last_name' => 'Bang',
            'contact_no' => '09334894477',
            'house_no' => '493',
            'street' => 'Trinorth Blvd.',
            'barangay' => 'Brgy. 398',
            'city' => 'Manila City',
            'province' => 'Metro Manila',
            'zip_code' => '1008',
        ]);
        Member::create([
            'user_id' => User::where('username', 'penelope.dlsrys')->value('user_id'),
            'first_name' => 'Penelope',
            'middle_name' => null,
            'last_name' => 'Delos Reyes',
            'contact_no' => '09126923105',
            'house_no' => '78-A',
            'street' => 'Primrose St.',
            'barangay' => 'Sta. Ana',
            'city' => 'Oulo City',
            'province' => 'Batangas',
            'zip_code' => '5100',
        ]);
    }
}
