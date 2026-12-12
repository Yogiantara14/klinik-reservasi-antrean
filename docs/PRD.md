# PRD — Sistem Informasi Reservasi dan Manajemen Antrean Klinik Berbasis Web

Klinik Dr. Wayan Budiana, M.Kes (Ubud, Gianyar, Bali)
Versi 1.0 — dokumen acuan untuk pengembangan (vibe coding) bersama AI.

---

## 0. Cara memakai dokumen ini (untuk AI dan pengembang)

1. Dokumen ini adalah sumber kebenaran. Jika permintaan bertentangan dengan dokumen ini, ikuti dokumen ini dan beri tahu pengembang.
2. Kerjakan **satu tahap** (Bagian 10) dalam satu permintaan. Jangan membuat fitur dari tahap berikutnya.
3. Sistem memakai tepat **6 tabel aplikasi** sesuai `docs/ERD.md` (Bagian 6). Jangan menambah tabel baru atau kolom di luar kamus data tanpa persetujuan pengembang. Tabel teknis bawaan Laravel (`migrations`) dibolehkan; atur `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync` agar tidak ada tabel teknis lain.
4. Semua aturan di Bagian 5 (aturan bisnis) harus ditegakkan di **sisi server**, bukan hanya di tampilan.
5. Pemeriksaan kuota dan penerbitan nomor antrean wajib berada dalam **transaksi basis data dengan penguncian baris** agar dua pendaftaran serentak tidak melampaui kuota atau menghasilkan nomor ganda.
6. Antarmuka berbahasa Indonesia baku. Penamaan kode, tabel, dan kolom memakai bahasa Indonesia `snake_case` sesuai Bagian 6.
7. Setelah tiap tahap selesai: jalankan, uji kriteria penerimaan tahap itu, lalu commit.
8. Bagian bertanda **[ASUMSI]** adalah keputusan sementara yang boleh diubah pengembang.

---

## 1. Ringkasan produk

### Masalah
Pendaftaran pasien di klinik dilakukan lewat tiga saluran terpisah (datang langsung, WhatsApp, telepon). Admin mencatat dan mengatur antrean secara manual sehingga berisiko salah catat dan pendaftaran ganda. Pasien tidak bisa melihat jadwal, status, dan riwayat reservasinya secara mandiri. Reservasi online dan pasien walk-in belum berada dalam satu antrean.

### Solusi
Sistem web yang memungkinkan:
- Pasien melihat layanan dan jadwal, mendaftar akun, melakukan reservasi online, dan memantau status serta nomor antrean.
- Admin mengelola data master, mendaftarkan pasien walk-in, dan mengelola antrean gabungan (online + walk-in).
- Dokter melihat jadwal dan daftar pasiennya (hanya baca).

### Tujuan
- Satu antrean gabungan per layanan dan tanggal kunjungan.
- Tidak ada pendaftaran ganda dan kuota online tidak terlampaui.
- Admin dapat memanggil, mengonfirmasi, menunda, dan menyelesaikan pelayanan pasien dari satu dasbor.

---

## 2. Teknologi

| Komponen | Pilihan |
|---|---|
| Framework | Laravel (PHP), versi stabil terbaru yang sesuai dengan PHP terpasang |
| Basis data | MySQL/MariaDB, collation `utf8mb4_unicode_ci` |
| Tampilan | Blade + Tailwind CSS (Vite), responsif untuk komputer dan ponsel |
| Autentikasi | Laravel Breeze (Blade), dengan kolom peran |
| Lingkungan | WSL2 (Ubuntu), VS Code, Git |

---

## 3. Peran dan hak akses

| Kemampuan | Tamu (belum login) | Pasien | Admin | Dokter |
|---|:-:|:-:|:-:|:-:|
| Melihat informasi layanan, dokter, dan jadwal praktik (situs publik, tanpa login) | Ya | Ya | Ya | Ya |
| Registrasi akun pasien | Ya | — | — | — |
| Login | Ya | Ya | Ya | Ya |
| Reservasi online | — | Ya | — | — |
| Melihat riwayat, status, nomor antrean milik sendiri | — | Ya | — | — |
| Membatalkan reservasi milik sendiri (status menunggu) | — | Ya | — | — |
| Kelola data pasien (cari NIK, tambah, ubah) | — | — | Ya | — |
| Kelola data dokter dan **akunnya** | — | — | Ya | — |
| Kelola akun Admin | — | — | Ya | — |
| Kelola data layanan | — | — | Ya | — |
| Kelola jadwal praktik dan kuota | — | — | Ya | — |
| Mendaftarkan pasien walk-in | — | — | Ya | — |
| Melihat informasi reservasi (daftar, detail, filter, pantau kuota) | — | — | Ya | — |
| Mengelola antrean (panggil, konfirmasi hadir, tunda, selesai) | — | — | Ya | — |
| Melihat jadwal sendiri dan daftar pasien pada jadwalnya | — | — | — | Ya |
| Mengubah data apa pun | — | Hanya reservasi sendiri (batal) | Ya | **Tidak** |

