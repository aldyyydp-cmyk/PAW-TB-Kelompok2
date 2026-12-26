<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('transactions')
            ->whereIn('status', ['dicuci', 'dikeringkan', 'disetrika', 'packing'])
            ->update(['status' => 'diproses']);

        DB::table('transactions')
            ->where('status', 'siap_diambil')
            ->update(['status' => 'siap_ambil']);

        // Normalize existing phone numbers (remove dashes/spaces) so editing existing records passes strict validation
        $transactions = DB::table('transactions')->select('id', 'customer_phone')->get();
        foreach ($transactions as $tx) {
            $cleaned = preg_replace('/[^0-9]/', '', (string) $tx->customer_phone);
            if ($cleaned !== '' && $cleaned !== $tx->customer_phone) {
                DB::table('transactions')->where('id', $tx->id)->update(['customer_phone' => $cleaned]);
            }
        }

        $users = DB::table('users')->whereNotNull('phone')->select('id', 'phone')->get();
        foreach ($users as $user) {
            $cleaned = preg_replace('/[^0-9]/', '', (string) $user->phone);
            if ($cleaned !== '' && $cleaned !== $user->phone) {
                DB::table('users')->where('id', $user->id)->update(['phone' => $cleaned]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('transactions')
            ->where('status', 'siap_ambil')
            ->update(['status' => 'siap_diambil']);

        DB::table('transactions')
            ->where('status', 'diproses')
            ->update(['status' => 'dicuci']);
    }
};
