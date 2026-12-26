<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seat_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'expired'])
                ->default('pending');
            $table->bigInteger('price_cents')->unsigned();
            $table->timestamps();
            $table->index('user_id');
        });

        DB::statement("
        CREATE UNIQUE INDEX bookings_one_active_per_seat
        ON bookings (seat_id)
        WHERE status IN ('pending', 'confirmed')
    ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};