Aturan akses:
- Pasien hanya boleh melihat data reservasinya sendiri.
- Dokter hanya boleh melihat jadwal dan pasien yang terkait dengan dirinya sendiri.
- Akses dibatasi oleh middleware peran dan juga diperiksa di setiap pengambilan data.

---

## 4. Ruang lingkup

### Termasuk
Registrasi dan login; kelola data master (pasien, dokter + akun, layanan, jadwal + kuota); reservasi online dan pembatalan; pendaftaran walk-in; pengelolaan antrean; informasi untuk pasien, admin, dan dokter.

### Tidak termasuk
- Pembayaran online, tagihan, dan laporan keuangan.
- Rekam medis elektronik, diagnosis, dan riwayat pemeriksaan.
- Stok obat dan farmasi.
- Kepegawaian dan penggajian.
- **Notifikasi** (WhatsApp, email, SMS).
- **Layar antrean umum** di klinik.
- Integrasi BPJS (klinik melayani pasien umum).

---

## 5. Aturan bisnis baku

### Layanan dan jadwal
- **BR-01** Layanan: Umum, Spesialis Gigi, Spesialis Mata, Spesialis Kulit.
- **BR-02** Jadwal praktik tetap setiap minggu:

| Layanan | Hari | Jam (WITA) |
|---|---|---|
| Umum | Setiap hari | 07.00–10.00 dan 16.00–21.00 (dua sesi = dua baris jadwal) |
| Spesialis Mata | Senin–Jumat | 18.00–20.00 |
| Spesialis Gigi | Senin–Jumat | 18.00–20.00 |
| Spesialis Kulit | Senin, Rabu, Jumat | 18.00–20.00 |

- **BR-03** Setiap jadwal praktik memiliki **kuota reservasi online per slot jam** (`kuota_per_slot`) yang ditetapkan Admin.
- **BR-04** Kunjungan dipesan untuk **tanggal** tertentu yang harus jatuh pada hari praktik jadwal tersebut.

### Slot jam kunjungan
- **BR-28** Setiap jadwal praktik dibagi menjadi **slot jam** berdurasi **30 menit** (`durasi_slot_menit` di konfigurasi aplikasi, **[ASUMSI]** tetap untuk semua jadwal). Slot dihitung dari `jam_mulai` sampai `jam_selesai` dan tidak disimpan di basis data. Slot terakhir harus selesai paling lambat pada `jam_selesai`. Contoh: jadwal 07.00–10.00 menghasilkan slot 07.00, 07.30, 08.00, 08.30, 09.00, 09.30; jadwal 16.00–21.00 menghasilkan 10 slot (16.00 sampai 20.30); jadwal 18.00–20.00 menghasilkan 4 slot.
- **BR-29** Pasien yang reservasi online **memilih slot 30 menit** sehingga tahu jam datangnya. Awal slot disimpan pada `reservasi.jam_kunjungan`. Pasien hanya boleh memiliki satu reservasi pada satu jadwal dan tanggal (tidak boleh memilih dua slot sekaligus). Pendaftaran walk-in tidak memakai aturan slot online.
- **BR-30** Pendaftaran walk-in menyimpan waktu pendaftaran sebenarnya dalam timezone `Asia/Makassar` pada `jam_kunjungan` dengan format `HH:MM:SS`. Bila mendaftar sebelum `jam_mulai`, waktu yang disimpan adalah `jam_mulai`; bila waktu sekarang sama dengan atau sesudah `jam_selesai`, pendaftaran ditolak. Walk-in tidak menggunakan atau menghabiskan kuota slot.

