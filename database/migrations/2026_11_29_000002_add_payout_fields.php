<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tujuan pencairan dana freelancer (bank / e-wallet)
        Schema::table('users', function (Blueprint $table) {
            $table->string('payout_provider', 40)->nullable();
            $table->string('payout_account_number', 30)->nullable();
            $table->string('payout_account_name', 100)->nullable();
        });

        // Catatan pencairan oleh admin
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('paid_out_at')->nullable();
            $table->string('payout_note', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['paid_out_at', 'payout_note']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['payout_provider', 'payout_account_number', 'payout_account_name']);
        });
    }
};
