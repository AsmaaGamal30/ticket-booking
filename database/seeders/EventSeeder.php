<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    /**
     * Seed one event with five rows (A-E) of ten seats.
     */
    public function run(): void
    {
        $event = Event::firstOrCreate(
            ['name' => 'Summer Concert'],
            ['price_cents' => 5000],
        );

        foreach (range('A', 'E') as $row) {
            foreach (range(1, 10) as $number) {
                $event->seats()->firstOrCreate(['seat_number' => "{$row}-{$number}"]);
            }
        }
    }
}
