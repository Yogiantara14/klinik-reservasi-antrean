# DESIGN BRIEF — Sistem Reservasi dan Antrean Klinik Dr. Wayan Budiana, M.Kes

Versi 1.0 — acuan tampilan untuk AI dan pengembang. Dibaca bersama `docs/PRD.md` (fitur dan aturan bisnis).

---

## 0. Cara memakai dokumen ini

1. Semua halaman memakai **satu kerangka dan satu set komponen** di bawah. Jangan membuat gaya baru per halaman.
2. Warna, huruf, dan ukuran **hanya** boleh memakai token di Bagian 2 dan 3. Jangan menulis kode warna langsung di Blade.
3. Buat komponen Blade yang bisa dipakai ulang (Bagian 6) sebelum membuat halaman.
4. Tampilan bergaya **sederhana dan bersih**. Admin dan Dokter memakai kerangka dasbor (sidebar kiri, kartu putih, tabel rapi). **Pasien memakai situs publik dengan bilah menu di atas, tanpa sidebar.** Jangan menambah foto, ilustrasi besar, animasi berlebihan, atau efek dekoratif.
5. Bagian bertanda **[ASUMSI]** adalah perkiraan karena tidak terlihat jelas pada gambar acuan. Boleh diubah pengembang.
6. Bahasa antarmuka: Indonesia baku.

## 1. Arah desain

- **Suasana:** bersih, tenang, tepercaya, khas layanan kesehatan.
- **Sumber warna:** palet biru-indigo dari acuan situs rumah sakit (biru royal untuk aksi utama, biru sangat tua untuk bagian gelap, latar putih kebiruan).
- **Sumber tata letak:** gaya dasbor sederhana: sidebar kiri berwarna, area konten abu-kebiruan muda, kartu putih, tabel polos, halaman login terbagi dua.
- **Prinsip:** satu aksi utama per layar, informasi penting (nomor antrean, status, sisa kuota) tampil paling menonjol, banyak ruang kosong.
- Jangan menyalin merek atau logo dari gambar acuan. Logo sistem: teks **"Klinik Dr. Wayan Budiana"** dengan ikon salib sederhana.

---

## 2. Warna (design token)

### Palet inti

| Token | Hex | Pemakaian |
|---|---|---|
| `primary-600` | `#1429D6` | Tombol utama, tautan, sidebar, ikon aktif |
| `primary-700` | `#0F1FB0` | Hover tombol utama |
| `primary-800` | `#0A1F93` | Bagian gelap, banner, panel kiri halaman login |
| `primary-500` | `#4F5FE1` | Aksen sekunder, grafik, fokus |
| `primary-100` | `#E8ECFD` | Latar ikon bulat, baris aktif, label ringan |
| `primary-50` | `#F2F5FE` | **Latar halaman** |
| `navy-900` | `#131937` | Judul dan teks utama, panel paling gelap |
| `slate-600` | `#5B627A` | Teks sekunder |
| `slate-400` | `#9AA1B8` | Teks bantu, placeholder |
| `border` | `#DDE3F8` | Garis tepi kartu, tabel, input |
| `surface` | `#FFFFFF` | Kartu, tabel, formulir |

### Warna status (sistem)

| Makna | Latar | Teks |
|---|---|---|
| Berhasil | `#DCFCE7` | `#15803D` |
| Peringatan | `#FEF3C7` | `#B45309` |
| Bahaya/Error | `#FEE2E2` | `#B91C1C` |
| Informasi | `#E8ECFD` | `#1429D6` |

### Warna status pendaftaran **[ASUMSI]**

| Status | Latar | Teks | Label |
|---|---|---|---|
| `menunggu` | `#FEF3C7` | `#B45309` | Menunggu |
| `dilewati` | `#FFEDD5` | `#C2410C` | Dilewati |
| `sedang_dilayani` | `#E8ECFD` | `#1429D6` | Sedang Dilayani |
| `selesai` | `#DCFCE7` | `#15803D` | Selesai |
| `dibatalkan` | `#F1F2F6` | `#5B627A` | Dibatalkan |

Sumber pendaftaran: `online` = latar `#E8ECFD` teks `#1429D6`; `walk_in` = latar `#F1F2F6` teks `#5B627A`.

### Pemasangan di Tailwind (Tailwind v4, `resources/css/app.css`)

```css
@theme {
  --color-primary-50:  #F2F5FE;
  --color-primary-100: #E8ECFD;
  --color-primary-500: #4F5FE1;
  --color-primary-600: #1429D6;
  --color-primary-700: #0F1FB0;
  --color-primary-800: #0A1F93;
  --color-navy-900:    #131937;
  --color-slate-600:   #5B627A;
  --color-slate-400:   #9AA1B8;
  --color-line:        #DDE3F8;
  --font-sans: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif;
}
```
Jika proyek memakai Tailwind v3, letakkan nilai yang sama di `tailwind.config.js` bagian `theme.extend.colors`.

