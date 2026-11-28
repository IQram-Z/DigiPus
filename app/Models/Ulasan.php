<?php
 
namespace App\Models;
 
use Illuminate\Database\Eloquent\Model;
 
class Ulasan extends Model
{
    protected $table = 'ulasan';
    protected $guarded = [];
 
    public function user() { return $this->belongsTo(User::class); }
    public function buku() { return $this->belongsTo(Buku::class); }
 
    public function fotoUrl(): ?string { return $this->foto ? asset($this->foto) : null; }
}
