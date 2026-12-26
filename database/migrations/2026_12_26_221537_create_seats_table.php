<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('seats', function (Blueprint $table) {
            $table->id();
            $table->string('seat_number');
            $table->enum('status', ['available', 'booked', 'hold'])->default('available');
            $table->foreignId('event_id')->constrained()->onDelete('cascade');
            $table->dateTime('held_until')->nullable();
            $table->timestamps();
            $table->unique(['seat_number', 'event_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seats');
    }
};
