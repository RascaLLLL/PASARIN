# PASARIN

PASARIN memakai Laravel 12 dengan PHP 8.2 dan MySQL. Tampilan memakai aset HTML, CSS, JavaScript, dan Bootstrap lokal yang juga tersedia dalam mode demo frontend.

## Menjalankan Laravel

Untuk workspace Windows lokal yang sudah disiapkan, jalankan dari folder PASARIN:

```powershell
.\tools\start-laravel.ps1
```

Buka **http://127.0.0.1:8000/**. Skrip menyalakan MySQL lokal PASARIN pada port 3307 bila konfigurasi `.pasarin-runtime/mysql.ini` tersedia. Aplikasi memakai `backend/.env` untuk koneksi database. Skrip juga menautkan folder aset publik agar CSS, JavaScript, dan media statis dapat dilayani langsung.

Untuk checkout baru, sediakan database kosong dan akun MySQL yang punya akses ke database tersebut. Dari folder `backend`, jalankan `composer install`, siapkan `.env` dari `.env.example`, isi koneksi database, lalu jalankan `php artisan key:generate` dan `php artisan migrate`. Jalankan `php artisan serve` untuk pengembangan. Untuk web server, arahkan document root ke `backend/public`.

Seeder demo dapat dijalankan dengan `php artisan db:seed` saat `APP_ENV=local` dan `PASARIN_DEMO_ACCOUNTS=true`. Untuk membuat admin dengan kata sandi sendiri, gunakan `php artisan pasarin:admin alamat-email`. Pengiriman tautan pemulihan memakai konfigurasi mail Laravel. `MAIL_MAILER=log` menulis email pengembangan ke log lokal. Login melalui Google/Facebook memerlukan konfigurasi provider tersendiri.

`backend/database/migrations` mendefinisikan relasi akun ke banyak toko, gambar produk terurut, verifikasi pemilik, ulasan produk/toko, laporan, dan audit. `backend/app/Http/Controllers` menangani sesi dan perubahan data. `backend/resources/views/pasarin.blade.php` memuat UI yang sudah ada melalui `assets/js/data/client.js`. Dokumen verifikasi ditayangkan lewat route yang memeriksa hak akses pemilik atau admin.

Jalankan `php vendor/phpunit/phpunit/phpunit` dari `backend` untuk audit backend. Suite memakai SQLite dalam memori secara default dan mendukung kredensial MySQL pengujian melalui variabel environment. Pakai database pengujian khusus untuk suite tersebut.

## Menjalankan demo frontend statis

Dari folder proyek:

```sh
npm start
```

Buka **http://127.0.0.1:4173/**. Tidak perlu `npm install` untuk menjalankan aplikasi. Alternatifnya, gunakan Live Server atau server statis lain dari folder ini. Jalankan melalui server statis agar semua halaman memakai penyimpanan browser yang sama.

Bootstrap, font Inter/Arimo, dan aset gambar tersedia lokal. Tidak ada URL aset Figma sementara pada aplikasi.

## Akun demo

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Pembeli | pembeli@pasarin.id | Demo12345 |
| Pemilik UMKM | umkm@pasarin.id | Demo12345 |
| Admin | admin@pasarin.id | Demo12345 |
| Pemilik diblokir | diblokir@pasarin.id | Demo12345 |

Pemilik demo mempunyai **Dikala Senja Cafe** dan **Dikala Senja Roastery**. Berpindah toko melalui pemilih toko di sidebar. Akun lain juga dapat didaftarkan dari halaman Daftar.

Pilih **Panduan demo** pada footer untuk melihat akun contoh. Di mode statis, panduan juga menyediakan reset data browser setelah konfirmasi.

## Perilaku dalam demo statis

