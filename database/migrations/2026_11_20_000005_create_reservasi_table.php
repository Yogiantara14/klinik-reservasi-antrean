<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservasi', function (Blueprint $table) {
            $table->increments('id_reservasi');
            $table->unsignedInteger('id_pasien');
            $table->unsignedInteger('id_jadwal');
            $table->unsignedInteger('id_layanan');
            $table->date('tanggal_kunjungan');
            $table->time('jam_kunjungan');
            $table->integer('nomor_antrean');
            $table->enum('sumber_pendaftaran', ['online', 'walk_in']);
            $table->enum('status', [
                'menunggu',
                'dilewati',
                'sedang_dilayani',
                'selesai',
                'dibatalkan',
            ])->default('menunggu');
            $table->integer('jumlah_dilewati')->default(0);

            $table->foreign('id_pasien')
                ->references('id_pasien')
                ->on('pasien')
                ->restrictOnDelete();
            $table->foreign('id_jadwal')
                ->references('id_jadwal')
                ->on('jadwal_praktik')
                ->restrictOnDelete();
            $table->foreign('id_layanan')
                ->references('id_layanan')
                ->on('layanan')
                ->restrictOnDelete();

            $table->unique(
                ['id_layanan', 'tanggal_kunjungan', 'nomor_antrean'],
                'reservasi_layanan_tanggal_nomor_unique'
            );
            $table->index(
                ['id_layanan', 'tanggal_kunjungan', 'status'],
                'reservasi_layanan_tanggal_status_index'
            );
            $table->index(
                ['id_jadwal', 'tanggal_kunjungan'],
                'reservasi_jadwal_tanggal_index'
            );
            $table->index(
                ['id_jadwal', 'tanggal_kunjungan', 'jam_kunjungan'],
                'reservasi_jadwal_tanggal_jam_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservasi');
    }
};
