# Smart Healthcare

Portal manajemen rumah sakit berbasis Laravel 12. Proyek menggunakan SQLite agar bisa langsung dijalankan di komputer lokal tanpa menyiapkan server database terpisah.

## Kebutuhan

- PHP 8.2 atau lebih baru, dengan ekstensi `pdo_sqlite`, `mbstring`, `openssl`, dan `fileinfo`
- Composer

## Menjalankan di Windows

Buka PowerShell pada folder proyek, lalu jalankan:

```powershell
composer install
Copy-Item .env.example .env
if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite }
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Buka http://127.0.0.1:8000. Halaman utama akan mengarahkan ke `/login`.

Untuk mengulang database demo dari awal, jalankan `php artisan migrate:fresh --seed`. Perintah ini menghapus data lokal yang sudah tersimpan.

## Akun demo

Semua akun berikut menggunakan kata sandi `password`, kecuali akun `calson`:

| Username | Peran | Kata sandi |
| --- | --- | --- |
| `admin` | Administrator | `password` |
| `petugas` | Administrasi | `password` |
| `farmasi` | Farmasi | `password` |
| `manajemen` | Manajemen | `password` |
| `pasien` | Pasien | `password` |
| `dokter1`–`dokter3` | Dokter | `password` |
| `calson` | Pasien demo | `12345678` |

## REST API

Base URL lokal: `http://127.0.0.1:8000/api`. Kecuali `POST /login`, endpoint API memerlukan header `Authorization: Bearer <token>`. API memakai bearer token internal yang sudah ada; Sanctum tidak diperlukan.

| Method | Endpoint | Akses |
| --- | --- | --- |
| `POST` | `/login` | Publik |
| `POST` | `/logout` | Semua pengguna bertoken |
| `GET` | `/queues`, `/queues/{queue}` | Pasien (milik sendiri), dokter (miliknya), admin |
| `POST` | `/queues` | Pasien |
| `PATCH` | `/queues/{queue}/status` | Dokter yang menangani antrean, admin |
| `GET` | `/medical-records`, `/medical-records/{medicalRecord}` | Pasien (milik sendiri), dokter (miliknya), admin |
| `POST` | `/registrations/{registration}/medical-records` | Dokter yang menangani pasien |
| `GET` | `/prescriptions`, `/prescriptions/{prescription}` | Farmasi (cabangnya), dokter (miliknya), admin |
| `GET`, `POST` | `/medicines` | Farmasi (cabangnya), admin |
| `GET` | `/medicines/{medicine}` | Farmasi (cabangnya), admin |
| `PUT`, `PATCH`, `DELETE` | `/medicines/{medicine}` | Farmasi (cabangnya), admin |
| `GET` | `/payments`, `/payments/{payment}` | Admin, administrasi (cabangnya) |
| `POST` | `/registrations/{registration}/payments` | Admin, administrasi (cabangnya) |
| `POST` | `/registrations` | Pasien, administrasi, admin |
| `GET` | `/registrations/{registration}/queue` | Pemilik antrean, dokter terkait, admin/administrasi |

Contoh Postman:

1. Login dengan `POST /login`, body `raw` JSON:
   `{"username":"pasien","password":"password"}`. Salin nilai `token`.
2. Pada request berikutnya, pilih **Authorization → Bearer Token** dan tempel token.
3. Buat antrean dengan `POST /queues`, body `{"schedule_id":1}`.
4. Login sebagai dokter yang sesuai untuk token dokter, lalu `PATCH /queues/{id}/status` dengan body `{"status":"dipanggil"}`. Lanjutkan ke `sedang_diperiksa`, lalu `selesai`. Admin dapat melakukan perubahan status antrean dan melihat riwayatnya pada `GET /queues/{id}`.

## Antrean dokter dan admin

Beranda dokter dan halaman `/dokter/antrean` memakai antrean berdasarkan dokter dan tanggal jadwal praktik. Halaman dokter menampilkan antrean hari ini serta kelompok antrean 14 hari ke depan. Halaman admin `/admin/antrean` menyimpan riwayat semua tanggal, menyediakan filter dan pencarian, serta mencatat perubahan status di `queue_status_logs`.

Untuk database lokal yang sudah terisi, jalankan `php artisan migrate` lalu `php artisan db:seed --class=QueueDemoSeeder` agar contoh antrean dokter pertama tersedia. Seeder antrean tersebut aman dijalankan ulang dan tidak menghapus data.

## Modul per peran (minggu 5)

| Peran | Halaman |
| --- | --- |
| Dokter | `/dokter/antrean`, `/dokter/jadwal` (Jadwal Praktik), `/dokter/pasien` (Daftar Pasien, bisa dicari), `/records` |
| Farmasi | `/farmasi/resep` (Resep Masuk + tombol Serahkan), `/medicines` (Stok Obat, hanya cabangnya), `/farmasi/pengeluaran` (riwayat penyerahan) |
| Admin | `/admin/cabang` (Data Cabang), `/admin/jadwal` (ubah status jadwal), `/admin/antrean`, `/laporan` |
| Manajemen | `/laporan` (filter tanggal & cabang, unduh CSV) |

Banner "API BPJS terganggu" muncul di Beranda admin/manajemen bila ada pembayaran `pending_bpjs`. Klaim ulang bisa lewat tombol di `/laporan` (admin) atau `php artisan bpjs:retry`; penjadwalan otomatis tiap 15 menit memerlukan `php artisan schedule:work` atau cron `* * * * * php artisan schedule:run`.

Setelah menarik perubahan ini jalankan `php artisan migrate` (ada kolom status penyerahan di tabel `prescriptions`).

## Pengujian

```powershell
php artisan test
```

Pengujian menggunakan SQLite in-memory agar tidak mengubah database lokal.