---

## 3. Tipografi dan ukuran

- **Huruf:** Plus Jakarta Sans **[ASUMSI]** (alternatif: Inter). Muat dari Google Fonts atau paket npm `@fontsource`.
- Skala:

| Peran | Ukuran | Berat | Warna |
|---|---|---|---|
| Judul halaman | 24 px | 700 | `navy-900` |
| Judul kartu | 18 px | 600 | `navy-900` |
| Teks isi | 14–16 px | 400 | `navy-900` |
| Teks sekunder | 13–14 px | 400 | `slate-600` |
| Label kolom/tabel | 12–13 px | 600 | `slate-600` |
| Angka besar (nomor antrean) | 40–56 px | 800 | `primary-600` |

- Jarak: kelipatan 4 px (utama 8, 16, 24, 32).
- Sudut: kartu `16px`, tombol dan input `10px`, label status `999px`.
- Bayangan kartu: sangat tipis, `0 1px 3px rgba(20,41,214,0.06)`; tidak ada bayangan tebal.
- Ikon: Heroicons atau Lucide, garis (outline), ukuran 20 px.

---

## 4. Kerangka halaman

### 4.1 Kerangka dasbor (Admin dan Dokter saja)

```
┌──────────┬───────────────────────────────────────────┐
│ SIDEBAR  │ Judul halaman                 [Nama ▾]    │  ← bilah atas
│ (biru)   ├───────────────────────────────────────────┤
│ logo     │                                           │
│ menu     │   area konten (latar primary-50)          │
│ menu     │   kartu putih                             │
│          │                                           │
│ Keluar   │                                           │
└──────────┴───────────────────────────────────────────┘
```

- **Sidebar:** lebar 240 px, latar `primary-600`, teks putih. Atas: nama klinik. Menu berikon. Item aktif: latar putih transparan 15% dan teks putih tebal. Item "Keluar" di bagian bawah.
- **Bilah atas:** judul halaman di kiri, menu pengguna (nama dan peran, keluar) di kanan.
- **Konten:** lebar penuh dengan padding 24 px, maksimum 1200 px.
- **Ponsel (lebar < 1024 px):** sidebar menjadi laci yang dibuka dengan tombol menu di bilah atas. Tabel dapat digulir horizontal.

### 4.2 Kerangka halaman autentikasi (login dan registrasi)

Terbagi dua, tanpa sidebar:
- **Kiri (50%):** latar `primary-800` (atau `primary-600`), nama klinik besar berwarna putih, satu kalimat sambutan. Di ponsel panel ini disembunyikan.
- **Kanan (50%):** latar `primary-50`, kartu putih berisi formulir di tengah, lebar maksimum 420 px.

### 4.3 Kerangka situs publik (Tamu dan Pasien)

Dipakai untuk Beranda, Jadwal & Dokter, dan semua halaman Pasien. Tanpa sidebar.

- **Bilah atas:** latar putih dengan garis bawah tipis, nama klinik di kiri (ikon salib sederhana), tinggi 64 px, menempel di atas saat digulir.
  - Tamu: tautan Beranda, Jadwal & Dokter, lalu **Masuk** (tombol sekunder) dan **Daftar** (tombol utama) di kanan.
  - Pasien yang sudah login: tautan Beranda, Jadwal & Dokter, Reservasi Saya, Riwayat; tombol utama **Buat Reservasi**; di kanan menu nama pasien dengan pilihan Keluar.
- **Konten:** terpusat, lebar maksimum 1100 px, latar `primary-50`, kartu putih. Tanpa foto latar besar.
- **Kaki halaman:** satu baris sederhana berisi nama klinik, alamat, dan jam praktik umum.
- **Ponsel (lebar < 768 px):** tautan menu menjadi menu tombol (hamburger) yang membuka daftar menu ke bawah.
- Halaman login dan registrasi tetap memakai kerangka 4.2.

---

## 5. Menu per peran

**Sidebar (hanya Admin dan Dokter):**

| Peran | Menu |
|---|---|
| Admin | Dashboard, Kelola Antrean, Pendaftaran Walk-in, Informasi Reservasi, Data Pasien, Data Dokter, Data Layanan, Jadwal & Kuota, Akun Admin |
| Dokter | Jadwal Saya, Daftar Pasien |

**Bilah menu atas (Tamu dan Pasien, Bagian 4.3):**

| Pengguna | Menu |
|---|---|
| Tamu | Beranda, Jadwal & Dokter, Masuk, Daftar |
| Pasien | Beranda, Jadwal & Dokter, Reservasi Saya, Riwayat, Buat Reservasi |

