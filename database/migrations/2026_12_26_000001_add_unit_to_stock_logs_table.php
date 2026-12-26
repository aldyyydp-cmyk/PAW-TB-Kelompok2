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
        Schema::table('stock_logs', function (Blueprint $table) {
            $table->string('unit', 20)->nullable()->after('material_name');
        });

        $unitsByMaterialId = DB::table('materials')->pluck('unit', 'id');

        foreach ($unitsByMaterialId as $materialId => $unit) {
            DB::table('stock_logs')
                ->where('material_id', $materialId)
                ->whereNull('unit')
                ->update(['unit' => $unit]);
        }

        // Backfill logs whose material was deleted or detached, matching by name where available
        $unitsByName = DB::table('materials')->pluck('unit', 'name');
        $missingLogs = DB::table('stock_logs')
            ->whereNull('unit')
            ->select('id', 'material_name')
            ->get();

        foreach ($missingLogs as $log) {
            $unit = $unitsByName->get($log->material_name);
            if ($unit) {
                DB::table('stock_logs')
                    ->where('id', $log->id)
                    ->update(['unit' => $unit]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stock_logs', function (Blueprint $table) {
            $table->dropColumn('unit');
        });
    }
};
