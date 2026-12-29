<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the test user.
     */
    public function run(): void
    {
        $user = User::where('email', 'test@example.com')->firstOr(
            fn (): User => User::factory()->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ])
        );

        if (app()->environment('local')) {
            $user->tokens()->delete();

            $token = $user->createToken('dev')->plainTextToken;

            $this->command->info("Token: {$token}");
        }
    }
}
