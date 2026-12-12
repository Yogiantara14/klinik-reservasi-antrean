# ERD dan Kamus Data — Sistem Reservasi dan Antrean Klinik Dr. Wayan Budiana, M.Kes

Sumber kebenaran untuk nama tabel, kolom, tipe data, dan kunci. Sistem memiliki tepat **6 tabel aplikasi**, total **32 kolom**. Kolom di luar daftar ini tidak boleh ditambahkan tanpa persetujuan pengembang.

## Ringkasan seluruh kamus data

| Kode | Nama Tabel | Jumlah Kolom | Fungsi |
|---|---|---|---|
| D1 | `users` | 4 | Menyimpan akun dan peran pengguna. |
| D2 | `pasien` | 5 | Menyimpan identitas Pasien. |
| D3 | `dokter` | 4 | Menyimpan identitas dan spesialisasi Dokter. |
| D4 | `layanan` | 2 | Menyimpan jenis Layanan klinik. |
| D5 | `jadwal_praktik` | 7 | Menyimpan jadwal dan Kuota per Slot reservasi online. |
| D6 | `reservasi` | 10 | Menyimpan reservasi online dan walk-in beserta jam kunjungan dan status antrean. |
| | **Total** | **32** | **6 tabel** |

## Diagram ERD (Mermaid)

```mermaid
erDiagram
    USERS ||--o| PASIEN : memiliki
    USERS ||--o| DOKTER : menjadi_akun
    DOKTER ||--o{ JADWAL_PRAKTIK : memiliki
    LAYANAN ||--o{ JADWAL_PRAKTIK : menyediakan
    PASIEN ||--o{ RESERVASI : melakukan
    JADWAL_PRAKTIK ||--o{ RESERVASI : menjadi_acuan
    LAYANAN ||--o{ RESERVASI : mengelompokkan

    USERS {
        INT id_user PK
        VARCHAR username UK
        VARCHAR password_hash
        ENUM role
    }
    PASIEN {
        INT id_pasien PK
        INT id_user FK
        VARCHAR nama_lengkap
        CHAR nik UK
        VARCHAR no_whatsapp
    }
    DOKTER {
        INT id_dokter PK
        INT id_user FK
        VARCHAR nama_dokter
        VARCHAR spesialisasi
    }
    LAYANAN {
        INT id_layanan PK
        VARCHAR nama_layanan UK
    }
    JADWAL_PRAKTIK {
        INT id_jadwal PK
        INT id_dokter FK
        INT id_layanan FK
        ENUM hari_praktik
        TIME jam_mulai
        TIME jam_selesai
        INT kuota_per_slot
    }
    RESERVASI {
        INT id_reservasi PK
        INT id_pasien FK
        INT id_jadwal FK
        INT id_layanan FK
        DATE tanggal_kunjungan
        TIME jam_kunjungan
        INT nomor_antrean
        ENUM sumber_pendaftaran
        ENUM status
        INT jumlah_dilewati
    }
```

## Relasi dan kardinalitas

| Relasi | Kardinalitas | Keterangan |
|---|---|---|
| `users` — `pasien` | 1 : 0..1 | Pasien walk-in tidak wajib memiliki akun. Pasien online wajib memiliki akun. |
| `users` — `dokter` | 1 : 0..1 | Setiap Dokter wajib memiliki satu akun. |
| `dokter` — `jadwal_praktik` | 1 : N | Satu Dokter dapat memiliki banyak jadwal. |
| `layanan` — `jadwal_praktik` | 1 : N | Satu Layanan dapat memiliki banyak jadwal. |
| `pasien` — `reservasi` | 1 : N | Satu Pasien dapat memiliki banyak reservasi. |
| `jadwal_praktik` — `reservasi` | 1 : N | Satu jadwal dapat dipilih oleh banyak reservasi. |
| `layanan` — `reservasi` | 1 : N | Nomor antrean dikelompokkan per Layanan dan tanggal kunjungan. |

---

## 1. Kamus Data Tabel Users (D1)

Tabel `users` digunakan untuk menyimpan informasi akun login seluruh pengguna sistem, yaitu Pasien, Admin, dan Dokter.

| Nama Kolom | Tipe Data | Panjang | Kunci | NULL? | Default | Keterangan |
|---|---|---|---|---|---|---|
| `id_user` | INT | - | PK | Tidak | AUTO_INCREMENT | Identitas unik akun pengguna. |
| `username` | VARCHAR | 50 | UNIQUE | Tidak | - | Nama pengguna untuk login ke sistem. |
| `password_hash` | VARCHAR | 255 | - | Tidak | - | Kata sandi yang telah dienkripsi menggunakan metode hashing. |
| `role` | ENUM | - | - | Tidak | - | Peran pengguna, terdiri dari pasien, admin, dan dokter. |

Nilai ENUM `role`: `pasien`, `admin`, `dokter`.

## 2. Kamus Data Tabel Pasien (D2)

Tabel `pasien` digunakan untuk menyimpan identitas seluruh pasien, baik pasien yang melakukan reservasi online maupun pasien yang mendaftar secara langsung (walk-in).

