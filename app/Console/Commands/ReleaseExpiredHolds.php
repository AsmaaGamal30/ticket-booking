<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:release-expired-holds')]
#[Description('Release seats whose hold has expired')]
class ReleaseExpiredHolds extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(BookingService $bookings): int
    {
        $releasedCount = $bookings->releaseExpired();

        $this->info("Released {$releasedCount} expired holds.");

        return self::SUCCESS;
    }
}
