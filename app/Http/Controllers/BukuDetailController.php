<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BukuDetailController extends Controller
{
    public function show(Buku $buku)
    {
        $buku->load(['kategori']);

        $reviews = DB::table('buku_reviews')
            ->join('users', 'users.id', '=', 'buku_reviews.user_id')
            ->where('buku_reviews.buku_id', $buku->id)
            ->select('buku_reviews.*', 'users.name as user_name', 'users.avatar')
            ->latest('buku_reviews.created_at')
            ->get();

        $avgRating = round((float) ($reviews->avg('rating') ?? 0), 1);

        return view('buku.show', compact('buku', 'reviews', 'avgRating'));
    }

    public function storeReview(Request $request, Buku $buku)
    {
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
        $res = auth()->user()->favorites()->toggle($buku->id);
        return response()->json(['active' => count($res['attached']) > 0]);
    }

    public function toggleBookmark(Buku $buku)
    {
        $res = auth()->user()->bookmarks()->toggle($buku->id);
        return response()->json(['active' => count($res['attached']) > 0]);
    }
}