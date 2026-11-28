<?php
 
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
 
/**
 * Fitur baru: Favorit & Bookmark (koleksi_buku) dan Ulasan + rating pengguna (ulasan).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('koleksi_buku', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('buku_id')->constrained('buku')->cascadeOnDelete();
            $t->string('tipe', 10);                       // favorit | bookmark
            $t->timestamps();
            $t->unique(['user_id', 'buku_id', 'tipe']);
        });
 
        Schema::create('ulasan', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('buku_id')->constrained('buku')->cascadeOnDelete();
            $t->unsignedTinyInteger('rating');            // 1..5
            $t->text('komentar')->nullable();
            $t->string('foto')->nullable();               // path relatif, mis. storage/ulasan/xxx.jpg
            $t->timestamps();
            $t->unique(['user_id', 'buku_id']);           // 1 pengguna = 1 ulasan per buku (bisa diedit)
        });
 
        // data contoh lama punya rating 5.5 (di atas skala 5) -> rapikan
        DB::table('buku')->where('rating', '>', 5)->update(['rating' => 5.0]);
    }
 
    public function down(): void
    {
        Schema::dropIfExists('ulasan');
        Schema::dropIfExists('koleksi_buku');
    }
};
