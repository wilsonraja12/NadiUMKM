# NadiUMKM

NadiUMKM membantu pemilik dan karyawan UMKM mencatat kondisi usaha, mengisi penilaian, dan menindaklanjuti laporan. Aplikasi web menggunakan PHP dan MySQL/MariaDB. Workflow n8n menangani integrasi email dan AI Hermes melalui Ollama.

## Menjalankan salinan lokal

1. Letakkan proyek di dalam folder `htdocs` XAMPP, lalu jalankan Apache dan MySQL.
2. Buat database kosong di phpMyAdmin dan impor `database/schema.sql` ke database tersebut.
3. Salin `private/config.example.php` menjadi `private/config.php`. Isi koneksi database serta URL dan kunci webhook dari lingkunganmu.
4. Jika nama folder proyek adalah `NadiUMKM-v2`, buka `http://localhost/NadiUMKM-v2/`. Jalankan workflow n8n yang sudah dikonfigurasi untuk menguji verifikasi email, pengingat, dan AI.
