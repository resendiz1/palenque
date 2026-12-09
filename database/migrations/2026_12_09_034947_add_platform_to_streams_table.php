<?php

use App\Enums\StreamPlatform;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('streams', function (Blueprint $table) {
            $table->string('platform')->nullable()->after('status')->index();
        });

        DB::table('streams')
            ->whereNull('platform')
            ->where(function ($query) {
                $query->where('embed_src', 'like', '%facebook.com%')
                    ->orWhere('source_href', 'like', '%facebook.com%');
            })
            ->update(['platform' => StreamPlatform::Facebook->value]);
    }

    public function down(): void
    {
        Schema::table('streams', function (Blueprint $table) {
            $table->dropIndex(['platform']);
            $table->dropColumn('platform');
        });
    }
};
