<?php
 
namespace App\Http\Controllers;
 
use App\Models\{Buku, KoleksiBuku};
use Illuminate\Support\Facades\Auth;
 
/** Tambah / hapus buku dari Favorit atau Bookmark (khusus anggota). Dipanggil lewat fetch() dari pop-up, halaman detail, dan halaman profil. */
class KoleksiController extends Controller
{
    public function toggle(Buku $buku, string $tipe)
    {
        abort_unless(in_array($tipe, ['favorit', 'bookmark'], true), 404);
 
        $u = Auth::user();
        if (! $u->isAnggota()) {
            return response()->json(['message' => 'Favorit & bookmark khusus anggota perpustakaan. Ajukan keanggotaan lewat menu "Jadi Anggota".'], 403);
        }
 
        $kunci = ['user_id' => $u->id, 'buku_id' => $buku->id, 'tipe' => $tipe];
        $ada = KoleksiBuku::where($kunci)->first();
        if ($ada) { $ada->delete(); $on = false; }
        else { KoleksiBuku::create($kunci); $on = true; }
 
        return response()->json([
            'on' => $on, 'tipe' => $tipe,
            'message' => $on ? "“{$buku->judul}” ditambahkan ke $tipe." : "“{$buku->judul}” dihapus dari $tipe.",
        ]);
    }
}