### Kuota dan pendaftaran ganda
- **BR-05** Kuota hanya berlaku untuk **reservasi online**. Walk-in **tidak dibatasi kuota** dan tidak dihitung sebagai kuota terpakai.
- **BR-06** Kuota terpakai **per slot** = jumlah reservasi online pada jadwal, tanggal kunjungan, **dan jam kunjungan** yang sama dengan status **bukan dibatalkan**. Kuota tersedia = `kuota_per_slot` − kuota terpakai. Nilai ini dihitung, tidak disimpan.
- **BR-07** Reservasi online ditolak bila kuota tersedia pada slot yang dipilih = 0. Slot penuh tidak dapat dipilih.
- **BR-08** Pendaftaran ganda (online maupun walk-in) ditolak: pasien yang sama tidak boleh memiliki dua pendaftaran berstatus bukan dibatalkan pada jadwal dan tanggal kunjungan yang sama.

### Nomor antrean
- **BR-09** Antrean gabungan (online + walk-in) dikelola per **layanan + tanggal kunjungan**.
- **BR-10** Nomor antrean terbit otomatis saat pendaftaran berhasil, berurutan mulai dari 1 pada setiap layanan dan tanggal. Nomor **tidak dipisah per sesi**: sesi kedua Dokter Umum melanjutkan nomor sesi pertama.
- **BR-11** Nomor antrean yang sudah terbit **tidak berubah**.
- **BR-12** Reservasi online langsung aktif: status awal `menunggu` dan nomor antrean langsung terbit tanpa persetujuan Admin. Pendaftaran walk-in juga berstatus awal `menunggu`.

### Status pendaftaran
Satu atribut status dengan nilai: `menunggu`, `dilewati`, `sedang_dilayani`, `selesai`, `dibatalkan`.

| Dari | Ke | Pemicu | Pelaku |
|---|---|---|---|
| (baru) | menunggu | Pendaftaran berhasil | Sistem |
| menunggu | sedang_dilayani | Pasien hadir saat dipanggil | Admin |
| menunggu | dilewati | Pasien belum hadir saat dipanggil | Admin |
| dilewati | sedang_dilayani | Pasien hadir saat dipanggil ulang | Admin |
| dilewati | dilewati | Belum hadir lagi saat dipanggil ulang (penundaan berulang) | Admin |
| sedang_dilayani | selesai | Admin menekan "Panggil Berikutnya" atau "Selesai Dilayani" | Admin |
| menunggu | dibatalkan | Pasien membatalkan | Pasien |

Transisi lain tidak diizinkan.

### Pembatalan
- **BR-13** Pembatalan hanya oleh **Pasien**, hanya saat status `menunggu`, termasuk pada hari kunjungan. Admin tidak membatalkan.
- **BR-14** Pembatalan mengubah status menjadi `dibatalkan` dan otomatis mengembalikan kuota (karena kuota dihitung dari status, BR-06).

### Penundaan (pasien terlambat)
- **BR-15** Pasien yang tidak hadir saat dipanggil diberi status `dilewati`, `jumlah_dilewati` bertambah 1, dan giliran panggil ulang ditetapkan **setelah 2–3 antrean berikutnya**.
- **BR-16** Penundaan dapat **berulang** dengan cara yang sama bila pasien masih belum hadir. Tidak ada pembatalan otomatis.
- **BR-17** **[ASUMSI]** Penundaan bersifat otomatis dan tidak dipilih Admin: setiap penundaan menggeser giliran pasien sebanyak **satu slot** (`durasi_slot_menit`). Ini pendekatan dari ketentuan klinik "2–3 antrean berikutnya", karena satu slot kira-kira memuat 2–3 pasien.
- **BR-18** **[ASUMSI]** Urutan panggil mengikuti **jam kunjungan** dan dihitung, bukan disimpan (tidak ada kolom urutan panggil di ERD):
  `urutan_efektif = menit(jam_kunjungan) + jumlah_dilewati × durasi_slot_menit`; bila sama, didahulukan `jumlah_dilewati` yang lebih kecil, lalu `nomor_antrean` yang lebih kecil.
  Antrean aktif = status `menunggu` atau `dilewati` pada layanan dan tanggal yang sama (online dan walk-in), diurutkan menurut aturan itu. Waktu walk-in boleh bukan awal slot dan tetap dihitung memakai menit serta detik yang disimpan (detik tidak mengubah rumus berbasis menit). Contoh: pasien online pukul 11.30 berada sebelum walk-in pukul 11.40; pasien slot 07.00 yang dilewati sekali memiliki urutan efektif 07.30, sehingga dipanggil setelah semua pasien slot 07.30 yang belum pernah dilewati. Nomor antrean tetap dan tidak berubah (BR-11).