| Nama Kolom | Tipe Data | Panjang | Kunci | NULL? | Default | Keterangan |
|---|---|---|---|---|---|---|
| `id_pasien` | INT | - | PK | Tidak | AUTO_INCREMENT | Identitas unik Pasien. |
| `id_user` | INT | - | FK, UNIQUE | Ya | NULL | Menghubungkan identitas Pasien dengan akun pada tabel `users`. |
| `nama_lengkap` | VARCHAR | 100 | - | Tidak | - | Nama lengkap Pasien. |
| `nik` | CHAR | 16 | UNIQUE | Tidak | - | Nomor Induk Kependudukan Pasien. |
| `no_whatsapp` | VARCHAR | 20 | - | Tidak | - | Nomor WhatsApp atau telepon aktif Pasien. |

Catatan: kolom `id_user` boleh NULL karena pasien walk-in tidak diwajibkan memiliki akun. Pasien yang melakukan reservasi online harus mempunyai akun yang terhubung dengan identitasnya.

## 3. Kamus Data Tabel Dokter (D3)

Tabel `dokter` digunakan untuk menyimpan informasi identitas Dokter yang mempunyai akses login ke dalam sistem.

| Nama Kolom | Tipe Data | Panjang | Kunci | NULL? | Default | Keterangan |
|---|---|---|---|---|---|---|
| `id_dokter` | INT | - | PK | Tidak | AUTO_INCREMENT | Identitas unik Dokter. |
| `id_user` | INT | - | FK, UNIQUE | Tidak | - | Menghubungkan data Dokter dengan akun login pada tabel `users`. |
| `nama_dokter` | VARCHAR | 100 | - | Tidak | - | Nama lengkap Dokter. |
| `spesialisasi` | VARCHAR | 50 | - | Tidak | - | Bidang spesialisasi Dokter, diisi saat data Dokter ditambahkan (misalnya Umum, Spesialis Gigi). |

Catatan: setiap Dokter wajib memiliki akun pada tabel `users` agar dapat login dan melihat Jadwal Praktik serta daftar pasiennya.

## 4. Kamus Data Tabel Layanan (D4)

Tabel `layanan` digunakan untuk menyimpan informasi jenis pelayanan kesehatan yang tersedia di Klinik Dr. Wayan Budiana.

| Nama Kolom | Tipe Data | Panjang | Kunci | NULL? | Default | Keterangan |
|---|---|---|---|---|---|---|
| `id_layanan` | INT | - | PK | Tidak | AUTO_INCREMENT | Identitas unik Layanan. |
| `nama_layanan` | VARCHAR | 50 | UNIQUE | Tidak | - | Nama jenis Layanan yang tersedia di klinik. |

Data Layanan yang digunakan:

| No. | Nama Layanan |
|---|---|
| 1 | Umum |
| 2 | Spesialis Gigi |
| 3 | Spesialis Mata |
| 4 | Spesialis Kulit |

## 5. Kamus Data Tabel Jadwal Praktik (D5)

Tabel `jadwal_praktik` digunakan untuk menyimpan informasi jadwal praktik Dokter berdasarkan jenis Layanan, hari, jam praktik, dan Kuota per Slot untuk reservasi online.

| Nama Kolom | Tipe Data | Panjang | Kunci | NULL? | Default | Keterangan |
|---|---|---|---|---|---|---|
| `id_jadwal` | INT | - | PK | Tidak | AUTO_INCREMENT | Identitas unik Jadwal Praktik. |
| `id_dokter` | INT | - | FK | Tidak | - | Menghubungkan jadwal dengan Dokter yang bertugas. |
| `id_layanan` | INT | - | FK | Tidak | - | Menghubungkan jadwal dengan jenis Layanan. |
| `hari_praktik` | ENUM | - | - | Tidak | - | Hari praktik Dokter dalam satu minggu. |
| `jam_mulai` | TIME | - | - | Tidak | - | Waktu dimulainya praktik Dokter. |
| `jam_selesai` | TIME | - | - | Tidak | - | Waktu berakhirnya praktik Dokter. |
| `kuota_per_slot` | INT | - | - | Tidak | `1` | Jumlah maksimal reservasi online pada setiap slot jam kunjungan (durasi slot 30 menit) dalam satu pelaksanaan jadwal. |

Nilai ENUM `hari_praktik`: `senin`, `selasa`, `rabu`, `kamis`, `jumat`, `sabtu`, `minggu`.

Contoh data Jadwal Praktik:

| id_jadwal | id_dokter | id_layanan | hari_praktik | jam_mulai | jam_selesai | kuota_per_slot |
|---|---|---|---|---|---|---|
| 1 | 1 | 1 | senin | 07:00 | 10:00 | 3 |
| 2 | 1 | 1 | senin | 16:00 | 21:00 | 3 |
| 3 | 2 | 2 | senin | 18:00 | 20:00 | 2 |
| 4 | 3 | 3 | senin | 18:00 | 20:00 | 2 |
| 5 | 4 | 4 | senin | 18:00 | 20:00 | 2 |

