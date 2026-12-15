<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('streams')->where('status', 'en_vivo')->update(['status' => 'apuestas_abiertas']);

        Schema::table('streams', function (Blueprint $table) {
            $table->dropColumn('offers_open');
        });
    }

    public function down(): void
    {
        Schema::table('streams', function (Blueprint $table) {
            $table->boolean('offers_open')->default(true)->after('status');
        });

        DB::table('streams')->where('status', 'apuestas_abiertas')->update(['status' => 'en_vivo']);
        DB::table('streams')->where('status', 'confirmando_ganador')->update(['status' => 'en_vivo']);
    }
};