### Pelayanan
- **BR-19** **[ASUMSI]** Pada satu layanan dan tanggal, hanya satu pasien berstatus `sedang_dilayani` pada satu waktu.
- **BR-20** Pasien dianggap selesai dilayani saat meninggalkan ruang dokter. Admin menandainya dengan salah satu cara: menekan "Panggil Berikutnya" (pasien sebelumnya otomatis `selesai`), atau menekan "Selesai Dilayani" untuk pasien terakhir.

### Data pasien dan akun
- **BR-21** NIK pasien unik (16 digit angka).
- **BR-22** Pasien online memiliki akun. Pasien walk-in tidak memerlukan akun. Relasi pasien ke akun bersifat opsional.
- **BR-23** **[ASUMSI]** Jika pasien walk-in yang sudah tercatat (NIK sama) kemudian registrasi akun, sistem menautkan akun baru ke data pasien yang sudah ada, bukan membuat data pasien kedua.
- **BR-24** Admin membuat dan mengelola akun **Dokter** (bersama data dokter) dan akun **Admin** lain. Akun Admin pertama dibuat lewat seeder. Akun Dokter harus terhubung ke satu data dokter.

### Jendela pemesanan
- **BR-25** **[ASUMSI]** Pasien boleh memesan untuk tanggal hari ini sampai 14 hari ke depan, hanya pada hari praktik jadwal terkait. Untuk hari ini, hanya slot yang belum dimulai (jam mulai slot setelah waktu sekarang) yang dapat dipilih.
- **BR-26** **[ASUMSI]** Pendaftaran walk-in hanya untuk tanggal hari ini pada jadwal hari ini.

### Integritas data
- **BR-27** **[ASUMSI]** Data master (pasien, dokter, layanan, jadwal) yang sudah dipakai reservasi tidak boleh dihapus; penghapusan ditolak dengan pesan yang jelas.

---

## 6. Ringkasan model data (6 tabel)

Mengikuti ERD dan kamus data final (`docs/ERD.md`), yang merupakan sumber kebenaran untuk nama tabel, kolom, tipe, dan kunci. Ringkasan (32 kolom):

| DFD | Tabel | Kolom |
|---|---|---|
| D1 | `users` | id_user (PK), username (unik), password_hash, role (`pasien`/`admin`/`dokter`) |
| D2 | `pasien` | id_pasien (PK), id_user (FK, unik, boleh NULL), nama_lengkap, nik (CHAR 16, unik), no_whatsapp |
| D3 | `dokter` | id_dokter (PK), id_user (FK, unik, wajib), nama_dokter, spesialisasi (VARCHAR 50, wajib) |
| D4 | `layanan` | id_layanan (PK), nama_layanan (unik) |
| D5 | `jadwal_praktik` | id_jadwal (PK), id_dokter (FK), id_layanan (FK), hari_praktik (ENUM senin–minggu), jam_mulai, jam_selesai, kuota_per_slot |
| D6 | `reservasi` | id_reservasi (PK), id_pasien (FK), id_jadwal (FK), id_layanan (FK), tanggal_kunjungan, jam_kunjungan (TIME), nomor_antrean, sumber_pendaftaran (`online`/`walk_in`), status (default `menunggu`), jumlah_dilewati (default 0) |

Relasi:
- `users` 1—0..1 `pasien` (pasien walk-in tanpa akun).
- `users` 1—0..1 `dokter` (setiap dokter wajib punya akun).
- `dokter` 1—N `jadwal_praktik`; `layanan` 1—N `jadwal_praktik`.
- `pasien` 1—N `reservasi`; `jadwal_praktik` 1—N `reservasi`; `layanan` 1—N `reservasi`.