- Katalog, pencarian nama produk/toko, filter kategori, hasil kosong, detail produk, galeri, profil toko, dan tautan WhatsApp dengan pesan produk.
- Beranda dengan pintasan kategori, panduan belanja, karusel produk, dan karusel ulasan dari produk atau toko yang sedang tayang. Kedua karusel mendukung geser horizontal dengan trackpad, swipe layar sentuh, drag mouse, dan tombol panah. Fokus pada karusel juga bisa memakai tombol panah, Home, dan End.
- Registrasi akun umum, login/logout, akun pribadi, simulasi Google/Facebook, serta simulasi email dan reset kata sandi dengan tautan sekali pakai.
- Rating/ulasan dan laporan konten wajib login. Satu ulasan per akun untuk satu produk/toko; dapat diedit. Pemilik tidak dapat mengulas usahanya sendiri.
- Pengajuan identitas pemilik: KTP wajib, NIB opsional, cukup sekali per akun. Dokumen contoh dapat dipratinjau pada area pemilik dan admin.
- Banyak toko dalam satu akun; tambah toko, pilih toko aktif, ubah profil/logo/banner, serta dashboard per toko.
- Tambah/edit/hapus produk, unggah sampai lima foto, pratinjau foto, produk aktif/draf, dan persetujuan aturan konten.
- Toko dan produk aktif langsung tayang setelah data lengkap, termasuk saat identitas masih menunggu pemeriksaan.
- Admin: dashboard, verifikasi identitas, permintaan perbaikan dan pengajuan ulang, kategori CRUD, moderasi laporan, edit dan pembatasan toko/produk, serta blokir/buka blokir pemilik beserta alasan.
- Pemblokiran menyembunyikan seluruh toko dan produk pemilik. Membuka blokir tetap menghormati status operasional toko dan moderasi produk.
- Pusat Bantuan, FAQ, chat dengan balasan contoh, notifikasi, validasi form, modal konfirmasi, dan menu mobile.
- Penyimpanan lokal, penanganan batas kapasitas unggahan, serta sinkronisasi perubahan antarhalaman/tab.

Semua integrasi eksternal selain tautan WhatsApp masih berupa simulasi. Statistik kunjungan/pertanyaan adalah data contoh. Tidak ada transaksi atau pembayaran di dalam PASARIN.

## Batas frontend

Autentikasi dan pembatasan akses pada versi ini merupakan logika demo di browser, bukan keamanan backend. Akun, hash kata sandi demo, dokumen contoh, dan unggahan disimpan pada browser. **Gunakan data dan dokumen contoh.** Gunakan mode Laravel untuk autentikasi, otorisasi, penyimpanan dokumen privat, unggahan, dan moderasi melalui server.

## Struktur

```text
index.html, produk.html, toko.html, ... Halaman publik dan akun
umkm/                                   Halaman pemilik UMKM
admin/                                  Halaman administrasi
assets/
  css/                                  Gaya bersama, font, crop gambar, dan transisi
    pages/catalog.css                  Tata letak beranda dan hasil katalog
  js/
    core/                              Render aplikasi, UI bersama, dialog, dan animasi
    data/                              Penyimpanan demo, aturan bisnis, dan daftar aset Figma
    pages/                             View katalog, publik/akun, UMKM, dan admin
    components/carousel.js             Interaksi karusel beranda
  images/, icons/, fonts/, vendor/      Aset lokal dan Bootstrap
tests/                                  Tes alur dan UI browser, dengan konfigurasi di support/
tools/                                  Server statis, pemeriksaan, dan generator halaman
  legacy/                              Skrip sekali pakai dari implementasi awal
output/                                 Diagram, riwayat QA, serta hasil tes terbaru di qa-current/
tmp/figma/                              Referensi desain untuk pengembangan
```

`assets/js/data/store.js` menjalankan mode demo di browser, dan `assets/js/data/client.js` menghubungkan tampilan yang sama ke Laravel. Daftar URL halaman Laravel ada di `backend/config/pages.php`.

## Acuan desain dan pemeriksaan

Acuan utama adalah pasangan frame Desktop/Mobile dalam file Figma PASARIN yang disepakati. Referensi beresolusi tinggi dan aset berhasil diambil untuk katalog, detail produk, toko publik, login/daftar, dashboard UMKM/admin, profil toko, detail verifikasi, dan detail laporan. Gambar, logo, cutout autentikasi, dan ikon memakai file lokal dari Figma. Crop foto produk mengikuti geometri acuan.

