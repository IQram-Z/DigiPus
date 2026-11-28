<?php
 
namespace App\Http\Controllers;
 
use App\Models\{Booking, Buku, KoleksiBuku, Peminjaman};
use Illuminate\Support\Facades\{Auth, Cache, DB};
 
/**
 * Halaman Statistik: Populer, Paling Banyak Dipinjam, Rating Tertinggi.
 * Peringkat dihitung ulang SEKALI per minggu (cache berakhir tiap akhir minggu) -> "data diperbarui tiap minggu".
 * Yang di-cache hanya id + angka; judul/sampul/stok tetap dibaca langsung dari tabel buku (selalu sinkron).
 */
class StatistikController extends Controller
{
    public function index()
    {
        $u = Auth::user();
        $awal = now()->startOfWeek();
        $akhir = now()->endOfWeek();
 
        $rank = Cache::remember('statistik:' . $awal->format('o-W'), $akhir, fn () => $this->hitung());
 
        $ids = collect($rank)->flatten(1)->pluck('id')->unique()->all();
        $buku = Buku::denganStok()->whereIn('id', $ids)->get()->keyBy('id');
        $fav = $u->idKoleksi('favorit');
        $mark = $u->idKoleksi('bookmark');
 
        $tabs = [];
        foreach ($rank as $nama => $baris) {
            $tabs[$nama] = collect($baris)->values()->map(function ($r, $i) use ($buku, $fav, $mark, $nama) {
                $b = $buku->get($r['id']);
                if (! $b) return null;
                $label = match ($nama) {
                    'dipinjam' => $r['nilai'] . '× dipinjam',
                    'rating' => number_format((float) $b->rating, 1) . ' / 5 · ' . (int) $b->jumlah_ulasan . ' ulasan',
                    default => 'Skor ' . $r['nilai'],
                };
                return $b->kartu($fav, $mark) + ['rank' => $i + 1, 'label' => $label];
            })->filter()->values()->all();
        }
 
        return view('statistik', [
            'tabs' => $tabs,
            'periode' => $awal->translatedFormat('d M') . ' – ' . $akhir->translatedFormat('d M Y'),
        ]);
    }
 
    /** Hitung 3 peringkat (maks. 10 buku). */
    private function hitung(): array
    {
        $pinjam = Peminjaman::join('eksemplar_buku', 'eksemplar_buku.id', '=', 'peminjaman.eksemplar_id')
            ->select('eksemplar_buku.buku_id', DB::raw('COUNT(*) as n'))->groupBy('eksemplar_buku.buku_id')->pluck('n', 'buku_id');
        $booking = Booking::select('buku_id', DB::raw('COUNT(*) as n'))->groupBy('buku_id')->pluck('n', 'buku_id');
        $favorit = KoleksiBuku::where('tipe', 'favorit')->select('buku_id', DB::raw('COUNT(*) as n'))->groupBy('buku_id')->pluck('n', 'buku_id');
        $bookmark = KoleksiBuku::where('tipe', 'bookmark')->select('buku_id', DB::raw('COUNT(*) as n'))->groupBy('buku_id')->pluck('n', 'buku_id');
 
        $semua = Buku::select('id', 'rating')->withCount('ulasan')->get();
 
        // Populer = pinjam x3 + booking x2 + favorit x2 + bookmark x1 + jumlah ulasan x1
        $populer = $semua->map(fn ($b) => [
            'id' => $b->id, 'rating' => (float) $b->rating,
            'nilai' => 3 * (int) ($pinjam[$b->id] ?? 0) + 2 * (int) ($booking[$b->id] ?? 0) + 2 * (int) ($favorit[$b->id] ?? 0)
                + (int) ($bookmark[$b->id] ?? 0) + (int) $b->ulasan_count,
        ])->sortBy([['nilai', 'desc'], ['rating', 'desc']])->take(10)->map(fn ($r) => ['id' => $r['id'], 'nilai' => $r['nilai']])->values()->all();
 
        $dipinjam = $semua->map(fn ($b) => ['id' => $b->id, 'nilai' => (int) ($pinjam[$b->id] ?? 0)])
            ->filter(fn ($r) => $r['nilai'] > 0)->sortByDesc('nilai')->take(10)->values()->all();
 
        $rating = $semua->sortBy([['rating', 'desc'], ['ulasan_count', 'desc']])->take(10)
            ->map(fn ($b) => ['id' => $b->id, 'nilai' => (float) $b->rating])->values()->all();
 
        return compact('populer', 'dipinjam', 'rating');
    }
}