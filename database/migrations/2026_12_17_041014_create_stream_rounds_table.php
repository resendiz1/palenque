<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stream_rounds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stream_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->string('status')->default('apuestas_abiertas');
            $table->string('result')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->unique(['stream_id', 'number']);
            $table->index(['stream_id', 'status']);
        });

        Schema::table('bets', function (Blueprint $table) {
            $table->foreignId('stream_round_id')->nullable()->after('stream_id')->constrained('stream_rounds')->nullOnDelete();
            $table->index(['stream_round_id', 'status']);
        });

        Schema::table('movements', function (Blueprint $table) {
            $table->foreignId('stream_round_id')->nullable()->after('stream_id')->constrained('stream_rounds')->nullOnDelete();
        });

        Schema::table('platform_movements', function (Blueprint $table) {
            $table->foreignId('stream_round_id')->nullable()->after('stream_id')->constrained('stream_rounds')->nullOnDelete();
        });

        $now = now();

        DB::table('streams')->orderBy('id')->get()->each(function (object $stream) use ($now): void {
            $roundStatus = match ($stream->status) {
                'apuestas_abiertas' => 'apuestas_abiertas',
                'confirmando_ganador' => 'confirmando_ganador',
                'finalizada' => 'finalizada',
                default => null,
            };

            $streamStatus = match ($stream->status) {
                'apuestas_abiertas', 'confirmando_ganador' => 'en_vivo',
                'finalizada' => 'finalizada',
                default => 'programada',
            };

            DB::table('streams')->where('id', $stream->id)->update([
                'status' => $streamStatus,
                'updated_at' => $now,
            ]);

            if ($roundStatus === null) {
                return;
            }

            $roundId = DB::table('stream_rounds')->insertGetId([
                'stream_id' => $stream->id,
                'number' => 1,
                'status' => $roundStatus,
                'result' => $stream->result,
                'opened_at' => $stream->start_at ?? $now,
                'closed_at' => in_array($roundStatus, ['confirmando_ganador', 'finalizada'], true) ? ($stream->finished_at ?? $now) : null,
                'finished_at' => $roundStatus === 'finalizada' ? ($stream->finished_at ?? $now) : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('bets')->where('stream_id', $stream->id)->update(['stream_round_id' => $roundId]);
            DB::table('movements')->where('stream_id', $stream->id)->update(['stream_round_id' => $roundId]);
            DB::table('platform_movements')->where('stream_id', $stream->id)->update(['stream_round_id' => $roundId]);
        });

        Schema::table('streams', function (Blueprint $table) {
            $table->dropColumn('result');
        });
    }

    public function down(): void
    {
        Schema::table('streams', function (Blueprint $table) {
            $table->string('result')->nullable()->after('source_href');
        });

        DB::table('stream_rounds')->orderByDesc('id')->get()->each(function (object $round): void {
            DB::table('streams')->where('id', $round->stream_id)->update([
                'result' => $round->result,
                'status' => match ($round->status) {
                    'apuestas_abiertas' => 'apuestas_abiertas',
                    'confirmando_ganador' => 'confirmando_ganador',
                    'finalizada' => 'finalizada',
                    default => 'programada',
                },
            ]);
        });

        Schema::table('platform_movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stream_round_id');
        });

        Schema::table('movements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('stream_round_id');
        });

        Schema::table('bets', function (Blueprint $table) {
            $table->dropIndex(['stream_round_id', 'status']);
            $table->dropConstrainedForeignId('stream_round_id');
        });

        Schema::dropIfExists('stream_rounds');
    }
};
