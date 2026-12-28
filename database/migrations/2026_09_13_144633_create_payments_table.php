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
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('amount');
            $table->enum('status',['pending','failed','successful','refunded'])->default('pending');
            $table->timestamps();
            $table->string('transaction_id')->unique()->nullable();
            $table->string('idempotency_key');
            $table->unique(['user_id', 'idempotency_key']);
            $table->foreignId('user_id')->constrained()->onDelete('cascade')->onUpdate("cascade");
            $table->foreignId('card_id')->constrained()->onDelete('cascade')->onUpdate("cascade");

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
