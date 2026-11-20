<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_praktik', function (Blueprint $table) {
            $table->increments('id_jadwal');
            $table->unsignedInteger('id_dokter');
            $table->unsignedInteger('id_layanan');
            $table->enum('hari_praktik', [
                'senin',
                'selasa',
                'rabu',
                'kamis',
                'jumat',
                'sabtu',
                'minggu',
            ]);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->integer('kuota_per_slot')->default(1);

            $table->foreign('id_dokter')
                ->references('id_dokter')
                ->on('dokter')
                ->restrictOnDelete();
            $table->foreign('id_layanan')
                ->references('id_layanan')
                ->on('layanan')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_praktik');
    }
};
