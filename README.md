# Kenji Arena – Website Futsal & Sport Center

Website pelanggan + dashboard admin (Laravel 11, MySQL, Bootstrap 5).

## Isi fitur

**Halaman pelanggan**
- Beranda: hero, live status lapangan hari ini, daftar lapangan, fasilitas, lokasi
- Booking & Jadwal: tabel ketersediaan per jam dan form pemesanan (total dihitung otomatis)
- Status booking: cek dengan kode booking + nomor HP, lalu kirim bukti DP / pelunasan

**Dashboard admin** (login dengan **nama + password**)
- Dashboard: ringkasan dari database
- Kelola pemesanan: konfirmasi, tolak dengan alasan, tandai selesai
- Kelola lapangan: tambah, edit (termasuk foto), nonaktifkan, hapus
- Jadwal & tutup lapangan
- Verifikasi pembayaran: periksa bukti, koreksi jenis (DP/lunas) dan jumlah, catat siapa dan kapan
- Pelanggan & member: status member dan deposit (tambah / pakai, tercatat di riwayat)
- Laporan pendapatan: harian, bulanan, dan jumlah booking per status
- Pengaturan website: nama, promo, jam buka, telepon, alamat, fasilitas

Fitur "Cek Tiket" sengaja tidak dibuat.

## Cara memasang

1. Buat project Laravel baru:
   ```bash
   composer create-project laravel/laravel laravel-kenji
   cd laravel-kenji
   ```
2. Salin isi folder ini ke project tersebut. Timpa file yang sama.
   Yang disalin: `app/`, `bootstrap/app.php`, `routes/web.php`, `resources/`, `database/`, `public/css/`.
   **Jangan** menimpa `composer.json`, `.env`, atau `vendor/`.
3. Atur database di `.env` (lihat `.env.example`), lalu buat database `kenji_arena` di MySQL.
4. Jalankan:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   php artisan serve
   ```
5. Buka `http://127.0.0.1:8000` untuk website pelanggan dan `http://127.0.0.1:8000/admin/login` untuk admin.

## Login admin default

| Nama (untuk login) | Password |
|---|---|
| Admin Kenji | admin12345 |
| Admin Rizky | rizky12345 |
| Admin Dimas | dimas12345 |
| Admin Sari | sari12345 |
| Admin Kasir | kasir12345 |

Login di `/admin/login` memakai **nama** lengkap seperti tabel di atas, termasuk kata "Admin". **Segera ganti password** setelah pertama kali masuk.

Untuk menambah admin baru, pilih salah satu cara:
- Ubah daftar `$admin` di `database/seeders/DatabaseSeeder.php`, lalu jalankan `php artisan db:seed`.
- Atau lewat Tinker: `php artisan tinker`, lalu buat `User::create([...,'role'=>'admin'])`.

## Lapangan segera hadir

Di menu **Kelola lapangan** → Tambah atau Edit, centang **Segera hadir**. Lapangan tersebut tampil di bagian "Segera Hadir" di beranda dengan label, tetapi tidak bisa dipilih di form booking dan tidak muncul di jadwal. Hapus centang untuk membukanya.

## Catatan teknis

- Jadwal dikunci saat booking dibuat (`lockForUpdate`) dan dicek ulang di server, sehingga dua pemesan tidak bisa mengambil jam yang sama.
- Pendapatan di laporan dihitung dari pembayaran yang sudah diverifikasi, bukan dari data terpisah.
- Status pembayaran (belum bayar / DP / lunas) dihitung dari total pembayaran terverifikasi dibanding total booking.
- Foto lapangan disimpan di `storage/app/public/lapangan` (perlu `storage:link`).
