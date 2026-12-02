<?php

namespace App\Http\Controllers;

use App\Models\{Anggota, BacaBuku, Booking, EksemplarBuku, Peminjaman};
use App\Support\Sirkulasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Sistem QR DigiPus.
 *  - QR buku  = kode eksemplar, mis. DGP-005-02 (satu QR per eksemplar fisik)
 *  - QR kartu = nomor anggota,  mis. DP-2026-0142
 * Pengguna non-staf memindai QR buku tersedia untuk mulai baca di tempat, atau menyelesaikannya.
 * Petugas/admin: pindai kartu anggota -> mulai transaksi; pindai buku -> pinjamkan / terima pengembalian.
 */
class ScanController extends Controller
{
    private function staff(): bool
    {
        return Auth::user()->isStaff();
    }

    private function err(string $msg, int $code = 422)
    {
        return response()->json(['message' => $msg], $code);
    }

    private static function fmt($date): string
    {
        return Carbon::parse($date)->format('d/m/Y');
    }

    /** Halaman scan untuk pengunjung & anggota. */
    public function index()
    {
        $u = Auth::user();
        if ($u->isStaff()) {
            return redirect()->route('petugas.transaksi');
        }
        $anggota = $u->anggota;
        return view('scan.index', [
            'member'    => $u->isAnggota(),
            'noAnggota' => $anggota?->no_anggota,
            'nama'      => $u->name,
            'berlaku'   => $anggota?->berlaku_sampai,
            'avatar'    => method_exists($u, 'fotoUrl') ? $u->fotoUrl() : asset('images/default-avatar.png'),
        ]);
    }

    public function resolve(Request $r)
    {
        $code = strtoupper(trim((string) $r->input('code')));
        if ($code === '') {
            return $this->err('Kode QR kosong.');
        }
        if (preg_match('/DGP-\d{3,}-\d{2,}/', $code, $m)) {
            return $this->book($m[0]);
        }
        if (preg_match('/DP-\d{4}-\d{4}/', $code, $m)) {
            return $this->member($m[0]);
        }
        return $this->err('Kode QR tidak dikenali. Gunakan QR buku (DGP-...) atau kartu anggota (DP-...).');
    }

    private function book(string $code)
    {
        $eks = EksemplarBuku::with('buku.kategori')->where('kode_eksemplar', $code)->first();
        if (! $eks) {
            return $this->err("Eksemplar $code tidak ditemukan.", 404);
        }

        $b = $eks->buku;
        $loan = Peminjaman::with('anggota.user')
            ->where('eksemplar_id', $eks->id)
            ->where('status_peminjaman', 'dipinjam')
            ->latest('id')
            ->first();

        $userId = Auth::id();
        $activeReading = ! $this->staff()
            ? BacaBuku::where('user_id', $userId)
                ->where('buku_id', $b->id)
                ->where('status', 'sedang_dibaca')
                ->latest('id')
                ->first()
            : null;

        return response()->json([
            'type' => 'book',
            'book' => [
                'id'        => $b->id,
                'title'     => $b->judul,
                'author'    => $b->penulis,
                'cat'       => $b->kategori->nama_kategori,
                'tags'      => $b->tagList(),
                'cover'     => $b->coverUrl(),
                'shelf'     => 'Rak ' . $b->lokasi_rak,
                'total'     => $b->eksemplar()->count(),
                'available' => $b->eksemplar()->where('status', 'tersedia')->count(),
            ],
            'copy' => [
                'code'     => $eks->kode_eksemplar,
                'status'   => $eks->status,
                'borrower' => $this->staff() && $loan ? $loan->anggota->user->name : null,
                'due'      => $loan ? self::fmt($loan->tgl_tenggat) : null,
            ],
            'reading' => [
                'is_reading' => (bool) $activeReading,
                'session_id' => $activeReading?->id,
                'started_at' => $activeReading?->mulai_baca_at?->format('d/m/Y H:i'),
            ],
        ]);
    }

    public function mulaiBaca(Request $r)
    {
        if ($this->staff()) {
            return $this->err('Gunakan halaman transaksi petugas untuk memproses sirkulasi.', 403);
        }

        $data = $r->validate(['copy' => 'required|string']);
        $copyCode = strtoupper(trim($data['copy']));
        $eks = EksemplarBuku::with('buku')->where('kode_eksemplar', $copyCode)->first();
        if (! $eks || ! $eks->buku) {
            return $this->err("Eksemplar $copyCode tidak ditemukan.", 404);
        }

        $u = Auth::user();
        $existing = BacaBuku::where('user_id', $u->id)
            ->where('buku_id', $eks->buku->id)
            ->where('status', 'sedang_dibaca')
            ->latest('id')
            ->first();

        if ($existing) {
            return response()->json([
                'message'    => "Kamu sedang membaca \"{$eks->buku->judul}\". Tekan Selesai bila sudah rampung.",
                'session_id' => $existing->id,
            ]);
        }

        if ($eks->status !== 'tersedia') {
            return $this->err(
                "Eksemplar {$eks->kode_eksemplar} berstatus {$eks->status} (tidak tersedia untuk dibaca langsung di tempat).",
                422
            );
        }

        $sesi = BacaBuku::create([
            'user_id'       => $u->id,
            'anggota_id'    => $u->anggota?->id,
            'buku_id'       => $eks->buku->id,
            'eksemplar_id'  => $eks->id,
            'status'        => 'sedang_dibaca',
            'mulai_baca_at' => now(),
        ]);

        Sirkulasi::log($u, "Mulai baca di tempat: {$eks->buku->judul} ({$eks->kode_eksemplar})");

        return response()->json([
            'message'    => "Sesi baca \"{$eks->buku->judul}\" dimulai. Buku tercatat pada status Dibaca.",
            'session_id' => $sesi->id,
        ]);
    }

