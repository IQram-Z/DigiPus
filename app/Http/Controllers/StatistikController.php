<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StatistikController extends Controller
{
    public function index()
    {
        // Periode aktif default untuk tampilan statistik
        $periode = 'mingguan';

        // Periode minggu berjalan: Senin sampai Minggu
        $awal = Carbon::now()->startOfWeek(Carbon::MONDAY);
        $akhir = Carbon::now()->endOfWeek(Carbon::SUNDAY);
        $awalMinggu = $awal->toDateString();
        $akhirMinggu = $akhir->toDateString();

        // Periode minggu lalu (untuk persentase tren)
        $awalLalu = $awal->copy()->subWeek()->toDateString();
        $akhirLalu = $akhir->copy()->subWeek()->toDateString();

        // Total peminjaman minggu ini
        $totalPeminjaman = DB::table('peminjaman')
            ->whereBetween('tgl_pinjam', [$awalMinggu, $akhirMinggu])
            ->count();

        // Total peminjaman minggu lalu
        $totalMingguLalu = DB::table('peminjaman')
            ->whereBetween('tgl_pinjam', [$awalLalu, $akhirLalu])
            ->count();

        // Tren (%) dibanding minggu lalu; null jika minggu lalu kosong
        $tren = $totalMingguLalu > 0
            ? (int) round((($totalPeminjaman - $totalMingguLalu) / $totalMingguLalu) * 100)
            : null;

        // Jumlah pembaca unik minggu ini
        $kolomPeminjam = collect(Schema::getColumnListing('peminjaman'))
            ->first(fn ($kolom) => in_array($kolom, [
                'anggota_id',
                'id_anggota',
                'user_id',
                'member_id',
            ]));

        $totalPembaca = $kolomPeminjam
            ? DB::table('peminjaman')
                ->whereBetween('tgl_pinjam', [$awalMinggu, $akhirMinggu])
                ->distinct()
                ->count($kolomPeminjam)
            : 0;

        // Rating rata-rata seluruh buku
        $ratingRataRata = round((float) DB::table('buku')->avg('rating'), 1);

        // Buku paling banyak dipinjam minggu ini
        $bukuPopuler = DB::table('peminjaman')
            ->join('eksemplar_buku', 'peminjaman.eksemplar_id', '=', 'eksemplar_buku.id')
            ->join('buku', 'eksemplar_buku.buku_id', '=', 'buku.id')
            ->whereBetween('peminjaman.tgl_pinjam', [$awalMinggu, $akhirMinggu])
            ->select(
                'buku.id',
                'buku.judul',
                'buku.penulis',
                'buku.sampul',
                'buku.rating',
                DB::raw('COUNT(peminjaman.id) as total_pinjam')
            )
            ->groupBy('buku.id', 'buku.judul', 'buku.penulis', 'buku.sampul', 'buku.rating')
            ->orderByDesc('total_pinjam')
            ->limit(5)
            ->get();

        // Buku paling banyak dipinjam sepanjang waktu
        $bukuTerpopuler = DB::table('peminjaman')
            ->join('eksemplar_buku', 'peminjaman.eksemplar_id', '=', 'eksemplar_buku.id')
            ->join('buku', 'eksemplar_buku.buku_id', '=', 'buku.id')
            ->select(
                'buku.id',
                'buku.judul',
                'buku.penulis',
                'buku.sampul',
                'buku.rating',
                DB::raw('COUNT(peminjaman.id) as total_pinjam')
            )
            ->groupBy('buku.id', 'buku.judul', 'buku.penulis', 'buku.sampul', 'buku.rating')
            ->orderByDesc('total_pinjam')
            ->limit(5)
            ->get();

        // Buku dengan rating tertinggi
        $ratingTertinggi = DB::table('buku')
            ->select('id', 'judul', 'penulis', 'sampul', 'rating')
            ->orderByDesc('rating')
            ->orderBy('judul')
            ->limit(5)
            ->get();

        // Deskripsi buku (kolom dicari otomatis agar tidak error bila namanya berbeda)
        $kolomDeskripsi = collect(Schema::getColumnListing('buku'))
            ->first(fn ($kolom) => in_array($kolom, [
                'deskripsi',
                'sinopsis',
                'synopsis',
                'description',
                'ringkasan',
            ]));

        foreach ([$bukuPopuler, $bukuTerpopuler, $ratingTertinggi] as $daftar) {
            $this->sertakanDeskripsi($daftar, $kolomDeskripsi);
        }

        // Jumlah peminjaman setiap hari
        $dataHarian = DB::table('peminjaman')
            ->select('tgl_pinjam', DB::raw('COUNT(*) as jumlah'))
            ->whereBetween('tgl_pinjam', [$awalMinggu, $akhirMinggu])
            ->groupBy('tgl_pinjam')
            ->get()
            ->keyBy('tgl_pinjam');

        $labelHari = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
        $riwayatMingguan = collect();

        for ($i = 0; $i < 7; $i++) {
            $tanggal = $awal->copy()->addDays($i)->toDateString();
            $riwayatMingguan->push([
                'label' => $labelHari[$i],
                'tanggal' => $awal->copy()->addDays($i)->locale('id')->translatedFormat('l, j F Y'),
                'jumlah' => (int) ($dataHarian->get($tanggal)->jumlah ?? 0),
            ]);
        }

        return view('statistik', compact(
            'periode',
            'awalMinggu',
            'akhirMinggu',
            'totalPeminjaman',
            'totalPembaca',
            'ratingRataRata',
            'tren',
            'bukuPopuler',
            'bukuTerpopuler',
            'ratingTertinggi',
            'riwayatMingguan'
        ));
    }

    // Menempelkan deskripsi buku ke daftar buku (tanpa ikut di-group by)
    private function sertakanDeskripsi($daftar, ?string $kolom): void
    {
        $deskripsi = ($kolom && $daftar->isNotEmpty())
            ? DB::table('buku')->whereIn('id', $daftar->pluck('id'))->pluck($kolom, 'id')
            : collect();

        foreach ($daftar as $buku) {
            $buku->deskripsi = $deskripsi->get($buku->id);
        }
    }
}