Pasien tidak memiliki dasbor. Setelah login, Pasien kembali ke halaman yang dituju sebelumnya (misalnya Buat Reservasi), atau ke Beranda. Halaman pertama Admin adalah Dashboard dan Dokter adalah Jadwal Saya.

---

## 6. Komponen

Buat sebagai komponen Blade (`resources/views/components/`).

| Komponen | Spesifikasi |
|---|---|
| **Tombol utama** | Latar `primary-600`, teks putih, tinggi 40 px, sudut 10 px, hover `primary-700`. Hindari memakai lebih dari satu tombol utama per area. |
| **Tombol sekunder** | Latar putih, garis `primary-600`, teks `primary-600`. |
| **Tombol bahaya** | Latar `#DC2626`, teks putih. Dipakai untuk Batal, Hapus. |
| **Kolom isian** | Latar putih, garis `line`, sudut 10 px, tinggi 40 px. Fokus: garis dan cincin `primary-500`. Label di atas isian (13 px, 600). Pesan error di bawah, merah. |
| **Kartu** | Latar putih, garis `line`, sudut 16 px, padding 20–24 px. |
| **Kartu statistik** | Kartu dengan ikon bulat (`primary-100`), angka besar, dan label kecil. Dipakai di dashboard. |
| **Tabel** | Dalam kartu putih. Baris judul berlatar `primary-100` dengan teks `slate-600` 12–13 px tebal. Baris dipisah garis tipis, hover `primary-50`. Paginasi di bawah rata kanan. Kolom aksi di paling kanan. |
| **Bilah filter** | Di atas tabel: pencarian, pilihan tanggal, pilihan layanan, pilihan status, tombol Terapkan. |
| **Label status** | Berbentuk pil, 12 px, 600, warna sesuai tabel Bagian 2. |
| **Bilah kuota** | Bilah progres tipis: terisi `primary-600` di atas `primary-100`; teks "8 / 10 terpakai". Jika penuh, ganti menjadi merah dan label "Penuh". |
| **Pilihan slot jam** | Kumpulan tombol kecil (chip) berisi jam, misalnya `07.00`, `07.30`, ..., tersusun rapat dan membungkus ke baris berikutnya. Tiap chip: tinggi 40 px, sudut 10 px, garis `line`, teks jam; di bawah/di sampingnya teks kecil "sisa 2". Terpilih: latar `primary-600`, teks putih. Penuh atau sudah lewat: abu-abu, tidak dapat diklik, teks "Penuh" atau "Lewat". Hanya satu slot dapat dipilih. |
| **Kartu nomor antrean** | Kartu dengan angka besar (40–56 px, `primary-600`), nama layanan, tanggal, **jam / slot kunjungan** sesuai sumber pendaftaran, dan label status. |
| **Notifikasi singkat (toast)** | Pojok kanan atas, warna status, hilang sendiri 4 detik. Untuk hasil aksi (berhasil, gagal). |
| **Dialog konfirmasi** | Modal tengah untuk aksi yang tidak dapat dibatalkan (Batalkan reservasi, Tunda, Hapus). Berisi judul, penjelasan singkat, tombol Batal dan Konfirmasi. |
| **Keadaan kosong** | Ikon kecil, kalimat singkat ("Belum ada reservasi"), dan tombol aksi bila relevan. |
| **Keadaan memuat/gagal** | Teks sederhana atau indikator putar kecil; pesan error ramah di dalam kartu. |

---

## 7. Rancangan halaman

### Publik
- **Beranda:** judul + kalimat singkat + tombol "Reservasi Sekarang" dan "Lihat Jadwal"; di bawahnya kartu layanan (4 kartu) dan ringkasan jadwal praktik.
- **Jadwal & Dokter:** pilihan tanggal; daftar kartu per layanan berisi nama dokter, jam praktik, dan deretan slot jam (komponen Pilihan slot jam, hanya tampilan) dengan sisa kuota tiap slot untuk tanggal itu. Setiap jadwal memiliki tombol "Reservasi"; bila belum login, tombol mengarah ke login lalu kembali ke formulir reservasi.
- **Login / Registrasi:** kerangka 4.2. Login: username dan kata sandi. Registrasi: nama lengkap, NIK, nomor WhatsApp/telepon, username, kata sandi, konfirmasi kata sandi.

### Pasien
Semua halaman Pasien memakai kerangka situs publik (Bagian 4.3), bukan dasbor.
- **Reservasi Saya:** di atas, kartu nomor antrean untuk reservasi aktif (nomor, layanan, dokter, tanggal dan jam, status, "Sedang dilayani: nomor X", "Di depan Anda: N antrean") dengan tombol Batalkan bila status `menunggu`. Di bawahnya, tombol "Buat Reservasi" dan daftar singkat reservasi terbaru.
- **Buat Reservasi:** satu kartu formulir: pilih layanan, pilih tanggal, pilih jadwal (menampilkan jam praktik), lalu **pilih slot jam** (komponen Pilihan slot jam dengan sisa kuota per slot), tombol "Reservasi". Hasil: kartu nomor antrean beserta jam kunjungan.
- **Riwayat Reservasi:** tabel dengan tanggal, layanan, dokter, nomor antrean, status, dan aksi Batalkan bila memungkinkan.

