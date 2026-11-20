# Sistem Reservasi dan Antrean Klinik Dr. Wayan Budiana

Aplikasi web Laravel untuk reservasi layanan, pendaftaran walk-in, pengelolaan antrean gabungan, dan portal dokter pada Klinik Dr. Wayan Budiana, M.Kes di Ubud, Gianyar, Bali.

## Kebutuhan

- PHP 8.3 atau yang didukung Laravel
- Composer
- Node.js dan npm
- MariaDB/MySQL

## Instalasi

1. Kloning repositori:
   ```bash
   git clone <url-repositori>
   cd klinik-reservasi-antrean
   ```
2. Pasang dependensi PHP:
   ```bash
   composer install
   ```
3. Pasang dependensi aset:
   ```bash
   npm install
   ```
4. Buat berkas lingkungan:
   ```bash
   cp .env.example .env
   ```
5. Isi `DB_*` pada `.env` sesuai basis data MariaDB/MySQL, lalu:
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   npm run build
   php artisan serve
   ```

Untuk membuat ulang seluruh basis data beserta data awal:

```bash
php artisan migrate:fresh --seed
```

## Akun awal

| Peran | Username | Kata Sandi Sementara |
|---|---|---|
| Admin | `admin` | `GantiSementara123!` |
| Dokter | `dokter1` | `GantiSementara123!` |
| Dokter | `dokter2` | `GantiSementara123!` |
| Dokter | `dokter3` | `GantiSementara123!` |
| Dokter | `dokter4` | `GantiSementara123!` |

**WAJIB mengganti semua kata sandi sementara sebelum aplikasi dipakai sungguhan.** Jangan menggunakan kata sandi ini pada lingkungan produksi.

## Peran pengguna

- **Pasien:** melihat layanan dan jadwal, membuat reservasi, melihat riwayat, serta membatalkan reservasi miliknya yang berstatus Menunggu.
- **Admin:** mengelola data master, akun admin/dokter, walk-in, reservasi, dan antrean.
- **Dokter:** melihat jadwal sendiri dan daftar pasien pada jadwal yang dipilih secara hanya-baca.

## Pengujian

```bash
php artisan test
./vendor/bin/pint
npm run build
```
