<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('guest_name')->nullable();
            $table->string('guest_email')->nullable();
            $table->string('guest_phone', 30)->nullable();
            $table->string('payment_status', 20)->default('unpaid')->index();
        });

        DB::table('courts')->update(['hourly_rate' => 35]);
    }

    public function down(): void
    {
        if (DB::table('reservations')->whereNull('user_id')->exists()) {
            throw new RuntimeException('Guest reservations must be removed before rolling back this migration.');
        }

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['guest_name', 'guest_email', 'guest_phone', 'payment_status']);
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