Angka Kuota per Slot pada contoh hanya ilustrasi, bukan ketentuan kuota sebenarnya dari klinik.

Catatan:
1. Setiap sesi praktik disimpan sebagai satu baris data. Misalnya, jadwal Dokter Umum pukul 07.00–10.00 dan 16.00–21.00 disimpan secara terpisah, tetapi tetap memiliki Layanan yang sama.
2. Slot jam kunjungan **tidak disimpan** sebagai baris tersendiri, melainkan dihitung dari `jam_mulai` sampai `jam_selesai` dengan durasi 30 menit (nilai tetap pada konfigurasi aplikasi). Contoh jadwal 07:00–10:00 menghasilkan slot 07:00, 07:30, 08:00, 08:30, 09:00, dan 09:30; jadwal 18:00–20:00 menghasilkan slot 18:00, 18:30, 19:00, dan 19:30.

## 6. Kamus Data Tabel Reservasi (D6)

Tabel `reservasi` digunakan untuk menyimpan seluruh data pendaftaran Pasien, baik reservasi online maupun Pendaftaran Walk-in. Kedua sumber pendaftaran disimpan dalam satu tabel agar dapat dikelola dalam Antrean Gabungan.

| Nama Kolom | Tipe Data | Panjang | Kunci | NULL? | Default | Keterangan |
|---|---|---|---|---|---|---|
| `id_reservasi` | INT | - | PK | Tidak | AUTO_INCREMENT | Identitas unik data pendaftaran. |
| `id_pasien` | INT | - | FK | Tidak | - | Menghubungkan pendaftaran dengan data Pasien. |
| `id_jadwal` | INT | - | FK | Tidak | - | Menghubungkan pendaftaran dengan Jadwal Praktik yang dipilih. |
| `id_layanan` | INT | - | FK | Tidak | - | Menghubungkan pendaftaran dengan Layanan untuk pengelompokan Nomor Antrean. |
| `tanggal_kunjungan` | DATE | - | - | Tidak | - | Tanggal pelaksanaan kunjungan Pasien. |
| `jam_kunjungan` | TIME | - | - | Tidak | - | Awal slot yang dipilih untuk reservasi online atau waktu pendaftaran sebenarnya dalam timezone Asia/Makassar untuk walk-in. |
| `nomor_antrean` | INT | - | - | Tidak | - | Nomor antrean yang diterima Pasien berdasarkan Layanan dan tanggal kunjungan. |
| `sumber_pendaftaran` | ENUM | - | - | Tidak | - | Menunjukkan sumber pendaftaran, yaitu online atau walk_in. |
| `status` | ENUM | - | - | Tidak | `menunggu` | Menunjukkan kondisi pendaftaran Pasien. |
| `jumlah_dilewati` | INT | - | - | Tidak | `0` | Menyimpan jumlah penundaan giliran ketika Pasien belum hadir. |

Nilai ENUM `sumber_pendaftaran`: `online`, `walk_in`.

Nilai ENUM `status`: `menunggu`, `dilewati`, `sedang_dilayani`, `selesai`, `dibatalkan`.

Contoh data Reservasi:

| id_reservasi | id_pasien | id_jadwal | id_layanan | tanggal_kunjungan | jam_kunjungan | nomor_antrean | sumber_pendaftaran | status | jumlah_dilewati |
|---|---|---|---|---|---|---|---|---|---|
| 1 | 1 | 1 | 1 | 2026-11-20 | 07:00 | 1 | online | menunggu | 0 |
| 2 | 2 | 1 | 1 | 2026-11-20 | 07:00 | 2 | walk_in | menunggu | 0 |
| 3 | 3 | 2 | 1 | 2026-11-20 | 16:00 | 3 | online | sedang_dilayani | 0 |
| 4 | 4 | 2 | 1 | 2026-11-20 | 16:30 | 4 | walk_in | dilewati | 1 |
| 5 | 5 | 1 | 1 | 2026-11-20 | 07:30 | 5 | online | dibatalkan | 0 |

Data di atas hanya contoh untuk memperlihatkan struktur penyimpanan dan bukan data pasien sebenarnya.

Catatan penting:
1. `id_jadwal` menunjukkan sesi praktik yang dipilih pasien.
2. `id_layanan` digunakan agar Nomor Antrean dapat dikelompokkan berdasarkan Layanan dan tanggal, bukan berdasarkan sesi praktik.
3. Kuota dihitung per slot: jumlah pendaftaran dengan `sumber_pendaftaran` = online dan `status` bukan dibatalkan pada `id_jadwal`, `tanggal_kunjungan`, dan `jam_kunjungan` yang sama, dibandingkan dengan `kuota_per_slot`.
4. Pendaftaran walk-in tidak menggunakan pemeriksaan kuota, tetapi tetap mendapatkan Nomor Antrean.
5. `jumlah_dilewati` dimulai dari 0 dan bertambah ketika pasien belum hadir saat dipanggil.