    public function selesaiBaca(Request $r)
    {
        if ($this->staff()) {
            return $this->err('Gunakan halaman transaksi petugas untuk memproses sirkulasi.', 403);
        }

        $data = $r->validate(['copy' => 'required|string']);
        $copyCode = strtoupper(trim($data['copy']));
        $eks = EksemplarBuku::with('buku')->where('kode_eksemplar', $copyCode)->first();
        if (! $eks || ! $eks->buku) {
            return $this->err("Eksemplar $copyCode tidak ditemukan.", 404);
        }

        $u = Auth::user();
        $sesi = BacaBuku::where('user_id', $u->id)
            ->where('buku_id', $eks->buku->id)
            ->where('status', 'sedang_dibaca')
            ->latest('id')
            ->first();

        if (! $sesi) {
            return $this->err("Tidak ada sesi baca aktif untuk \"{$eks->buku->judul}\".", 404);
        }

        $sesi->update([
            'status'     => 'selesai',
            'selesai_at' => now(),
        ]);

        Sirkulasi::log($u, "Selesai baca di tempat: {$eks->buku->judul} ({$eks->kode_eksemplar})");

        return response()->json([
            'message' => "Bacaan \"{$eks->buku->judul}\" ditandai Selesai dan masuk ke tab Sudah dibaca.",
        ]);
    }

    private function member(string $no)
    {
        $a = Anggota::with('user')->where('no_anggota', $no)->first();
        if (! $a) {
            return $this->err("Anggota $no tidak ditemukan.", 404);
        }
        if (! $this->staff() && $a->user_id !== Auth::id()) {
            return $this->err('Kartu anggota orang lain hanya bisa dipindai oleh petugas.', 403);
        }
        return response()->json(['type' => 'member', 'member' => self::summary($a)]);
    }

    /** Ringkasan anggota (dipakai scan & halaman detail anggota petugas). */
    public static function summary(Anggota $a): array
    {
        $a->loadMissing('user');
        $today = Carbon::today();
        $loans = Peminjaman::with('eksemplar.buku')
            ->where('anggota_id', $a->id)
            ->where('status_peminjaman', 'dipinjam')
            ->get()
            ->map(fn ($p) => [
                'title' => $p->eksemplar->buku->judul,
                'code'  => $p->eksemplar->kode_eksemplar,
                'due'   => self::fmt($p->tgl_tenggat),
                'late'  => $today->gt(Carbon::parse($p->tgl_tenggat)),
            ])
            ->values();
        $bookings = Booking::with('buku', 'eksemplar')
            ->where('anggota_id', $a->id)
            ->whereIn('status_booking', Sirkulasi::BOOKING_AKTIF)
            ->get()
            ->map(fn ($b) => [
                'title'  => $b->buku->judul,
                'status' => $b->status_booking,
                'code'   => $b->eksemplar?->kode_eksemplar,
            ])
            ->values();

        return [
            'no'       => $a->no_anggota,
            'name'     => $a->user->name,
            'status'   => $a->status_keanggotaan,
            'valid'    => $a->berlaku_sampai ? self::fmt($a->berlaku_sampai) : null,
            'loans'    => $loans,
            'bookings' => $bookings,
            'denda'    => Sirkulasi::dendaBelumLunas($a),
        ];
    }

    public function pinjam(Request $r)
    {
        if (! $this->staff()) {
            return $this->err('Hanya petugas yang dapat mencatat peminjaman.', 403);
        }
        $data = $r->validate([
            'member' => 'required|string',
            'copy'   => 'required|string',
        ]);
        $memberCode = strtoupper(trim($data['member']));
        $copyCode = strtoupper(trim($data['copy']));
        $a = Anggota::with('user')->where('no_anggota', $memberCode)->first();
        $eks = EksemplarBuku::with('buku')->where('kode_eksemplar', $copyCode)->first();
        if (! $a || ! $eks) {
            return $this->err('Data anggota atau eksemplar tidak ditemukan.', 404);
        }
        $res = Sirkulasi::pinjam($a, $eks, Auth::user());
        return response()->json([
            'message' => $res['message'],
            'member'  => self::summary($a->fresh('user')),
        ], $res['status']);
    }

    public function kembali(Request $r)
    {
        if (! $this->staff()) {
            return $this->err('Hanya petugas yang dapat mencatat pengembalian.', 403);
        }
        $data = $r->validate(['copy' => 'required|string']);
        $copyCode = strtoupper(trim($data['copy']));
        $eks = EksemplarBuku::with('buku')->where('kode_eksemplar', $copyCode)->first();
        if (! $eks) {
            return $this->err('Eksemplar tidak ditemukan.', 404);
        }
        $res = Sirkulasi::kembaliByEksemplar($eks, Auth::user());
        return response()->json(['message' => $res['message']], $res['status']);
    }
}