Catatan penerapan:
- `reservasi.id_layanan` harus selalu sama dengan `id_layanan` pada jadwal yang dipilih. Isi nilainya dari jadwal di server; jangan menerimanya dari masukan pengguna.
- Indeks unik `(id_layanan, tanggal_kunjungan, nomor_antrean)` untuk menjamin nomor antrean tidak ganda (BR-10).
- Indeks pencarian antrean: `(id_layanan, tanggal_kunjungan, status)` dan `(id_jadwal, tanggal_kunjungan)`.
- Pendaftaran ganda (BR-08) diperiksa di aplikasi (pasien + jadwal + tanggal, status bukan `dibatalkan`).
- `jam_kunjungan` untuk sumber `online` harus merupakan awal slot yang valid dari jadwal (BR-28); sumber `walk_in` menyimpan waktu pendaftaran sebenarnya dalam rentang jadwal (BR-30). Kuota hanya mencocokkan pendaftaran `online` per `(id_jadwal, tanggal_kunjungan, jam_kunjungan)`; walk-in tidak ikut dihitung.
- Durasi slot disimpan di `config/antrean.php` (`durasi_slot_menit` = 30), bukan di basis data.
- Kunci utama bertipe INT, jadi kunci asing memakai `unsignedInteger`, bukan `foreignId` (BIGINT).
- Tidak ada kolom `created_at`/`updated_at`: nonaktifkan `$timestamps` pada semua model agar sesuai kamus data.
- Admin tidak memiliki nama pada tabel; antarmuka menampilkan `username` untuk Admin, `nama_lengkap` untuk Pasien, `nama_dokter` untuk Dokter.

---

## 7. Kebutuhan fungsional

Format: **cerita pengguna**, lalu **kriteria penerimaan (KP)**.

### P1 — Autentikasi

**F-101 Registrasi akun pasien.**
Sebagai calon pasien, saya ingin membuat akun agar dapat melakukan reservasi online.
- KP: formulir berisi nama lengkap, NIK, nomor WhatsApp/telepon, username, kata sandi, konfirmasi kata sandi.
- KP: NIK 16 digit angka; username unik; kata sandi sesuai aturan Laravel.
- KP: data akun tersimpan di `users` (peran `pasien`) dan identitas di `pasien`, saling tertaut.
- KP: jika NIK sudah ada tanpa akun, data pasien yang ada ditautkan (BR-23); jika NIK sudah punya akun, registrasi ditolak dengan pesan jelas.
- KP: setelah berhasil, pasien diarahkan ke halaman pasien.

**F-102 Login semua peran.**
Sebagai Pasien/Admin/Dokter, saya ingin login agar mengakses fitur sesuai peran.
- KP: setelah login, Admin diarahkan ke Dashboard dan Dokter ke Jadwal Saya.
- KP: Pasien tidak memiliki dasbor. Antarmuka Pasien berupa situs publik dengan bilah menu di atas. Setelah login atau registrasi, Pasien dikembalikan ke halaman yang dituju sebelumnya (misalnya Buat Reservasi); bila tidak ada, ke Beranda.
- KP: kredensial salah menampilkan pesan error tanpa membocorkan apakah username terdaftar. Login memakai username dan kata sandi.
- KP: pengguna dapat logout.

### P2 — Kelola data master (Admin)

**F-201 Kelola data pasien.** Cari berdasarkan NIK, lihat, tambah, ubah.
- KP: pencarian NIK menampilkan data pasien atau pesan "tidak ditemukan".
- KP: tambah/ubah divalidasi (NIK 16 digit dan unik).

**F-202 Kelola data layanan.** Lihat, tambah, ubah, hapus.
- KP: layanan yang sudah dipakai jadwal tidak boleh dihapus (BR-27).

**F-203 Kelola jadwal praktik dan kuota.** Lihat, tambah, ubah, hapus jadwal dengan dokter, layanan, hari, jam mulai/selesai, dan kuota online.
- KP: jam selesai harus setelah jam mulai.
- KP: kuota per slot bilangan bulat ≥ 0.
- KP: jam mulai dan jam selesai harus membentuk slot utuh 30 menit (selisihnya kelipatan 30 menit).
- KP: formulir dan daftar menampilkan jumlah slot hasil perhitungan (misalnya 07.00–10.00 = 6 slot).
- KP: jadwal yang sudah dipakai reservasi tidak boleh dihapus (BR-27).
- KP: dua jadwal sama (dokter, hari, jam) tidak boleh duplikat.

