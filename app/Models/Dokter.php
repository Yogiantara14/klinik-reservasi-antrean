<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dokter extends Model
{
    protected $table = 'dokter';

    protected $primaryKey = 'id_dokter';

    public $timestamps = false;

    protected $fillable = [
        'id_user',
        'nama_dokter',
        'spesialisasi',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function jadwalPraktik(): HasMany
    {
        return $this->hasMany(JadwalPraktik::class, 'id_dokter', 'id_dokter');
    }

    public function ringkasanJadwalPraktik(): array
    {
        $hariUrut = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];
        $namaHari = [
            'senin' => 'Senin',
            'selasa' => 'Selasa',
            'rabu' => 'Rabu',
            'kamis' => 'Kamis',
            'jumat' => 'Jumat',
            'sabtu' => 'Sabtu',
            'minggu' => 'Minggu',
        ];
        $jadwalPerHari = array_fill_keys($hariUrut, []);

        foreach ($this->jadwalPraktik as $jadwal) {
            $jamMulai = str_replace(':', '.', substr($jadwal->jam_mulai, 0, 5));
            $jamSelesai = str_replace(':', '.', substr($jadwal->jam_selesai, 0, 5));
            $jadwalPerHari[$jadwal->hari_praktik][] = "{$jamMulai}–{$jamSelesai}";
        }

        $kelompok = [];

        foreach ($jadwalPerHari as $hari => $jam) {
            if ($jam === []) {
                continue;
            }

            sort($jam);
            $jam = array_values(array_unique($jam));
            $kunci = implode('|', $jam);
            $kelompok[$kunci]['jam'] = $jam;
            $kelompok[$kunci]['hari'][] = $hari;
        }

        $ringkasan = [];

        foreach ($kelompok as $data) {
            $semuaHari = count($data['hari']) === count($hariUrut);
            $hariTampil = $semuaHari
                ? 'Setiap hari'
                : $this->ringkasHari($data['hari'], $hariUrut, $namaHari);
            $jamTampil = implode(' dan ', $data['jam']);
            $ringkasan[] = "{$hariTampil}: {$jamTampil} WITA";
        }

        return $ringkasan;
    }

    private function ringkasHari(array $hari, array $hariUrut, array $namaHari): string
    {
        $rentang = [];
        $rentangMulai = $hari[0];
        $hariSebelumnya = $hari[0];

        foreach (array_slice($hari, 1) as $nama) {
            if (array_search($nama, $hariUrut, true) === array_search($hariSebelumnya, $hariUrut, true) + 1) {
                $hariSebelumnya = $nama;

                continue;
            }

            $rentang[] = $this->formatRentangHari($rentangMulai, $hariSebelumnya, $namaHari);
            $rentangMulai = $nama;
            $hariSebelumnya = $nama;
        }

        $rentang[] = $this->formatRentangHari($rentangMulai, $hariSebelumnya, $namaHari);

        return implode(', ', $rentang);
    }

    private function formatRentangHari(string $mulai, string $selesai, array $namaHari): string
    {
        return $mulai === $selesai
            ? $namaHari[$mulai]
            : "{$namaHari[$mulai]}–{$namaHari[$selesai]}";
    }
}
