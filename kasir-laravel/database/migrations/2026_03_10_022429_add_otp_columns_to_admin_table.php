<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->string('no_wa', 20)->nullable()->after('email');
            $table->string('otp_code', 10)->nullable()->after('password_request_status');
            $table->timestamp('otp_expired_at')->nullable()->after('otp_code');
        });
    }

    public function down(): void
    {
        Schema::table('admin', function (Blueprint $table) {
            $table->dropColumn(['no_wa', 'otp_code', 'otp_expired_at']);
        });
    }
};