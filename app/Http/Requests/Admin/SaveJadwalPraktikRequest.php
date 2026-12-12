<?php

namespace App\Http\Requests\Admin;

use App\Models\JadwalPraktik;
use App\Support\SlotJadwal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class SaveJadwalPraktikRequest extends FormRequest
{
    private const HARI = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_dokter' => ['required', 'integer', 'exists:dokter,id_dokter'],
            'id_layanan' => ['required', 'integer', 'exists:layanan,id_layanan'],
            'hari_praktik' => ['required', 'in:'.implode(',', self::HARI)],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'kuota_per_slot' => ['required', 'integer', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! app(SlotJadwal::class)->durasiJadwalValid(
                    $this->input('jam_mulai'),
                    $this->input('jam_selesai'),
                )) {
                    $validator->errors()->add(
                        'jam_selesai',
                        'Durasi jadwal harus kelipatan '.config('antrean.durasi_slot_menit').' menit.',
                    );

                    return;
                }

                $jadwal = $this->route('jadwal');
                $bentrok = JadwalPraktik::query()
                    ->where('id_dokter', $this->input('id_dokter'))
                    ->where('hari_praktik', $this->input('hari_praktik'))
                    ->where('jam_mulai', '<', $this->input('jam_selesai'))
                    ->where('jam_selesai', '>', $this->input('jam_mulai'))
                    ->when($jadwal instanceof JadwalPraktik, fn ($query) => $query->where('id_jadwal', '!=', $jadwal->id_jadwal))
                    ->exists();

                if ($bentrok) {
                    $validator->errors()->add('jam_mulai', 'Jadwal dokter pada hari tersebut bertumpang tindih dengan jadwal lain.');
                }

                if ($jadwal instanceof JadwalPraktik) {
                    foreach ($this->kesalahanReservasiAktif($jadwal, [
                        'jam_mulai' => $this->input('jam_mulai'),
                        'jam_selesai' => $this->input('jam_selesai'),
                        'kuota_per_slot' => (int) $this->input('kuota_per_slot'),
                    ]) as $field => $messages) {
                        foreach ($messages as $message) {
                            $validator->errors()->add($field, $message);
                        }
                    }
                }
            },
        ];
    }

    /**
     * @param  array{jam_mulai: string, jam_selesai: string, kuota_per_slot: int}  $data
     * @return array<string, list<string>>
     */
    public function kesalahanReservasiAktif(JadwalPraktik $jadwal, array $data): array
    {
        $slotJadwal = app(SlotJadwal::class);
        $jadwalBaru = new JadwalPraktik([
            'jam_mulai' => $data['jam_mulai'],
            'jam_selesai' => $data['jam_selesai'],
        ]);
        $slotBaru = $slotJadwal->daftar($jadwalBaru);
        $hariIni = Carbon::now('Asia/Makassar')->toDateString();
        $reservasiAktif = $jadwal->reservasi()
            ->where('status', '!=', 'dibatalkan')
            ->whereDate('tanggal_kunjungan', '>=', $hariIni)
            ->orderBy('tanggal_kunjungan')
            ->orderBy('jam_kunjungan')
            ->get(['tanggal_kunjungan', 'jam_kunjungan', 'sumber_pendaftaran']);
        $errors = [];

        foreach ($reservasiAktif as $reservasi) {
            $jamAsli = Carbon::parse($reservasi->jam_kunjungan)->format('H:i:s');
            $jamKunjungan = $reservasi->sumber_pendaftaran === 'online'
                ? $slotJadwal->normalisasiJam($reservasi->jam_kunjungan)
                : $jamAsli;
            $jamMulaiBaru = Carbon::parse($data['jam_mulai'])->format('H:i:s');
            $jamSelesaiBaru = Carbon::parse($data['jam_selesai'])->format('H:i:s');
            $dalamJadwalBaru = $reservasi->sumber_pendaftaran === 'online'
                ? $jamKunjungan !== null && in_array($jamKunjungan, $slotBaru, true)
                : $jamKunjungan >= $jamMulaiBaru && $jamKunjungan < $jamSelesaiBaru;

            if ($dalamJadwalBaru) {
                continue;
            }

            $tanggalLabel = Carbon::parse(
                $reservasi->getRawOriginal('tanggal_kunjungan'),
                'Asia/Makassar',
            )->locale('id')->translatedFormat('d F Y');
            $jamLabel = $reservasi->sumber_pendaftaran === 'online' && $jamKunjungan !== null
                ? $slotJadwal->labelJam($jamKunjungan)
                : Carbon::parse($reservasi->jam_kunjungan)->format('H.i');
            $field = $jamAsli < $jamMulaiBaru ? 'jam_mulai' : 'jam_selesai';

            $errors[$field][] = "Perubahan jadwal ditolak: reservasi aktif pada {$tanggalLabel} pukul {$jamLabel} berada di luar jadwal baru.";

            break;
        }

        $reservasiOnlinePerSlot = $jadwal->reservasi()
            ->where('status', '!=', 'dibatalkan')
            ->where('sumber_pendaftaran', 'online')
            ->whereDate('tanggal_kunjungan', '>=', $hariIni)
            ->select(['tanggal_kunjungan', 'jam_kunjungan'])
            ->selectRaw('COUNT(*) AS jumlah_reservasi')
            ->groupBy('tanggal_kunjungan', 'jam_kunjungan')
            ->orderBy('tanggal_kunjungan')
            ->orderBy('jam_kunjungan')
            ->get();

        foreach ($reservasiOnlinePerSlot as $reservasi) {
            if ((int) $reservasi->jumlah_reservasi <= $data['kuota_per_slot']) {
                continue;
            }

            $tanggalLabel = Carbon::parse(
                $reservasi->getRawOriginal('tanggal_kunjungan'),
                'Asia/Makassar',
            )->locale('id')->translatedFormat('d F Y');
            $jamLabel = $slotJadwal->labelJam($reservasi->jam_kunjungan);

            $errors['kuota_per_slot'][] = "Kuota per slot tidak dapat diturunkan: {$reservasi->jumlah_reservasi} reservasi online aktif pada {$tanggalLabel} pukul {$jamLabel}, melebihi kuota baru {$data['kuota_per_slot']}.";

            break;
        }

        return $errors;
    }

    public function messages(): array
    {
        return [
            'id_dokter.required' => 'Dokter wajib dipilih.',
            'id_dokter.integer' => 'Pilihan dokter tidak valid.',
            'id_dokter.exists' => 'Dokter yang dipilih tidak ditemukan.',
            'id_layanan.required' => 'Layanan wajib dipilih.',
            'id_layanan.integer' => 'Pilihan layanan tidak valid.',
            'id_layanan.exists' => 'Layanan yang dipilih tidak ditemukan.',
            'hari_praktik.required' => 'Hari praktik wajib dipilih.',
            'hari_praktik.in' => 'Hari praktik harus dipilih antara Senin dan Minggu.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid.',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
            'kuota_per_slot.required' => 'Kuota per slot wajib diisi.',
            'kuota_per_slot.integer' => 'Kuota per slot harus berupa bilangan bulat.',
            'kuota_per_slot.min' => 'Kuota per slot tidak boleh kurang dari 0.',
        ];
    }
}
