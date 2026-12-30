<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('delivery_type', 20)->default('diambil')->after('customer_phone');
            $table->text('customer_address')->nullable()->change();
        });

        DB::table('transactions')
            ->whereNotNull('customer_address')
            ->where('customer_address', '!=', '')
            ->update(['delivery_type' => 'diantar']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('transactions')
            ->whereNull('customer_address')
            ->update(['customer_address' => '']);

        Schema::table('transactions', function (Blueprint $table) {
            $table->text('customer_address')->nullable(false)->change();
            $table->dropColumn('delivery_type');
        });
    }
};
