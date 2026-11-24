<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->index('tanggal_bayar', 'pembayaran_tanggal_bayar_idx');
            $table->index(['status', 'jatuh_tempo'], 'pembayaran_status_jatuh_tempo_idx');
            $table->index(['status', 'tanggal_bayar'], 'pembayaran_status_tanggal_bayar_idx');
        });

        Schema::table('kontrak_sewa', function (Blueprint $table) {
            $table->index('tanggal_mulai', 'kontrak_sewa_tanggal_mulai_idx');
            $table->index('tanggal_selesai', 'kontrak_sewa_tanggal_selesai_idx');
            $table->index(['status', 'tanggal_selesai'], 'kontrak_sewa_status_selesai_idx');
        });

        Schema::table('pengeluaran', function (Blueprint $table) {
            $table->index('kategori', 'pengeluaran_kategori_idx');
            $table->index(['kategori', 'tanggal'], 'pengeluaran_kategori_tanggal_idx');
        });

        Schema::table('perbaikan', function (Blueprint $table) {
            $table->index('tanggal_lapor', 'perbaikan_tanggal_lapor_idx');
            $table->index(['status', 'tanggal_lapor'], 'perbaikan_status_lapor_idx');
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropIndex('pembayaran_tanggal_bayar_idx');
            $table->dropIndex('pembayaran_status_jatuh_tempo_idx');
            $table->dropIndex('pembayaran_status_tanggal_bayar_idx');
        });

        Schema::table('kontrak_sewa', function (Blueprint $table) {
            $table->dropIndex('kontrak_sewa_tanggal_mulai_idx');
            $table->dropIndex('kontrak_sewa_tanggal_selesai_idx');
            $table->dropIndex('kontrak_sewa_status_selesai_idx');
        });

        Schema::table('pengeluaran', function (Blueprint $table) {
            $table->dropIndex('pengeluaran_kategori_idx');
            $table->dropIndex('pengeluaran_kategori_tanggal_idx');
        });

        Schema::table('perbaikan', function (Blueprint $table) {
            $table->dropIndex('perbaikan_tanggal_lapor_idx');
            $table->dropIndex('perbaikan_status_lapor_idx');
        });
    }
};