Batas paket Starter Figma tercapai saat mengambil frame tambahan. Layar yang belum berhasil diambil dibangun menggunakan komponen acuan dan spesifikasi fitur yang disepakati; layar tersebut belum dibandingkan satu per satu dengan frame Figma masing-masing.

Pemeriksaan:

```sh
npm run check
npm ci
npm test
```

`check` memeriksa sintaks JavaScript serta dependensi HTML, CSS, dan gambar lokal. Tes browser memakai Node.js 20+ dan Playwright. Jika Chrome tersedia di lokasi standar Windows, tes memakainya. Di lingkungan lain, jalankan `npx playwright install chromium` atau set `PASARIN_BROWSER` ke lokasi browser yang ingin dipakai.

`npm test` menjalankan audit fungsi, tampilan, dan animasi. Gunakan `npm run test:functional` atau `npm run test:ui` untuk menjalankan salah satu. Secara default perintah ini membuka server pengujian sendiri pada port kosong. Set `PASARIN_TEST_URL` jika ingin menguji server tertentu. Setiap audit memakai konteks browser terpisah.

Audit fungsi mencakup logout saat transisi, seluruh 13 halaman admin, menu desktop/mobile, semua peran, riwayat browser, perubahan sesi di tab lain, serta registrasi, pemulihan sandi, katalog, ulasan, unggahan, toko, produk, verifikasi, moderasi, dan pemblokiran. Hasil terakhir tersedia di `output/qa-current/functional/results.json`. Laporan awal tetap tersedia di `output/functional-qa/QA-REPORT.md`.

Audit UI mencakup halaman admin/UMKM/publik, tombol pencarian, navigasi, CRUD kategori, ulasan, pergantian toko, galeri, dan reduced motion pada lebar sampai 1440 piksel. Beranda diperiksa mulai dari 320 piksel, termasuk drag yang dimulai di atas tautan, scroll horizontal, dan navigasi keyboard pada kedua karusel. Hasil dan screenshot tersedia di `output/qa-current/ui/`. Set `PASARIN_QA_DIR` untuk menyimpan hasil tes di folder lain.

## Transisi dan perapian UI

Navigasi antarhalaman memakai halaman HTML biasa. Cross-Document View Transitions mengambil snapshot judul yang tidak interaktif. Konten lain memakai animasi DOM ringan sekitar 140–240 ms. Tombol, form, header, dan sidebar tetap bisa diklik selama transisi. Preferensi reduced motion menonaktifkan animasi.

Filter kategori memperbarui hasil dan URL dalam halaman yang sama. Tombol Back dan Forward memulihkan filter sebelumnya. Garis biru menu utama mengikuti tautan bagian yang dipilih dan posisi scroll di beranda.

Beranda memakai animasi masuk bertahap pada hero dan memunculkan bagian bawah saat mendekati viewport. Karusel memakai scroll horizontal native dan berhenti di posisi kartu setelah drag mouse. Preferensi *reduced motion* membuat pergeseran melalui tombol atau keyboard berlangsung langsung.

Komponen pencarian memakai input fleksibel dan tombol dengan lebar sendiri agar teks "Cari" tidak pecah. Tipografi tabel, badge, dan judul admin diselaraskan. Server lokal memakai ETag/304 untuk file yang tidak berubah serta cache gambar/font/vendor agar navigasi berulang tidak mengunduh semua aset lagi. Setelah memperbarui versi ini, refresh browser dengan Ctrl+F5.

Acuan API transisi: https://developer.chrome.com/docs/web-platform/view-transitions/cross-document

Bootstrap: https://getbootstrap.com/docs/5.3/getting-started/introduction/ (MIT). Font Inter dan Arimo didistribusikan dengan lisensi SIL Open Font License; lihat `assets/vendor/`.
