# Absen Mandiri - Logbook Kegiatan Harian

Aplikasi web untuk mencatat kegiatan harian dengan sistem login dan manajemen user.

## Fitur

- ✅ Login/Logout system
- ✅ User management (Admin/User roles)
- ✅ Pencatatan kegiatan harian
- ✅ Filter kegiatan berdasarkan bulan
- ✅ Export data ke Excel
- ✅ Dashboard dengan statistik
- ✅ Responsive design

## Persyaratan Sistem

- XAMPP (Apache + MySQL + PHP)
- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi

## Instalasi

### 1. Setup XAMPP

1. Download dan install XAMPP dari [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Start XAMPP Control Panel
3. Start Apache dan MySQL services

### 2. Setup Database

#### Opsi A: Menggunakan Script Otomatis
```bash
# Buka terminal/command prompt di folder project
php setup_mysql.php
```

#### Opsi B: Manual Setup
1. Buka phpMyAdmin: http://localhost/phpmyadmin
2. Buat database baru dengan nama `absen`
3. Import struktur database dari file `database.sql` (jika ada)

### 3. Konfigurasi

1. Copy file `env.example` ke `.env`
2. Sesuaikan konfigurasi database di file `.env`:
```
DB_HOST=localhost
DB_NAME=absen
DB_USER=root
DB_PASSWORD=
```

### 4. Test Aplikasi

1. Buka browser
2. Akses: http://localhost/Absen%20Mandiri/
3. Atau test koneksi: http://localhost/Absen%20Mandiri/test_connection.php

## Default Login

- **Admin**: username: `admin`, password: `admin123`
- **User**: username: `user`, password: `user123`

## Struktur Database

### Tabel `users`
- `id` - Primary key
- `username` - Username untuk login
- `password` - Password yang di-hash
- `role` - Role user (admin/user)
- `created_at` - Timestamp pembuatan user

### Tabel `kegiatan`
- `id` - Primary key
- `user_id` - Foreign key ke tabel users
- `tanggal` - Tanggal kegiatan
- `lokasi` - Lokasi kegiatan
- `kegiatan` - Deskripsi kegiatan
- `created_at` - Timestamp pembuatan record

## Troubleshooting

### Error: "No connection could be made"
- Pastikan MySQL service berjalan di XAMPP
- Cek port 3306 tidak digunakan aplikasi lain

### Error: "Database not found"
- Jalankan `php setup_mysql.php`
- Atau buat database manual di phpMyAdmin

### Error: "Access denied"
- Pastikan username dan password MySQL benar
- Default XAMPP: username=`root`, password=``

### Error: "Table doesn't exist"
- Jalankan script setup database
- Atau import struktur tabel manual

## File Penting

- `index.php` - Halaman utama user
- `admin.php` - Panel admin
- `login.php` - Halaman login
- `db.php` - Koneksi database dan fungsi CRUD
- `config.php` - Konfigurasi aplikasi
- `setup_mysql.php` - Script setup database

## Support

Jika mengalami masalah:
1. Cek error log di file `error.log`
2. Jalankan `test_connection.php` untuk diagnosis
3. Pastikan semua service XAMPP berjalan
4. Cek permission file dan folder

## License

Open source project untuk keperluan pendidikan dan pengembangan. 