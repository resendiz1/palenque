<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stream_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('side');
            $table->decimal('amount', 12, 2);
            $table->string('status')->default('pendiente');
            $table->foreignId('matched_bet_id')->nullable()->constrained('bets')->nullOnDelete();
            $table->decimal('payout', 12, 2)->nullable();
            $table->timestamps();

            $table->index(['stream_id', 'side', 'amount', 'status']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bets');
    }
};
