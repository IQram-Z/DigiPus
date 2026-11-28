# Catatan penggabungan digipus_2 (profil) → DigiPus-main

## Cara menjalankan setelah menyalin
```bash
composer install            # bila vendor/ belum ada
npm install && npm run build   # (atau npm run dev) -> membangun resources/js/qr.js
php artisan migrate         # menambah kolom profil (2026_11_13_000001_add_profile_fields)
php artisan storage:link    # agar foto profil unggahan tampil
# data uji baru (menghapus isi database!):  php artisan migrate:fresh --seed
```
Akun uji anggota: `demo` / `digipus123`  → buka `/profile`.

## File BARU
- database/migrations/2026_11_13_000001_add_profile_fields.php
- resources/js/qr.js
- resources/views/layouts/profile.blade.php
- resources/views/profile/{peminjaman,kartu,edit,denda,denda-qris}.blade.php
- resources/views/partials/{profile-icons,profile-sidebar,profile-topbar,book-cover}.blade.php
- public/css/profile.css, public/js/profile.js

## File DIUBAH
- app/Http/Controllers/ProfileController.php  (show/update lama dipertahankan + metode profil anggota)
- app/Models/User.php (fillable bio & username_updated_at, fotoUrl() mendukung path unggahan)
- app/Models/Denda.php (cast bayar_diajukan_at)
- routes/web.php (grup `profile.*`, middleware auth + role:anggota)
- vite.config.js (entri resources/js/qr.js)
- database/seeders/DatabaseSeeder.php (bio, no_telepon, alamat akun demo)
- resources/views/petugas/denda.blade.php (badge "Diajukan" dari anggota)

## Keputusan sinkronisasi
| Topik | digipus_2 | Hasil di gabungan |
|---|---|---|
| Username | `users.name` | `users.username` (unik, huruf kecil, jeda 7 hari) |
| Nama lengkap | `users.full_name` | `users.name` (kolom full_name tidak dibawa) |
| Foto | `users.avatar` | `users.foto` lewat `User::fotoUrl()` |
| Data riwayat / denda | array dummy | tabel `peminjaman`, `booking`, `denda` |
| Denda lunas | toast saja | anggota hanya "mengajukan"; petugas tetap yang menandai lunas |
| QR kartu | gambar acak | QR asli berisi `no_anggota` (sama dengan yang dipindai di /scan) |
| Rute | tanpa `auth` | `auth` + `role:anggota` |
| Wishlist / Favorit | halaman index | tidak dibawa (tidak ada tabelnya); stat sidebar diganti "Booking" |

## Batasan yang perlu diketahui
- Kode QR di halaman denda adalah kode referensi, bukan QRIS sungguhan. QRIS asli butuh payment gateway (mis. Midtrans/Xendit).
- Tombol "Pengaturan" di sidebar hanya menyimpan pilihan di browser (belum ke database).
