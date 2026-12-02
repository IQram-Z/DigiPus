<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BacaBuku extends Model
{
    protected $table = 'baca_buku';

    protected $fillable = [
        'user_id',
        'anggota_id',
        'buku_id',
        'eksemplar_id',
        'status',
        'mulai_baca_at',
        'selesai_at',
    ];

    protected function casts(): array
    {
        return [
            'mulai_baca_at' => 'datetime',
            'selesai_at'    => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Buku::class);
    }

    public function eksemplar(): BelongsTo
    {
        return $this->belongsTo(EksemplarBuku::class, 'eksemplar_id');
    }
}