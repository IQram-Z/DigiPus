<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('koleksi_buku') && !Schema::hasColumn('koleksi_buku', 'tipe')) {
            Schema::table('koleksi_buku', function (Blueprint $table) {
                // Nilai yang disarankan: 'favorit' atau 'wishlist'
                $table->string('tipe', 30)->default('favorit')->after('buku_id');
                $table->index(['user_id', 'tipe']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('koleksi_buku') && Schema::hasColumn('koleksi_buku', 'tipe')) {
            Schema::table('koleksi_buku', function (Blueprint $table) {
                $table->dropIndex(['user_id', 'tipe']);
                $table->dropColumn('tipe');
            });
        }
    }
};