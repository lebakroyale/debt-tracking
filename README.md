# Sistem Pelacakan Hutang (Debt Tracker) v3.0

Aplikasi web berbasis PHP 8.2 untuk mencatat dan memonitor piutang dengan dua peran pengguna: Admin dan Viewer.

## Fitur Utama
- Manajemen peminjam (CRUD)
- Pencatatan pembayaran dengan upload bukti (gambar/PDF)
- Penambahan pinjaman ke peminjam yang sudah ada
- Dashboard viewer dengan ringkasan dan grafik
- Dashboard admin dengan statistik lengkap, aktivitas terbaru, dan notifikasi jatuh tempo
- Laporan analisis dengan filter periode, ekspor PDF/CSV/Print
- Pengaturan sistem
- Responsif mobile dengan Bootstrap 5

## Persyaratan Sistem
- PHP 8.2 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi
- Ekstensi PHP: PDO, mysqli, session, fileinfo (untuk upload)
- Web server (Apache/Nginx) dengan mod_rewrite

## Instalasi
1. Clone atau download repository ini ke folder web server (misal `htdocs/debt-tracker`).
2. Buat database baru, misal `debt_tracker`.
3. Import file `database.sql` ke database tersebut.
4. Sesuaikan konfigurasi database di `config/database.php` (username, password).
5. Pastikan folder `uploads` memiliki permission write (755).
6. Akses aplikasi melalui browser: `http://localhost/debt-tracker`.

## Akun Default
- **Admin**  
  Username: admin  
  Password: password
- **Viewer**  
  Username: viewer  
  Password: password

## Penggunaan
- Login dengan akun yang sesuai.
- Admin dapat mengelola semua data, viewer hanya melihat dashboard viewer.
- Gunakan tombol "Tambah Peminjam", "Tambah Pembayaran", "Tambah Pinjaman" untuk menambah data.
- Dashboard admin menampilkan ringkasan dan grafik interaktif.
- Laporan dapat difilter per tahun/bulan dan diekspor.

## Catatan
- File bukti transfer disimpan di folder `uploads`.
- Pastikan folder `uploads` dapat diakses publik untuk menampilkan bukti.
- Untuk keamanan, ubah password default setelah instalasi.

## Teknologi
- PHP 8.2 (native)
- MySQL
- Bootstrap 5
- Chart.js
- Font Awesome

## Lisensi
MIT