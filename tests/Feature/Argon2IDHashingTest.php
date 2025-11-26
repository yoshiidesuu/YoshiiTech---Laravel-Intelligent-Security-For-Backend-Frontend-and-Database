<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Argon2IDHashingTest extends TestCase
{
    /**
     * Test that ARGON2ID is the default hash driver
     */
    public function test_argon2id_is_default_hash_driver(): void
    {
        $driver = config('hashing.driver');
        $envDriver = env('HASH_DRIVER');

        $this->assertEquals('argon2id', $envDriver);
        $this->assertNotNull($driver);
    }

    /**
     * Test password hashing with ARGON2ID
     */
    public function test_password_hashing_with_argon2id(): void
    {
        $password = 'TestPassword@123';
        $hashed = Hash::make($password);

        // Verify hash is created and is different from plain password
        $this->assertNotEquals($password, $hashed);
        $this->assertTrue(Hash::check($password, $hashed));
    }

    /**
     * Test password verification fails with wrong password
     */
    public function test_password_verification_fails_with_wrong_password(): void
    {
        $password = 'CorrectPassword@123';
        $wrongPassword = 'WrongPassword@123';
        $hashed = Hash::make($password);

        $this->assertFalse(Hash::check($wrongPassword, $hashed));
    }

    /**
     * Test that hashed passwords are different each time (random salt)
     */
    public function test_hashed_passwords_are_different_each_time(): void
    {
        $password = 'TestPassword@123';
        $hash1 = Hash::make($password);
        $hash2 = Hash::make($password);

        // Hashes should be different due to different salts
        $this->assertNotEquals($hash1, $hash2);

        // Both should verify with the same password
        $this->assertTrue(Hash::check($password, $hash1));
        $this->assertTrue(Hash::check($password, $hash2));
    }

    /**
     * Test that BCRYPT is not used
     */
    public function test_bcrypt_is_not_used(): void
    {
        $password = 'TestPassword@123';
        $hashed = Hash::make($password);

        // ARGON2ID hashes start with $argon2 or contain 'argon2'
        // BCRYPT hashes start with $2a, $2b, $2x, $2y
        $this->assertFalse(str_starts_with($hashed, '$2a') ||
                           str_starts_with($hashed, '$2b') ||
                           str_starts_with($hashed, '$2x') ||
                           str_starts_with($hashed, '$2y'));

        // ARGON2ID hashes should contain 'argon2id'
        $this->assertStringContainsString('argon2', strtolower($hashed));
    }

    /**
     * Test password strength requirements
     */
    public function test_password_strength_recommendations(): void
    {
        $strongPassword = 'StrongP@ssw0rd!2025';
        $weakPassword = 'weak';

        $strongHash = Hash::make($strongPassword);
        $weakHash = Hash::make($weakPassword);

        // Both should hash successfully regardless of strength
        // (strength validation should happen at application level)
        $this->assertTrue(Hash::check($strongPassword, $strongHash));
        $this->assertTrue(Hash::check($weakPassword, $weakHash));
    }
}
