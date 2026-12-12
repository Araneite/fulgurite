<?php

namespace Database\Factories;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InvitationFactory extends Factory
{
    protected $model = Invitation::class;

    public function definition(): array
    {
        $token = Str::random(64);
        return [
            'email' => $this->faker->unique()->safeEmail(),
            'username'=> $this->faker->unique()->userName(),
            'payload' => ['roles'=> []],
            'token_hash' => Hash::make($token), 
            'token'=> $token,
            'status'=> 'pending',
            'expires_at'=> Carbon::now()->addDays(7),
            'revoked_at' => null,
            'created_at' => Carbon::now(),
            'updated_at' => null,
            'accepted_user_id' => null,
            'deleted_at' => null,
            'invited_by' => User::factory(),
        ];
    }
}
