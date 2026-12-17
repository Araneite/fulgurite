<?php

namespace Database\Factories;

use App\Models\SecretReference;
use App\Models\User;
use App\Models\SshKey;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SshKey>
 */
class SshKeyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $algorithm = 'ssh-ed25519';
        $keyBytes = pack('H*', $this->faker->regexify('[0-9a-f]{64}'));

        $sshBlob = pack('N', strlen($algorithm)) . $algorithm
            . pack('N', strlen($keyBytes)) . $keyBytes;

        $publicKey = $algorithm . ' ' . base64_encode($sshBlob);
        
        return [
            'name'=> $this->faker->randomElement(['prod-user-key', 'webserver-02-root-key', 'secret-01-user-key', 'database-01-admin-key']),
            'description'=> $this->faker->sentence(),
            'public_key'=> $publicKey,
            'checksum_public_key'=> hash('sha256', $publicKey),
            'private_key_ref'=> SecretReference::factory(),
            'created_at'=> $this->faker->dateTimeBetween('-1 year', 'now'),
            'created_by'=> User::factory(),
        ];
    }
}
