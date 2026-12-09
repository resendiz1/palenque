<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('participante')->after('email');
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('phone')->nullable()->after('password');
            $table->date('birthdate')->nullable()->after('phone');
            $table->string('gender')->nullable()->after('birthdate');
            $table->string('address')->nullable()->after('gender');
            $table->text('bio')->nullable()->after('address');
            $table->string('avatar_path')->nullable()->after('bio');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->timestamp('identity_verified_at')->nullable()->after('phone_verified_at');
            $table->text('two_factor_secret')->nullable()->after('identity_verified_at');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            $table->boolean('notify_email')->default(true)->after('two_factor_confirmed_at');
            $table->boolean('notify_sms')->default(false)->after('notify_email');
            $table->boolean('notify_push')->default(true)->after('notify_sms');
            $table->boolean('notify_promos')->default(false)->after('notify_push');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'role', 'first_name', 'last_name', 'phone', 'birthdate', 'gender',
                'address', 'bio', 'avatar_path', 'phone_verified_at', 'identity_verified_at',
                'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at',
                'notify_email', 'notify_sms', 'notify_push', 'notify_promos',
            ]);
        });
    }
};
