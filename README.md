# Kost Pintar

Sistem informasi manajemen kost berbasis web (PHP Native + MySQL).
Tugas UAS Pemrograman Web.

**Demo:** [isi link hosting]

## Fitur
**Admin**
- Kelola kamar, penghuni, tagihan dan pembayaran (termasuk cicilan), serta pengaduan
- Dashboard: kamar kosong/terisi, pemasukan bulan ini, daftar penunggak

**Penghuni**
- Melihat tagihan beserta terbayar dan sisanya
- Mengirim dan memantau pengaduan

**Otomatisasi**
- Status kamar berubah saat penghuni masuk atau keluar
- Tagihan bulan pertama dibuat saat penghuni didaftarkan, tagihan bulanan bisa dibuat massal
- Tagihan lewat jatuh tempo otomatis berstatus nunggak

## Teknologi
PHP 8 (PDO), MySQL, Bootstrap 5, Laragon, Git & GitHub

## Instalasi Lokal
1. Letakkan project di `C:\laragon\www\kost-pintar`.
2. Buat database `kost_pintar`, lalu import `database/kost_pintar.sql`.
3. Salin `config/config.example.php` menjadi `config/config.php`, lalu sesuaikan kredensial database dan `BASE_URL`.
4. Buka `http://localhost/kost-pintar`.

Akun bawaan hasil import: `admin@kost.test` / `admin123` (segera ganti kalau dipakai di server).

## Struktur Folder
- `admin/` halaman pengelola (kamar, penghuni, pembayaran, pengaduan, dashboard)
- `penghuni/` halaman penghuni (tagihan, pengaduan)
- `auth/` login dan logout
- `includes/` header, footer, dan fungsi bantu
- `config/` konfigurasi dan class Database
- `database/` file SQL
