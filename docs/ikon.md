# Panduan Ikon Sidebar — Klinik Dr. Wayan Budiana

Dokumen ini menjadi acuan untuk merevisi ikon pada sidebar dashboard (Admin dan Dokter). Tujuannya: mengganti lingkaran kecil di sebelah kiri nama menu dengan ikon yang sesuai fungsi setiap menu.

Konteks proyek: Laravel (Blade), Tailwind via Vite, MariaDB. Sidebar dipakai oleh Admin dan Dokter melalui kerangka dashboard (lihat `docs/DESIGN.md` Bagian 4.1 dan Bagian 5). Situs publik (Tamu dan Pasien) memakai bilah menu atas dan **tidak** termasuk dalam revisi ini.

---

## 1. Library dan gaya ikon

| Aspek | Ketentuan |
|---|---|
| Library | Lucide Icons |
| Gaya | Outline (garis), bukan ikon solid atau ilustrasi |
| Ukuran | 20 px untuk seluruh ikon sidebar |
| Tebal garis | 2 px (`stroke-width="2"`), `fill="none"`, ujung dan sambungan membulat |
| Warna | Mengikuti warna teks menu (`stroke="currentColor"`); pada sidebar saat ini berwarna putih |
| Posisi | Di sebelah kiri teks menu |
| Jarak ikon dan teks | 12 px |
| Perataan | Ikon dan teks sejajar tengah secara vertikal |
| Aksesibilitas | Ikon bersifat dekoratif: `aria-hidden="true"`. Teks menu tetap menjadi label |

Gunakan nama ikon Lucide yang tercantum pada tabel di bawah. Jangan mengganti ikon dengan lingkaran, karakter teks, emoji, atau simbol buatan sendiri. Gunakan ukuran, warna, dan tebal garis yang sama pada seluruh menu.

## 2. Pemetaan ikon menu Admin

| No | Nama menu | Ikon Lucide | Kegunaan ikon |
|---|---|---|---|
| 1 | Dashboard | `layout-dashboard` | Halaman ringkasan utama. |
| 2 | Kelola Antrean | `list-ordered` | Daftar antrean yang tersusun menurut urutan. |
| 3 | Pendaftaran Walk-in | `user-plus` | Penambahan pasien yang mendaftar langsung di klinik. |
| 4 | Informasi Reservasi | `calendar-check` | Informasi reservasi atau pendaftaran menurut tanggal. |
| 5 | Data Pasien | `users` | Kumpulan data pasien. |
| 6 | Data Dokter | `stethoscope` | Dokter dan layanan kesehatan. |
| 7 | Data Layanan | `heart-pulse` | Layanan kesehatan klinik. |
| 8 | Jadwal & Kuota | `calendar-clock` | Jadwal praktik dan batas kuota. |
| 9 | Akun Admin | `user-round` | Akun atau profil admin. |
| 10 | Keluar | `log-out` | Tindakan keluar dari akun. |

## 3. Pemetaan ikon menu Dokter

| No | Nama menu | Ikon Lucide | Kegunaan ikon |
|---|---|---|---|
| 1 | Jadwal Saya | `calendar-days` | Jadwal praktik dokter. |
| 2 | Daftar Pasien | `users` | Daftar pasien yang perlu dilayani. |
| 3 | Keluar | `log-out` | Tindakan keluar dari akun. |

## 4. Aturan tampilan sidebar

1. Pertahankan warna utama sidebar seperti desain website saat ini.
2. Pertahankan lebar sidebar, tinggi item menu, jarak antar-menu, posisi teks, dan susunan menu yang sudah ada.
3. Ganti **hanya** lingkaran kecil di sebelah kiri teks dengan ikon Lucide sesuai tabel pemetaan.
4. Ikon menu aktif tetap mengikuti tampilan aktif saat ini (di atas latar biru yang lebih terang).
5. Ikon menu tidak aktif mengikuti latar dan warna teks menu saat ini.
6. Ikon Keluar memakai gaya outline dan ukuran yang sama dengan ikon lainnya.
7. Pada layar kecil (sidebar berupa laci), ikon tetap sejajar dengan teks, tidak mengecil, dan tidak membuat teks menu bertumpuk atau terpotong.
8. Jangan menambahkan ikon dekoratif yang tidak tercantum dalam pemetaan.

## 5. Aturan implementasi

- Ikuti teknologi, struktur komponen, dan pola kode yang sudah ada di proyek (Blade, Tailwind, Vite). Jangan membangun ulang sidebar dari awal.
- **Hanya boleh memakai paket npm. Jangan menjalankan `composer require`.** Jangan mengubah `.env`.
- Periksa dahulu apakah Lucide sudah terpasang. Jika belum, gunakan paket npm Lucide. Pendekatan yang disarankan: buat satu komponen Blade `<x-icon name="...">` yang merender SVG inline sesuai nama ikon, dengan data SVG diambil dari paket Lucide resmi. Hanya muat ikon yang dipakai (jangan membundel seluruh ikon).
- Pastikan setiap nama ikon valid dan berhasil dirender.
- Jika sidebar Admin dan Dokter memakai komponen berbeda, terapkan pemetaan pada masing-masing. Jika satu komponen dipakai bersama, ikon mengikuti menu dan peran pengguna yang sedang masuk.
- Tombol **Keluar** adalah form POST dengan CSRF. Letakkan ikon di dalam tombol atau form yang sudah ada tanpa mengubah cara kerjanya.
- Jangan mengubah fungsi tautan, rute, hak akses, label menu, proses login, atau proses keluar.
- Jangan mengubah halaman Dashboard, tabel, kartu ringkasan, data, maupun fitur lain di luar kebutuhan ikon sidebar.
- Pastikan tidak ada lagi lingkaran kecil bawaan yang tampil sebagai pengganti ikon pada item menu.

## 6. Pemeriksaan setelah revisi

- [ ] Semua menu Admin menampilkan ikon sesuai tabel pemetaan.
- [ ] Semua menu Dokter menampilkan ikon sesuai tabel pemetaan.
- [ ] Ikon Keluar tersedia pada kedua sidebar dan tombol Keluar tetap berfungsi.
- [ ] Tidak ada ikon yang gagal dimuat atau berubah menjadi lingkaran kecil.
- [ ] Ukuran, warna, tebal garis, dan jarak ikon konsisten.
- [ ] Ikon dan teks sejajar secara vertikal.
- [ ] Tampilan menu aktif dan tidak aktif tetap sesuai desain awal.
- [ ] Pada lebar 360 px, sidebar laci tetap rapi, tanpa teks terpotong.
- [ ] Semua menu tetap dapat diklik dan mengarah ke halaman yang benar.
- [ ] Tidak ada perubahan yang tidak diminta pada layout atau fitur website.
- [ ] `php artisan test`, `npm run build`, dan `./vendor/bin/pint` lulus.

## 7. Instruksi untuk Vibe Coding

Lakukan revisi ikon sidebar pada website Klinik Dr. Wayan Budiana dengan mengikuti seluruh ketentuan dalam `docs/ikon.md` ini.

Fokus revisi hanya pada penggantian lingkaran kecil di sebelah kiri nama menu menjadi ikon Lucide yang sudah ditentukan untuk sidebar Admin dan Dokter. Pertahankan desain, warna, ukuran, susunan, responsivitas, navigasi, dan seluruh fungsi yang sudah berjalan. Jangan melakukan redesign atau perubahan fitur lain. Setelah selesai, periksa kedua sidebar untuk memastikan seluruh ikon muncul dengan benar dan konsisten, lalu laporkan hasil pemeriksaan pada Bagian 6 satu per satu.
