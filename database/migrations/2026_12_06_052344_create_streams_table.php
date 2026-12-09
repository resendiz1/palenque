<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('streams', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('title');
            $table->string('red_participant')->nullable();
            $table->string('green_participant')->nullable();
            $table->dateTime('start_at')->nullable();
            $table->string('status')->default('programada');
            $table->boolean('offers_open')->default(true);
            $table->text('embed_input')->nullable();
            $table->text('embed_src')->nullable();
            $table->text('source_href')->nullable();
            $table->string('result')->nullable();
            $table->decimal('commission_rate', 5, 2)->default(10);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'start_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('streams');
    }
};
