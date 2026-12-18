-- Jalankan di SQL Editor sebelum menjalankan migrasi Laravel.
-- Gunakan schema khusus untuk menyimpan tabel aplikasi di luar Data API publik.
create schema if not exists waspada;
revoke all on schema waspada from public, anon, authenticated, service_role;
