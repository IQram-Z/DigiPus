<?php
 
namespace App\Http\Controllers;
 
use Illuminate\Support\Facades\Auth;
 
/** Halaman Help / Bantuan (FAQ singkat sesuai peran). */
class BantuanController extends Controller
{
    public function index()
    {
        $u = Auth::user();
        $faq = [
            ['Bagaimana cara menjadi anggota?', 'Masuk sebagai pengunjung, buka menu “Jadi Anggota”, lalu ajukan keanggotaan. Admin akan memverifikasi dan kartu digitalmu aktif setelah disetujui.'],
            ['Bagaimana cara booking buku?', 'Buka Discover, klik sampul buku, lalu tekan “Booking buku”. Petugas akan menyiapkan buku dan kamu mengambilnya di perpustakaan. Booking bisa dibatalkan dari Profil → Peminjaman.'],
            ['Apa itu Favorit dan Bookmark?', 'Favorit untuk buku yang kamu suka, Bookmark untuk buku yang ingin dibaca nanti. Keduanya tampil di Profil → tab Profil.'],
            ['Bagaimana cara meminjam & mengembalikan buku?', 'Tunjukkan QR di Kartu Anggota ke petugas, lalu petugas memindai QR kartu dan QR buku. Pengembalian dilakukan dengan cara yang sama.'],
            ['Berapa lama masa pinjam dan berapa dendanya?', 'Durasi, batas buku, dan tarif denda per hari diatur admin. Lihat angka terbarumu di Profil → Peminjaman. Denda dibayar tunai di meja layanan atau lewat QRIS lalu diverifikasi petugas.'],
            ['Bagaimana cara mengunduh kartu anggota?', 'Buka Profil → Kartu Anggota, lalu tekan “Unduh kartu”. Kartu tersimpan sebagai gambar PNG di perangkatmu.'],
            ['Statistik diperbarui kapan?', 'Peringkat buku populer, paling banyak dipinjam, dan rating tertinggi diperbarui setiap minggu.'],
        ];
        return view('bantuan', ['faq' => $faq, 'user' => $u]);
    }
}