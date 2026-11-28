<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom untuk halaman profil anggota (hasil penggabungan digipus_2).
 *  - users.bio, users.username_updated_at (jeda ganti username 7 hari)
 *  - anggota.no_telepon, anggota.alamat
 *  - denda.metode_bayar, denda.bayar_diajukan_at (anggota mengajukan pembayaran, petugas memverifikasi)
 * Foto profil memakai kolom users.foto yang sudah ada (bukan "avatar").
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->text('bio')->nullable()->after('foto');
            $t->timestamp('username_updated_at')->nullable()->after('bio');
        });

        Schema::table('anggota', function (Blueprint $t) {
            $t->string('no_telepon', 20)->nullable()->after('foto');
            $t->text('alamat')->nullable()->after('no_telepon');
        });

        Schema::table('denda', function (Blueprint $t) {
            $t->string('metode_bayar', 20)->nullable()->after('status_pembayaran');   // qris | tunai
            $t->timestamp('bayar_diajukan_at')->nullable()->after('metode_bayar');
        });
    }

    public function down(): void
    {
        Schema::table('denda', fn (Blueprint $t) => $t->dropColumn(['metode_bayar', 'bayar_diajukan_at']));
        Schema::table('anggota', fn (Blueprint $t) => $t->dropColumn(['no_telepon', 'alamat']));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['bio', 'username_updated_at']));
    }
};