### Admin
- **Dashboard:** baris 4 kartu statistik hari ini (total pendaftaran, menunggu, sedang dilayani, selesai); di bawahnya tabel ringkas antrean hari ini dan kartu pemakaian kuota per jadwal.
- **Kelola Antrean (halaman paling penting):** pilih layanan dan tanggal. Bagian atas: kartu besar "Sedang Dipanggil" (nomor, nama pasien) dengan tombol **Panggil Berikutnya**, **Hadir**, **Tunda**, **Selesai Dilayani**. Di bawahnya tabel antrean gabungan berurut menurut urutan panggil dengan kolom **Jam / Slot kunjungan**, nomor, nama, sumber, status, jumlah dilewati.
- **Pendaftaran Walk-in:** langkah 1 cari NIK (jika tidak ada, tampilkan formulir identitas baru); langkah 2 pilih layanan dan jadwal hari ini; hasil menampilkan kartu nomor antrean dengan waktu pendaftaran sebenarnya.
- **Informasi Reservasi:** bilah filter + tabel + halaman detail; kartu pemantauan kuota per jadwal dan tanggal.
- **Data Pasien / Dokter / Layanan / Jadwal & Kuota / Akun Admin:** pola yang sama: tabel dengan pencarian, tombol "Tambah" di kanan atas, aksi Ubah dan Hapus per baris, formulir di halaman atau dialog terpisah.

### Dokter
- **Jadwal Saya:** tabel hari, jam, layanan, kuota per slot. Hanya-baca.
- **Daftar Pasien:** pilih tanggal dan jadwal; tabel **Jam / Slot kunjungan**, nomor antrean, nama, sumber, status. Hanya-baca, tanpa tombol aksi.

---

## 8. Format tampilan data

- Tanggal: `20 Nov 2026` atau `Kamis, 20 Nov 2026`.
- Jam: `18.00 WITA`; rentang `18.00–20.00 WITA`.
- Jam / slot kunjungan (gunakan satu helper format di semua halaman): sumber online menampilkan rentang slot 30 menit, misalnya `11.30–12.00 WITA`; sumber walk-in menampilkan waktu pendaftaran persis hingga menit, misalnya `11.40 WITA`. Nilai walk-in tetap disimpan dengan detik (`HH:MM:SS`).
- Label kolom waktu kunjungan: `Jam / Slot kunjungan`.
- Nomor antrean: ditulis polos (misalnya `12`); boleh diberi awalan layanan **[ASUMSI]** bila diperlukan, tetapi nilai di basis data tetap angka.
- Teks tombol berupa kata kerja: "Reservasi", "Batalkan", "Simpan", "Panggil Berikutnya".
- Pesan error dan sukses kalimat lengkap dan sopan.

## 9. Aksesibilitas dan kegunaan

- Kontras teks terhadap latar minimal 4,5:1 (jangan memakai `slate-400` untuk teks isi).
- Semua kolom isian memiliki label; fokus keyboard terlihat jelas.
- Area sentuh minimal 40 px.
- Status tidak boleh dibedakan hanya dengan warna: selalu sertakan teks label.
- Aksi yang merusak data (hapus, batal, tunda) selalu memakai dialog konfirmasi.

## 10. Hal yang tidak boleh dilakukan

- Tidak memakai foto, ilustrasi, atau gambar stok.
- Tidak menambah warna di luar token.
- Tidak membuat tata letak berbeda untuk halaman sejenis.
- Tidak menampilkan tombol aksi pada halaman Dokter.
- Tidak menyalin nama atau logo dari gambar acuan.

## 11. Asumsi

| Hal | Asumsi |
|---|---|
| Huruf | Plus Jakarta Sans |
| Warna status pendaftaran | Sesuai tabel Bagian 2 |
| Tampilan ponsel | Sidebar menjadi laci; tabel dapat digulir |
| Bentuk kartu nomor antrean | Angka besar di dalam kartu |
| Dasbor Pasien | Tidak ada. Pasien memakai situs publik dengan bilah menu atas (Bagian 4.3) |
| Slot jam | Durasi 30 menit; ditampilkan sebagai chip jam (Bagian 6) |
| Dasbor Dokter | Tidak ada. Dokter memakai kerangka sidebar dan halaman pertamanya Jadwal Saya |

Referensi visual: situs rumah sakit biru (palet warna) dan kerangka dasbor sederhana (tata letak).
