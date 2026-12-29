<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('payment_gateway', 30)->nullable()->after('payment_method')->index();
            $table->string('payment_channel', 50)->nullable()->after('payment_gateway');
            $table->string('gateway_order_id', 64)->nullable()->unique()->after('payment_channel');
            $table->string('gateway_transaction_id', 100)->nullable()->after('gateway_order_id');
            $table->string('gateway_status', 30)->nullable()->after('gateway_transaction_id')->index();
            $table->string('snap_token', 255)->nullable()->after('gateway_status');
            $table->text('payment_url')->nullable()->after('snap_token');
            $table->timestamp('gateway_expired_at')->nullable()->after('payment_url');
            $table->json('gateway_payload')->nullable()->after('gateway_expired_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropUnique(['gateway_order_id']);
            $table->dropIndex(['payment_gateway']);
            $table->dropIndex(['gateway_status']);
            $table->dropColumn([
                'payment_gateway',
                'payment_channel',
                'gateway_order_id',
                'gateway_transaction_id',
                'gateway_status',
                'snap_token',
                'payment_url',
                'gateway_expired_at',
                'gateway_payload',
            ]);
        });
    }
};