**F-204 Kelola data dokter dan akunnya.** Lihat, tambah, ubah, hapus.
- KP: daftar dokter berkolom berurutan: Nama Dokter, Spesialisasi, Username Akun, Jadwal Praktik, Aksi.
- KP: Spesialisasi adalah kolom `spesialisasi` pada tabel `dokter` (wajib, maks 50 karakter), diisi saat menambah atau mengubah dokter. Formulir tambah/ubah memuat nama_dokter, spesialisasi, username, dan kata sandi.
- KP: kolom Jadwal Praktik menampilkan ringkasan yang mudah dibaca (bukan angka), dikelompokkan menurut jam yang sama dan hari berurutan diringkas, misalnya "Senin–Jumat: 18.00–20.00 WITA" atau "Setiap hari: 07.00–10.00 dan 16.00–21.00 WITA". Dokter tanpa jadwal menampilkan "Belum ada jadwal".
- KP: menambah dokter sekaligus membuat akun login (`users`, peran `dokter`).
- KP: dokter yang sudah punya jadwal tidak boleh dihapus (BR-27).

**F-205 Kelola akun Admin.** Admin dapat menambah akun Admin lain.
- KP: akun Admin tidak dapat menghapus dirinya sendiri.

### P3 — Reservasi online (Pasien)

**F-301 Melihat informasi layanan, dokter, dan jadwal.** Halaman publik "Jadwal & Dokter", dapat dibuka siapa saja tanpa login.
- KP: menampilkan layanan, nama dokter, hari, jam praktik, dan daftar slot jam (misalnya 07.00, 07.30, ...) beserta sisa kuota online tiap slot untuk tanggal yang dipilih. Slot penuh ditandai "Penuh".
- KP: setiap jadwal memiliki tombol "Reservasi". Bila belum login, tombol mengarahkan ke halaman login (dengan tautan ke registrasi), lalu setelah login kembali ke formulir reservasi.

**F-302 Reservasi online.**
Sebagai pasien, saya ingin memilih layanan, jadwal, dan tanggal untuk mendapat nomor antrean.
- KP: hanya pengguna yang sudah login sebagai Pasien yang dapat membuat reservasi; Tamu diarahkan ke login.
- KP: tanggal hanya yang jatuh pada hari praktik jadwal dan sesuai jendela pemesanan (BR-25).
- KP: Pasien memilih layanan, tanggal, jadwal, lalu **slot jam**; jam kunjungan yang dipilih harus slot valid dari jadwal itu (BR-28) dan, untuk hari ini, belum dimulai (BR-25).
- KP: ditolak bila kuota slot yang dipilih habis (BR-07) dengan pesan jelas.
- KP: hasil reservasi menampilkan nomor antrean dan jam kunjungan.
- KP: ditolak bila pendaftaran ganda (BR-08).
- KP: bila lolos, reservasi tersimpan berstatus `menunggu`, sumber `online`, nomor antrean terbit (BR-09 s.d. BR-12), dan ditampilkan ke pasien.
- KP: pemeriksaan dan penyimpanan berada dalam satu transaksi (Bagian 0 butir 5).

**F-303 Riwayat dan status.** Pasien yang sudah login melihat daftar reservasinya, status, dan nomor antrean melalui menu "Reservasi Saya" dan "Riwayat" di bilah menu atas.
- KP: hanya data milik pasien yang login.
- KP: menampilkan nomor yang sedang dilayani pada layanan dan tanggal yang sama serta jumlah antrean aktif di depan pasien.

**F-304 Pembatalan.**
- KP: tombol batal hanya muncul untuk status `menunggu` (BR-13).
- KP: setelah batal, status `dibatalkan` dan kuota tersedia kembali (BR-14).
- KP: pasien tidak dapat membatalkan reservasi orang lain.

### P4 — Pendaftaran walk-in (Admin)

**F-401 Cari atau buat data pasien.**
- KP: Admin mencari NIK; bila tidak ada, Admin mengisi identitas baru yang tersimpan ke `pasien` tanpa akun.

**F-402 Daftarkan walk-in.**
- KP: Admin memilih layanan dan jadwal hari ini (BR-26); `jam_kunjungan` ditentukan otomatis sesuai BR-30.
- KP: ditolak bila pendaftaran ganda (BR-08).
- KP: **tidak** ditolak karena kuota dan **tidak** dihitung sebagai kuota terpakai (BR-05).
- KP: tersimpan berstatus `menunggu`, sumber `walk_in`, nomor antrean berikutnya terbit pada antrean gabungan yang sama dengan online; nomor ditampilkan ke Admin.

