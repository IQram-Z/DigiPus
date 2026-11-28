<?php
 
namespace App\Support;
 
use App\Models\{Booking, Denda, Peminjaman, User};
use Illuminate\Support\Carbon;
 
/**
 * Notifikasi sederhana yang dihitung langsung dari data (tanpa tabel baru):
 * booking siap diambil, buku jatuh tempo/terlambat, denda belum lunas, status pengajuan anggota.
 */
class Notifikasi
{
    /** Angka kecil untuk popup profil di dashboard: dipinjam, booking, denda. */
    public static function ringkas(User $u): array
    {
        $r = ['dipinjam' => 0, 'booking' => 0, 'denda' => 0];
        $a = $u->isAnggota() ? $u->anggota : null;
        if (! $a) return $r;
 
        return [
            'dipinjam' => Peminjaman::where('anggota_id', $a->id)->where('status_peminjaman', 'dipinjam')->count(),
            'booking' => Booking::where('anggota_id', $a->id)->whereIn('status_booking', Sirkulasi::BOOKING_AKTIF)->count(),
            'denda' => Sirkulasi::dendaBelumLunas($a),
        ];
    }
 
    /** Daftar notifikasi: [['teks' => ..., 'tone' => 'info|warn|bad', 'url' => ...], ...] */
    public static function untuk(User $u): array
    {
        $n = [];
 
        if ($u->role === 'pengunjung') {
            $n[] = $u->pengajuan_at
                ? ['teks' => 'Pengajuan keanggotaanmu sedang diverifikasi admin.', 'tone' => 'info', 'url' => route('member.join')]
                : ['teks' => 'Ajukan keanggotaan untuk booking buku & kartu digital.', 'tone' => 'info', 'url' => route('member.join')];
            return $n;
        }
 
        $a = $u->isAnggota() ? $u->anggota : null;
        if (! $a) return $n;
 
        foreach (Booking::with('buku')->where('anggota_id', $a->id)->where('status_booking', 'disiapkan')->get() as $b) {
            $n[] = ['teks' => "Buku “{$b->buku->judul}” sudah disiapkan, silakan ambil di perpustakaan.", 'tone' => 'info', 'url' => route('profile.peminjaman')];
        }
 
        $aktif = Peminjaman::with('eksemplar.buku')->where('anggota_id', $a->id)->where('status_peminjaman', 'dipinjam')->get();
        foreach ($aktif as $p) {
            $judul = $p->eksemplar->buku->judul;
            $sisa = (int) Carbon::today()->diffInDays(Carbon::parse($p->tgl_tenggat)->startOfDay(), false);
            if ($sisa < 0) $n[] = ['teks' => "“{$judul}” terlambat " . abs($sisa) . ' hari. Segera kembalikan.', 'tone' => 'bad', 'url' => route('profile.peminjaman')];
            elseif ($sisa <= 2) $n[] = ['teks' => "“{$judul}” jatuh tempo " . ($sisa === 0 ? 'hari ini' : "$sisa hari lagi") . '.', 'tone' => 'warn', 'url' => route('profile.peminjaman')];
        }
 
        $denda = Sirkulasi::dendaBelumLunas($a);
        if ($denda > 0) $n[] = ['teks' => 'Denda belum lunas ' . Sirkulasi::rupiah($denda) . '.', 'tone' => 'bad', 'url' => route('profile.denda.index')];
 
        return $n;
    }
}
