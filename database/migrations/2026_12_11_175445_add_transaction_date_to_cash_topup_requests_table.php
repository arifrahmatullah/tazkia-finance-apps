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
        Schema::table('cash_topup_requests', function (Blueprint $table) {
            // Tanggal transfer beneran terjadi di rekening -- bisa beda dari tanggal input
            // kalau lupa dicatat pas hari H. Dipakai juga sebagai entry_date jurnal supaya
            // posisinya sesuai periode kejadian, bukan periode input.
            $table->date('transaction_date')->nullable()->after('amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cash_topup_requests', function (Blueprint $table) {
            $table->dropColumn('transaction_date');
        });
    }
};
