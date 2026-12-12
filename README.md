# Sistem Manajemen Transportasi Kantor Berbasis Web (AHP-SAW)

Aplikasi web untuk menentukan prioritas dan menjadwalkan permintaan kendaraan operasional kantor. Bobot kriteria (jabatan, urgensi, dan gage kendaraan) dihitung dengan **Analytical Hierarchy Process (AHP)**, sedangkan nilai preferensi dan peringkat setiap permintaan dihitung dengan **Simple Additive Weighting (SAW)**. Peringkat dipakai sebagai antrean alokasi kendaraan dengan memperhatikan aturan ganjil genap, bentrok jadwal, kapasitas kendaraan, dan ketersediaan driver.

Dibuat sebagai luaran Tugas Akhir — Tri Suherman (411222023), Program Studi Teknik Informatika, Universitas Dian Nusantara.

## Aktor

| Peran | Fungsi utama |
|---|---|
| User | Mengajukan, membatalkan, dan menjadwalkan ulang permintaan; memberi penilaian driver |
| Dispatcher | Mengelola kendaraan, user, dan kriteria AHP; melihat peringkat SAW; menyetujui, menolak, mengubah prioritas, mengalihkan kendaraan; mengunduh laporan |
| Driver | Melihat jadwal, menekan Mulai Perjalanan dan Selesai, mengatur status ketersediaan |

## Kebutuhan Sistem

- PHP 8.3 atau lebih baru (dikembangkan dengan PHP 8.4)
- Composer 2
- MySQL 8 atau MariaDB 10.6+
- Laravel 13 (terpasang otomatis lewat Composer)

## Instalasi

```bash
# 1. Pasang dependensi
composer install

# 2. Salin konfigurasi lalu sesuaikan DB_DATABASE, DB_USERNAME, DB_PASSWORD
cp .env.example .env

# 3. Buat application key
php artisan key:generate

# 4. Buat database kosong bernama transportasi_saw di MySQL, lalu jalankan migrasi dan seeder
php artisan migrate --seed

# 5. Hubungkan folder penyimpanan foto profil
php artisan storage:link

# 6. Jalankan aplikasi
php artisan serve
```

Buka `http://localhost:8000`.

### Penjadwal otomatis

Perintah `jadwal:reset-status` berjalan setiap menit untuk menutup jadwal kedaluwarsa, membuka kunci kendaraan, menyinkronkan merit driver, dan memproses ulang antrean. Jalankan di terminal terpisah:

```bash
php artisan schedule:work
```

## Akun Default (Seeder)

| Username | Peran | Jabatan |
|---|---|---|
| admin | Dispatcher | Dispatcher |
| budi | User | Staff |
| siti | User | Supervisor |
| anton | Driver | Driver |

Password semua akun: `123456`.

> **Catatan:** akun dan password di atas hanya untuk pengujian di lingkungan lokal. Ganti password sebelum aplikasi dipakai di lingkungan nyata.

Seeder hanya menyediakan data awal (3 kendaraan, 4 akun, 3 permintaan, kriteria, dan matriks perbandingan bawaan). Data uji Black Box Testing pada laporan Tugas Akhir (10 akun, 5 kendaraan, dan permintaan uji) dimasukkan melalui antarmuka aplikasi.

## Struktur Logika Utama

| Berkas | Fungsi |
|---|---|
| `app/Services/AhpService.php` | Menghitung bobot kriteria, λmaks, CI, dan CR (Random Index n = 3 adalah 0,58) |
| `app/Services/SawService.php` | Menghitung nilai preferensi dan peringkat setiap permintaan |
| `app/Services/GageService.php` | Aturan ganjil genap (06.00–10.00 dan 16.00–21.00) dan skor gage |
| `app/Services/VehicleScheduleService.php` | Validasi bentrok jadwal, kendaraan terkunci, kapasitas, dan driver |
| `app/Services/ApprovalService.php` | Persetujuan, penolakan, reschedule, pengalihan kendaraan, dan antrean alokasi |
| `app/Services/DriverMeritService.php` | Merit driver = 100 − 10 × jumlah perjalanan 7 hari terakhir |
| `app/Services/ProfilService.php` | Foto profil, nomor HP, dan ganti password |
| `app/Console/Commands/ResetStatusJadwal.php` | Perintah terjadwal `jadwal:reset-status` |

Matriks perbandingan bawaan (3; 5; 3) menghasilkan bobot jabatan 0,6333, urgensi 0,2605, dan gage 0,1062 dengan CR 0,0477.

## Catatan

- Belum ada pengujian unit otomatis; pengujian dilakukan dengan Black Box Testing dan pembandingan perhitungan manual.
- File `.env` tidak disertakan di repositori. Gunakan `.env.example` sebagai acuan.
