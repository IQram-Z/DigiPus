<?php

namespace App\Http\Controllers;

use App\Models\{Buku, KoleksiBuku};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};

class BukuDetailController extends Controller
{
    public function show(Buku $buku)
    {
        $buku->load(['kategori']);

        if (Schema::hasTable('buku_reviews')) {
            $reviews = DB::table('buku_reviews')
                ->join('users', 'users.id', '=', 'buku_reviews.user_id')
                ->where('buku_reviews.buku_id', $buku->id)
                ->select(
                    'buku_reviews.*',
                    'users.username as user_username',
                    'users.name as user_name',
                    'users.foto as user_foto'
                )
                ->latest('buku_reviews.created_at')
                ->get();
        } else {
            $reviews = collect();
        }

        $avgRating = $reviews->isNotEmpty()
            ? round((float) $reviews->avg('rating'), 1)
            : round((float) ($buku->rating ?? 0), 1);

        $userId = auth()->id();
        $isFavorite = $userId
            ? KoleksiBuku::where('user_id', $userId)->where('buku_id', $buku->id)->where('tipe', 'favorit')->exists()
            : false;

        $isBookmarked = $userId
            ? KoleksiBuku::where('user_id', $userId)->where('buku_id', $buku->id)->where('tipe', 'wishlist')->exists()
            : false;

        return view('buku.show', compact('buku', 'reviews', 'avgRating', 'isFavorite', 'isBookmarked'));
    }

    public function storeReview(Request $request, Buku $buku)
    {
        if (! Schema::hasTable('buku_reviews')) {
            return back()->withErrors(['komentar' => 'Tabel ulasan belum tersedia di database. Jalankan migrasi terlebih dahulu.']);
        }

        $data = $request->validate([
            'rating'   => 'required|integer|min:1|max:5',
            'komentar' => 'required|string|min:3|max:1000',
        ]);

        DB::table('buku_reviews')->updateOrInsert(
            ['buku_id' => $buku->id, 'user_id' => auth()->id()],
            [
                'rating'     => $data['rating'],
                'komentar'   => $data['komentar'],
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );

        return back()->with('success', 'Rating dan review kamu berhasil disimpan.');
    }

    public function toggleFavorite(Buku $buku)
    {
        $active = $this->toggleKoleksiTipe($buku->id, 'favorit');
        return response()->json(['active' => $active]);
    }

    public function toggleBookmark(Buku $buku)
    {
        $active = $this->toggleKoleksiTipe($buku->id, 'wishlist');
        return response()->json(['active' => $active]);
    }

    private function toggleKoleksiTipe(int $bukuId, string $tipe): bool
    {
        $userId = auth()->id();
        $existing = KoleksiBuku::where('user_id', $userId)
            ->where('buku_id', $bukuId)
            ->where('tipe', $tipe)
            ->first();

        if ($existing) {
            $existing->delete();
            return false;
        }

        KoleksiBuku::create([
            'user_id' => $userId,
            'buku_id' => $bukuId,
            'tipe'    => $tipe,
        ]);

        return true;
    }
}