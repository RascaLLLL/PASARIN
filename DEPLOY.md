# Deploy PASARIN ke alwaysdata (paket gratis)

Ganti `NAMAAKUN` dengan nama akun alwaysdata Anda di semua langkah.

> Hanya untuk demo/tugas: gunakan data contoh, jangan unggah KTP asli.

## 1. Buat akun
Daftar di https://www.alwaysdata.com, pilih paket **Free**. Nama akun menjadi alamat web: `NAMAAKUN.alwaysdata.net`.

## 2. Atur di panel admin
1. **Environment > PHP**: pilih versi **8.4**.
2. **Databases > MySQL**: buat database `NAMAAKUN_pasarin`. Pastikan user database punya *Full access* ke database itu, dan catat kata sandinya.
3. **Remote access > SSH/SFTP**: edit user `NAMAAKUN`, aktifkan login dengan kata sandi.
4. **Web > Sites**: edit situs bawaan (atau *Add a site*):
   - Address: `NAMAAKUN.alwaysdata.net`
   - Type: **PHP**
   - Root directory: `pasarin/backend/public` (relatif terhadap folder home)
   - Bagian **SSL**: centang **Force HTTPS**

## 3. Buat paket di komputer
Di folder PASARIN (PowerShell):

```powershell
powershell -ExecutionPolicy Bypass -File .\tools\package-deploy.ps1
```

## 4. Unggah paket

```powershell
scp .\output\deploy\pasarin-deploy.tar.gz NAMAAKUN@ssh-NAMAAKUN.alwaysdata.net:
```

## 5. Pasang di server
Masuk ke server:

```powershell
ssh NAMAAKUN@ssh-NAMAAKUN.alwaysdata.net
```

Lalu jalankan di terminal server itu:

```sh
mkdir -p ~/pasarin && tar -xzf ~/pasarin-deploy.tar.gz -C ~/pasarin
cd ~/pasarin/backend
composer install --no-dev --optimize-autoloader
cp .env.production.example .env
nano .env
```

Di `nano`: ganti semua `NAMAAKUN` dan isi `DB_PASSWORD` (beri tanda kutip bila berisi `#` atau spasi). Simpan dengan Ctrl+O, Enter, lalu Ctrl+X. Lanjutkan:

```sh
php artisan key:generate --force
php artisan migrate --force
php artisan pasarin:admin email-anda@contoh.com
php artisan config:cache
```

Perintah admin akan meminta kata sandi (minimal 12 karakter). Jangan pakai `Demo12345`.

## 6. Cek
1. Buka `https://NAMAAKUN.alwaysdata.net`.
2. Masuk sebagai admin, lalu **buat kategori dulu**. Database baru masih kosong, dan toko tidak bisa dibuat tanpa kategori.
3. Daftar akun baru, buka toko, tambah produk berfoto.

## Memperbarui web
Ulangi langkah 3 dan 4, lalu di server:

```sh
tar -xzf ~/pasarin-deploy.tar.gz -C ~/pasarin
cd ~/pasarin/backend
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
```

File `.env` dan unggahan pengguna tidak ikut tertimpa. Jalankan `php artisan config:cache` setiap kali `.env` diubah.

## Kalau error
- **500**: lihat `~/pasarin/backend/storage/logs/laravel.log`.
- **404 atau halaman bawaan alwaysdata**: cek *Root directory* situs, lalu restart situsnya.
- **Gagal konek database**: cek `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, lalu `php artisan config:cache`.

## Belum tersedia
Email reset kata sandi belum terkirim (`MAIL_MAILER=log`). Untuk mengirim sungguhan, isi `MAIL_MAILER=smtp` beserta data dari penyedia SMTP.
