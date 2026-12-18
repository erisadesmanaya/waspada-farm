# Waspada Farm

Waspada Farm adalah aplikasi web berbasis **Laravel 12** untuk katalog, pengajuan pesanan pembeli, dan pengelolaan stok oleh owner. Aplikasi menggunakan **PostgreSQL pada Supabase** sebagai database.

## Teknologi

- PHP 8.2+
- Laravel 12
- PostgreSQL (Supabase)
- Composer

## Fitur utama

- Katalog produk dan informasi stok.
- Registrasi dan autentikasi pengguna.
- Pengajuan dan pemantauan pesanan pembeli.
- Pengelolaan kategori dan stok oleh owner.
- Pengelolaan pembayaran dan pengiriman.
- Dashboard sesuai peran pengguna.

## Persyaratan

Pastikan perangkat sudah memiliki:

- PHP 8.2 atau lebih baru.
- Composer.
- Ekstensi PHP `pdo_pgsql` dan `pgsql`.
- Akun/proyek Supabase dengan akses ke database PostgreSQL.

## Instalasi lokal

1. Clone repository:

   ```bash
   git clone https://github.com/USERNAME/REPOSITORY.git
   cd REPOSITORY
   ```

2. Pasang dependensi PHP:

   ```bash
   composer install
   ```

3. Salin file konfigurasi contoh:

   ```bash
   cp .env.example .env
   ```

   Di Windows PowerShell, gunakan:

   ```powershell
   Copy-Item .env.example .env
   ```

4. Buat application key:

   ```bash
   php artisan key:generate
   ```

5. Isi konfigurasi koneksi Supabase pada `.env` sesuai detail database di Supabase Dashboard → Connect. Jangan membagikan atau meng-commit file `.env`.

   Variabel yang perlu diisi:

   - `DB_HOST`: host database Supabase.
   - `DB_PORT`: port database (umumnya `5432` untuk direct connection atau sesuai detail pooler).
   - `DB_DATABASE`: nama database.
   - `DB_USERNAME`: username database.
   - `DB_PASSWORD`: password database.
   - `DB_SSLMODE=require`.
   - `DB_SCHEMA=waspada`.

   Jika menggunakan koneksi direct yang tidak didukung jaringan IPv4, gunakan connection string/session pooler yang disediakan Supabase dan sesuaikan host, port, serta username berdasarkan petunjuk dashboard Supabase.

6. Siapkan schema aplikasi di Supabase. Buka **SQL Editor** pada proyek Supabase, lalu jalankan isi file `database/supabase.sql`.

7. Jalankan migrasi dan seeder:

   ```bash
   php artisan migrate --seed
   ```

8. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000`.

## Database

Aplikasi menggunakan PostgreSQL Supabase. File berikut disertakan untuk membantu menyiapkan database:

- `database/supabase.sql`: membuat schema `waspada`.
- `database/migrations/`: membuat tabel dan perubahan struktur database.
- `database/seeders/`: data awal/demo untuk pengujian lokal.

Migrasi Laravel diarahkan ke schema `waspada` melalui variabel `DB_SCHEMA`. Jalankan migrasi hanya pada database yang memang disiapkan untuk aplikasi ini. Jangan menjalankan seeder demo pada database produksi yang berisi data nyata.

## Keamanan konfigurasi

- File `.env` tidak disertakan dalam repository.
- Gunakan `.env.example` sebagai templat konfigurasi.
- Jangan memasukkan password database, Supabase service-role key, access token, atau kredensial pribadi ke GitHub.
- Jangan mengunggah data pengguna atau bukti transaksi pribadi.
- Untuk repository publik, gunakan kredensial database dengan hak akses minimum yang diperlukan.

## Struktur direktori

```text
app/                  Kode aplikasi Laravel
config/               Konfigurasi aplikasi dan database
database/
  migrations/         Migrasi struktur tabel
  seeders/            Data awal/demo
  supabase.sql        Persiapan schema Supabase
public/               Aset publik (CSS, JavaScript, gambar)
resources/views/      Tampilan Blade
routes/               Definisi route
tests/                Pengujian (jika tersedia)
```

## Catatan

Detail host, username, dan password Supabase tidak dicantumkan dalam dokumentasi publik. Setiap pengembang perlu mengisi `.env` masing-masing menggunakan kredensial dari proyek Supabase yang berwenang.