### P5 — Kelola antrean (Admin)

**F-501 Daftar antrean.** Admin memilih layanan dan tanggal untuk melihat antrean gabungan (online + walk-in) berurut menurut urutan panggil, lengkap dengan nomor, nama pasien, sumber, status, dan jumlah dilewati.

**F-502 Panggil berikutnya.**
- KP: bila ada pasien `sedang_dilayani`, statusnya otomatis menjadi `selesai` (BR-20).
- KP: sistem menampilkan pasien berikutnya dari antrean aktif sebagai pasien yang dipanggil.

**F-503 Konfirmasi kehadiran.**
- KP: bila hadir, status menjadi `sedang_dilayani`.
- KP: bila belum hadir, lanjut ke F-504.

**F-504 Tunda dan jadwalkan ulang.**
- KP: status menjadi `dilewati`, `jumlah_dilewati` bertambah 1, giliran bergeser satu slot sesuai BR-17 dan BR-18.
- KP: dapat berulang tanpa pembatalan otomatis (BR-16).
- KP: nomor antrean tidak berubah (BR-11).

**F-505 Selesai dilayani.** Tombol untuk menandai pasien terakhir `selesai`.
- KP: hanya berlaku untuk pasien berstatus `sedang_dilayani`.

KP umum P5: semua perubahan status mengikuti tabel transisi pada Bagian 5; transisi tidak sah ditolak.

### P6 — Informasi

**F-601 Informasi reservasi (Admin).** Daftar dan detail reservasi dengan filter tanggal, layanan, status, dan sumber; menampilkan pemakaian kuota per jadwal dan tanggal.

**F-602 Jadwal dan daftar pasien (Dokter).**
- KP: Dokter melihat jadwal praktiknya sendiri.
- KP: Dokter memilih tanggal untuk melihat pasien pada jadwalnya, baik online maupun walk-in, beserta nomor antrean dan status.
- KP: seluruhnya hanya-baca; tidak ada tombol ubah.
- KP: Dokter tidak dapat melihat jadwal atau pasien dokter lain.

---

## 8. Kebutuhan non-fungsional

- **Antarmuka:** sederhana, konsisten, responsif di komputer dan ponsel.
- **Keamanan:** login untuk fitur terproteksi; kata sandi di-hash; perlindungan CSRF; validasi masukan di server; `.env` tidak diunggah ke Git.
- **Hak akses:** berbasis peran (Bagian 3); Dokter hanya hak baca.
- **Privasi:** NIK dan nomor telepon hanya diakses pihak berwenang; pasien tidak dapat melihat data pasien lain.
- **Konsistensi data:** pemeriksaan kuota dan penerbitan nomor antrean secara real-time dalam transaksi.
- **Kinerja:** halaman utama dan daftar antrean dimuat wajar pada penggunaan operasional satu klinik.
- **Platform:** berbasis web, diakses melalui browser.

---

## 9. Daftar halaman

| Area | Halaman |
|---|---|
| Publik (tanpa login) | Beranda, Jadwal & Dokter, registrasi, login |
| Pasien (perlu login, tampil di bilah menu atas situs publik, tanpa sidebar) | Buat Reservasi, Reservasi Saya (reservasi aktif, nomor antrean, status, tombol batal), Riwayat Reservasi |
| Admin | Dashboard (halaman utama); data pasien; data dokter dan akun; data layanan; jadwal dan kuota; akun admin; pendaftaran walk-in; informasi reservasi (daftar, detail, filter, pantau kuota); kelola antrean |
| Dokter | Jadwal Saya (halaman utama setelah login), daftar pasien per tanggal |

---

## 10. Urutan pengerjaan (satu tahap per permintaan)

