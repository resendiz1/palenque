<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('streams', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
        });

        Schema::table('streams', function (Blueprint $table) {
            $table->foreign('created_by')->references('id')->on('admins')->nullOnDelete();
        });

        Schema::table('movements', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
        });

        Schema::table('movements', function (Blueprint $table) {
            $table->foreign('reviewed_by')->references('id')->on('admins')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('movements', function (Blueprint $table) {
            $table->dropForeign(['reviewed_by']);
        });

        Schema::table('movements', function (Blueprint $table) {
            $table->foreign('reviewed_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('streams', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
        });

        Schema::table('streams', function (Blueprint $table) {
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
        });
    }
};
