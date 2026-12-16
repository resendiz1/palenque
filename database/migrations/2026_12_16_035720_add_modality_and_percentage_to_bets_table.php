<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bets', function (Blueprint $table): void {
            $table->string('modality', 20)->nullable()->after('side');
            $table->unsignedTinyInteger('percentage')->nullable()->after('modality');
            $table->index(['stream_id', 'side', 'modality', 'percentage', 'amount', 'status'], 'bets_match_terms_index');
        });
    }

    public function down(): void
    {
        Schema::table('bets', function (Blueprint $table): void {
            $table->dropIndex('bets_match_terms_index');
            $table->dropColumn(['modality', 'percentage']);
        });
    }
};