| Tahap | Isi | Selesai bila |
|---|---|---|
| 1 | Migration, model, relasi, seeder (layanan, jadwal sesuai BR-02, akun admin pertama) | `php artisan migrate:fresh --seed` berhasil, data terisi |
| 2 | Autentikasi 3 peran + middleware + registrasi pasien (F-101, F-102) | Tiga peran dapat login dan dibatasi sesuai perannya |
| 2B | Antarmuka Pasien sebagai situs publik: bilah menu atas, Beranda, Jadwal & Dokter (F-301, hanya-baca), login mengembalikan Pasien ke halaman tujuan | Pasien tidak lagi melihat sidebar; Tamu dapat membuka Beranda dan Jadwal & Dokter tanpa login |
| 3 | P2 kelola data master (F-201 s.d. F-205) | CRUD berjalan dengan validasi dan penolakan hapus (BR-27) |
| 4 | P3 reservasi + riwayat + batal (F-302 s.d. F-304; F-301 sudah dikerjakan di Tahap 2B) | Kuota dan pendaftaran ganda berfungsi benar |
| 5 | P4 walk-in (F-401, F-402) | Nomor antrean gabungan terbit tanpa batas kuota |
| 6 | P5 kelola antrean (F-501 s.d. F-505) | Semua transisi status sesuai tabel |
| 7 | P6 informasi admin dan dokter (F-601, F-602) | Dokter hanya melihat miliknya, hanya-baca |
| 8 | Penyempurnaan tampilan, pengujian menyeluruh, perbaikan | Semua KP lolos |

---

## 11. Skenario uji penting

1. Kuota per slot 2: dua reservasi online pada slot 07.00 berhasil, ketiga pada slot yang sama ditolak, tetapi pada slot 07.30 berhasil. Satu dibatalkan, reservasi baru pada slot 07.00 berhasil.
2. Pasien yang sama memesan jadwal dan tanggal yang sama dua kali: kedua ditolak.
3. Kuota penuh, lalu Admin mendaftarkan walk-in: tetap berhasil, menyimpan waktu pendaftaran tepat (atau `jam_mulai` bila datang lebih awal), tidak mengubah kuota online, dan nomor antrean berlanjut.
4. Online pukul 11.30 mendahului walk-in pukul 11.40 pada antrean gabungan; urutan memakai menit `jam_kunjungan` dan rumus BR-18.
5. Nomor antrean Dokter Umum sesi 16.00 melanjutkan sesi 07.00 pada tanggal yang sama.
6. Pasien dipanggil tidak hadir dua kali berturut-turut: status tetap `dilewati`, `jumlah_dilewati` = 2, tidak batal otomatis, nomor antrean tidak berubah.
7. "Panggil Berikutnya" menandai pasien sebelumnya `selesai`.
8. Pasien mencoba membatalkan reservasi berstatus `sedang_dilayani` atau milik orang lain: ditolak.
9. Dokter mencoba membuka data dokter lain atau mengubah data: ditolak.
10. Dua permintaan reservasi serentak pada kuota terakhir: hanya satu berhasil.

---

## 12. Asumsi dan keputusan terbuka

| Kode | Asumsi | Dampak bila berubah |
|---|---|---|
| BR-17 | Satu penundaan menggeser giliran satu slot (pendekatan dari "2–3 antrean") | Ubah rumus urutan |
| BR-18 | Urutan panggil mengikuti jam kunjungan, dihitung dari `menit(jam_kunjungan) + jumlah_dilewati × durasi_slot`, tanpa kolom `urutan_panggil` | Bila ingin urutan yang tepat "2–3 antrean", tambahkan kolom `urutan_panggil` di ERD dan kamus data |
| BR-28 | Durasi slot tetap 30 menit untuk semua jadwal (konfigurasi aplikasi) | Bila Admin ingin mengatur per jadwal, tambahkan kolom `durasi_slot_menit` di `jadwal_praktik` |
| BR-19 | Satu pasien `sedang_dilayani` per layanan dan tanggal | Ubah logika panggil |
| BR-23 | Akun baru ditautkan ke pasien walk-in dengan NIK sama | Ubah alur registrasi |
| BR-25 | Reservasi hari ini sampai 14 hari ke depan | Ubah validasi tanggal |
| BR-26 | Walk-in hanya untuk hari ini | Ubah validasi tanggal |
| BR-27 | Data master yang dipakai tidak boleh dihapus | Ubah aturan hapus |
| Login | Pasien, Admin, dan Dokter login dengan username dan kata sandi (sesuai kamus data) | Ubah kolom `users` |
| Antarmuka Pasien | Situs publik dengan bilah menu atas; login hanya diwajibkan saat reservasi dan melihat reservasi sendiri | Ubah tata letak dan rute Pasien |

Referensi: Laporan Proyek, DFD (konteks, level 0, level 1), ERD dan kamus data (setelah final).
