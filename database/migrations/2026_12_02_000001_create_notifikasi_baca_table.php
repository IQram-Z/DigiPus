<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi_baca', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('notif_key', 120);
            $table->timestamp('dibaca_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'notif_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi_baca');
    }
};