<?php

namespace App\Http\Controllers;

use App\Models\{Booking, Buku, Denda, Kategori, KoleksiBuku, PengaturanPerpustakaan, Peminjaman};
use Illuminate\Support\Facades\Auth;

/** Dashboard pengunjung & anggota (desain Figma). Petugas/admin diarahkan ke panel masing-masing. */
class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if ($user->isStaff()) {
            return redirect()->route($user->homeRoute());
        }

        $set = PengaturanPerpustakaan::cfg();
        $anggota = $user->isAnggota() ? $user->anggota : null;

        $favIds = KoleksiBuku::where('user_id', $user->id)
            ->where('tipe', 'favorit')
            ->pluck('buku_id')
            ->flip();

        $bmIds = KoleksiBuku::where('user_id', $user->id)
            ->where('tipe', 'wishlist')
            ->pluck('buku_id')
            ->flip();

        $books = Buku::with('kategori')
            ->withCount(['eksemplar as total', 'eksemplar as available' => fn ($q) => $q->where('status', 'tersedia')])
            ->orderBy('id')
            ->get();

        $mapped = $books->map(fn ($b) => [
            'id'            => $b->id,
            'title'         => $b->judul,
            'author'        => $b->penulis,
            'cat'           => $b->kategori->nama_kategori,
            'tags'          => $b->tagList(),
            'cover'         => $b->coverUrl(),
            'total'         => $b->total,
            'available'     => $b->available,
            'shelf'         => 'Rak ' . $b->lokasi_rak,
            'synopsis'      => $b->sinopsis,
            'rating'        => number_format((float) $b->rating, 1),
            'is_favorite'   => $favIds->has($b->id),
            'is_bookmarked' => $bmIds->has($b->id),
        ])->values();

        $byId = $mapped->keyBy('id');

        // Book Recomendation: diatur admin (menu Tampilan Dashboard)
        $rekIds = $books->where('rekomendasi', true)
            ->sortBy([['urutan_rekomendasi', 'asc'], ['id', 'asc']])
            ->take($set->max_rekomendasi)
            ->pluck('id');
        $featured = $rekIds->map(fn ($id) => $byId->get($id))->filter()->values()->all();

        // Book Category: sampul wakil diatur admin, bila kosong pakai buku pertama di kategori itu
        $categories = Kategori::orderBy('urutan')->orderBy('id')->get()->map(function ($k) use ($books, $byId) {
            $wid = $k->buku_wakil_id ?: optional($books->firstWhere('kategori_id', $k->id))->id;
            $book = $wid ? $byId->get($wid) : null;
            return $book ? ['name' => $k->nama_kategori, 'book' => $book] : null;
        })->filter()->values()->all();

        $stats = ['dipinjam' => 0, 'booking' => 0, 'denda' => 0];
        if ($anggota) {
            $stats = [
                'dipinjam' => Peminjaman::where('anggota_id', $anggota->id)->where('status_peminjaman', 'dipinjam')->count(),
                'booking'  => Booking::where('anggota_id', $anggota->id)->whereIn('status_booking', ['menunggu', 'antre', 'disiapkan'])->count(),
                'denda'    => (int) Denda::where('status_pembayaran', 'belum_lunas')
                    ->whereHas('peminjaman', fn ($q) => $q->where('anggota_id', $anggota->id))
                    ->sum('total_denda'),
            ];
        }

        return view('dashboard', [
            'user'       => $user,
            'isMember'   => (bool) $anggota,
            'set'        => $set,
            'books'      => $mapped->all(),
            'featured'   => $featured,
            'categories' => $categories,
            'stats'      => $stats,
        ]);
    }

    public function statistik(\Illuminate\Http\Request $request)
    {
        $filter    = $request->get('filter', 'populer'); // 'populer' | 'terbanyak' | 'rating'
        $weekStart = now()->subDays(7);

        $books = \App\Models\Buku::with('kategori')
            ->withCount([
                'peminjaman as minggu_ini_count' => fn ($q) => $q->where('created_at', '>=', $weekStart),
                'peminjaman as total_pinjam_count',
            ])
            ->get()
            ->map(function ($book) {
                $avg = \Illuminate\Support\Facades\DB::table('buku_reviews')
                    ->where('buku_id', $book->id)
                    ->avg('rating');
                $book->avg_rating = round((float) ($avg ?? 0), 1);
                $book->popular_score = ($book->minggu_ini_count * 3) + $book->avg_rating;
                return $book;
            });

        $sortedBooks = match ($filter) {
            'terbanyak' => $books->sortByDesc('total_pinjam_count')->values(),
            'rating'    => $books->sortByDesc('avg_rating')->values(),
            default     => $books->sortByDesc('popular_score')->values(),
        };

        return view('statistik.index', [
            'books'   => $sortedBooks,
            'filter'  => $filter,
            'periode' => $weekStart->translatedFormat('d M Y') . ' – ' . now()->translatedFormat('d M Y'),
        ]);
    }
}