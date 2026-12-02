<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baca_buku', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('anggota_id')->nullable()->constrained('anggota')->nullOnDelete();
            $table->foreignId('buku_id')->constrained('buku')->cascadeOnDelete();
            $table->foreignId('eksemplar_id')->nullable()->constrained('eksemplar_buku')->nullOnDelete();
            $table->string('status', 20)->default('sedang_dibaca'); // sedang_dibaca | selesai
            $table->timestamp('mulai_baca_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index(['anggota_id', 'status']);
            $table->index(['buku_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('baca_buku');
    }
};