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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->onDelete('cascade');
            $table->enum('status', ['pending', 'completed', 'failed'])->default('pending');
            $table->bigInteger('amount_cents')->unsigned();
            $table->string('idempotency_key')->unique();
            $table->string('gateway_reference')->nullable()->unique();
            $table->timestamps();
        });

        DB::statement("
        CREATE UNIQUE INDEX payments_one_active_per_booking
        ON payments (booking_id)
        WHERE status IN ('pending', 'completed')
    ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};