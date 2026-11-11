<?php

namespace Database\Factories;

use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'first_name' => fake()->firstName(),
            'middle_name' => null,
            'last_name' => fake()->lastName(),
            'contact_no' => '09'.fake()->numerify('#########'),
            'house_no' => fake()->buildingNumber(),
            'street' => fake()->streetName(),
            'barangay' => 'Magugpo Poblacion',
            'city' => 'Tagum City',
            'province' => 'Davao del Norte',
            'zip_code' => '8100',
        ];
    }
}
