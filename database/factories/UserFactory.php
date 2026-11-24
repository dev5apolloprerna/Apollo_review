<?php

namespace Database\Factories;

use App\Models\BusinessAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(), 'email' => fake()->unique()->safeEmail(),
            'mobile' => '9'.fake()->unique()->numerify('#########'), 'password' => 'Password1234',
            'remember_token' => Str::random(10),
        ];
    }

    /** Creates a verified owner with its own business account. */
    public function owner(): static
    {
        return $this->afterMaking(function (User $u) {
            $u->business_account_id ??= BusinessAccount::create(['name' => fake()->company(), 'onboarded_at' => now()])->id;
            $u->role = 'owner';
            $u->email_verified_at = now();
        });
    }
}
