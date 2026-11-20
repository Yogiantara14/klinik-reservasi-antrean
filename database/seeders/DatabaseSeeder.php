<?php

namespace Database\Seeders;

use App\Models\Dokter;
use App\Models\JadwalPraktik;
use App\Models\Layanan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $layanan = [];

        foreach (['Umum', 'Spesialis Gigi', 'Spesialis Mata', 'Spesialis Kulit'] as $namaLayanan) {
            $layanan[$namaLayanan] = Layanan::query()->updateOrCreate(['nama_layanan' => $namaLayanan]);
        }

        // Kata sandi berikut hanya untuk akun awal dan harus diganti sebelum digunakan.
        $kataSandiSementara = 'GantiSementara123!';

        User::query()->updateOrCreate([
            'username' => 'admin',
        ], [
            'password_hash' => Hash::make($kataSandiSementara),
            'role' => 'admin',
        ]);

        $dataDokter = [
            ['username' => 'dokter1', 'nama' => 'Dokter Umum', 'spesialisasi' => 'Umum', 'layanan' => 'Umum'],
            ['username' => 'dokter2', 'nama' => 'Dokter Spesialis Gigi', 'spesialisasi' => 'Spesialis Gigi', 'layanan' => 'Spesialis Gigi'],
            ['username' => 'dokter3', 'nama' => 'Dokter Spesialis Mata', 'spesialisasi' => 'Spesialis Mata', 'layanan' => 'Spesialis Mata'],
            ['username' => 'dokter4', 'nama' => 'Dokter Spesialis Kulit', 'spesialisasi' => 'Spesialis Kulit', 'layanan' => 'Spesialis Kulit'],
        ];

        $dokterPerLayanan = [];

        foreach ($dataDokter as $data) {
            $akun = User::query()->updateOrCreate([
                'username' => $data['username'],
            ], [
                'password_hash' => Hash::make($kataSandiSementara),
                'role' => 'dokter',
            ]);

            $dokterPerLayanan[$data['layanan']] = Dokter::query()->updateOrCreate([
                'id_user' => $akun->id_user,
            ], [
                'nama_dokter' => $data['nama'],
                'spesialisasi' => $data['spesialisasi'],
            ]);
        }

        $hari = [
            'senin',
            'selasa',
            'rabu',
            'kamis',
            'jumat',
            'sabtu',
            'minggu',
        ];

        // Kuota ini hanya contoh dan harus disesuaikan dengan kapasitas klinik.
        foreach ($hari as $namaHari) {
            JadwalPraktik::query()->updateOrCreate([
                'id_dokter' => $dokterPerLayanan['Umum']->id_dokter,
                'id_layanan' => $layanan['Umum']->id_layanan,
                'hari_praktik' => $namaHari,
                'jam_mulai' => '07:00:00',
                'jam_selesai' => '10:00:00',
            ], [
                'kuota_per_slot' => 3,
            ]);
            JadwalPraktik::query()->updateOrCreate([
                'id_dokter' => $dokterPerLayanan['Umum']->id_dokter,
                'id_layanan' => $layanan['Umum']->id_layanan,
                'hari_praktik' => $namaHari,
                'jam_mulai' => '16:00:00',
                'jam_selesai' => '21:00:00',
            ], [
                'kuota_per_slot' => 3,
            ]);
        }

        foreach ([
            'Spesialis Mata' => ['senin', 'selasa', 'rabu', 'kamis', 'jumat'],
            'Spesialis Gigi' => ['senin', 'selasa', 'rabu', 'kamis', 'jumat'],
            'Spesialis Kulit' => ['senin', 'rabu', 'jumat'],
        ] as $namaLayanan => $hariPraktik) {
            foreach ($hariPraktik as $namaHari) {
                JadwalPraktik::query()->updateOrCreate([
                    'id_dokter' => $dokterPerLayanan[$namaLayanan]->id_dokter,
                    'id_layanan' => $layanan[$namaLayanan]->id_layanan,
                    'hari_praktik' => $namaHari,
                    'jam_mulai' => '18:00:00',
                    'jam_selesai' => '20:00:00',
                ], [
                    'kuota_per_slot' => 2,
                ]);
            }
        }
    }
}
