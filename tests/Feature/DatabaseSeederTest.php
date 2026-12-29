<?php

namespace Tests\Feature;

use App\Models\Event;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_twice_creates_one_user_and_one_event_with_fifty_available_seats(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['email' => 'test@example.com']);
        $this->assertDatabaseCount('events', 1);
        $this->assertSame(50, Event::sole()->seats()->where('status', 'available')->count());
    }

    public function test_seeding_creates_no_api_token_outside_the_local_environment(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_seeding_twice_locally_leaves_one_api_token(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }
}
