<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\{Anggota, BacaBuku, Booking, Denda, KoleksiBuku, Peminjaman};
use App\Support\Sirkulasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{Auth, Hash, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    private const JEDA_USERNAME_HARI = 7;

    /* =====================================================================
     *  Pengunjung, petugas, administrator  (halaman /profil)
     * ===================================================================== */
    public function show()
    {
        $u = Auth::user();
        if ($u->isAnggota()) {
            return redirect()->route('profile.index');
        }
        $layout = $u->isAdmin() ? 'layouts.admin' : ($u->isPetugas() ? 'layouts.staff' : 'layouts.app');
        return view('profile.staf', [
            'user'   => $u->load('anggota'),
            'layout' => $layout,
        ]);
    }

    public function update(Request $r)
    {
        $u = Auth::user();
        $data = $r->validate([
            'name'     => 'required|string|max:60',
            'password' => 'nullable|min:6|confirmed',
        ], [
            'name.required'      => 'Nama wajib diisi.',
            'password.min'       => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);
        if (! empty($data['password'])) {
            if (! $u->provider && ! Hash::check((string) $r->input('current_password'), $u->password)) {
                return back()->withErrors(['current_password' => 'Kata sandi saat ini salah.']);
            }
            $u->password = $data['password'];
        }
        $u->name = $data['name'];
        $u->save();
        return back()->with('toast', 'Profil diperbarui.');
    }

    public function koleksi(Request $request)
    {
        $user = Auth::user();
        $tab = $request->get('tab', 'wishlist'); // 'sudah_dibaca' | 'wishlist' | 'favorit'
        $wishlist = method_exists($user, 'bookmarks')
            ? $user->bookmarks()->with('kategori')->latest('koleksi_buku.created_at')->get()
            : collect();
        $favorit = method_exists($user, 'favorites')
            ? $user->favorites()->with('kategori')->latest('koleksi_buku.created_at')->get()
            : collect();
        $sudahDibaca = BacaBuku::with('buku.kategori')
            ->where('user_id', $user->id)
            ->where('status', 'selesai')
            ->latest('selesai_at')
            ->latest('id')
            ->get()
            ->pluck('buku')
            ->filter()
            ->values();

        return view('profile.koleksi', compact('user', 'tab', 'wishlist', 'favorit', 'sudahDibaca'));
    }

    /* =====================================================================
     *  Profil utama (/profil & /profile) + Anggota
     * ===================================================================== */
    public function index(Request $request): View
    {
        $authUser = Auth::user();
        if (! $authUser->isAnggota() && ($authUser->isAdmin() || $authUser->isPetugas())) {
            $layout = $authUser->isAdmin() ? 'layouts.admin' : 'layouts.staff';
            return view('profile.staf', [
                'user'   => $authUser->load('anggota'),
                'layout' => $layout,
            ]);
        }

        $tab = in_array($request->get('tab'), ['favorit', 'wishlist', 'selesai'], true)
            ? $request->get('tab')
            : 'favorit';

        $favorit = KoleksiBuku::with('buku.kategori')
            ->where('user_id', $authUser->id)
            ->where('tipe', 'favorit')
            ->latest()
            ->get()
            ->pluck('buku')
            ->filter()
            ->values();

        $wishlist = KoleksiBuku::with('buku.kategori')
            ->where('user_id', $authUser->id)
            ->where('tipe', 'wishlist')
            ->latest()
            ->get()
            ->pluck('buku')
            ->filter()
            ->values();

        $sudahDibaca = BacaBuku::with('buku.kategori')
            ->where('user_id', $authUser->id)
            ->where('status', 'selesai')
            ->latest('selesai_at')
            ->latest('id')
            ->get()
            ->pluck('buku')
            ->filter()
            ->values();

        $anggota = $authUser->anggota;
        $extra = [
            'tab'         => $tab,
            'favorit'     => $favorit,
            'wishlist'    => $wishlist,
            'sudahDibaca' => $sudahDibaca,
        ];

        $data = $anggota ? $this->base($extra) : array_merge([
            'user' => [
                'name'                => $authUser->username ?? $authUser->name,
                'full_name'           => $authUser->name,
                'email'               => $authUser->email,
                'member_id'           => '-',
                'no_telepon'          => '',
                'alamat'              => '',
                'status'              => 'Non-anggota',
                'tgl_daftar'          => '-',
                'bio'                 => (string) $authUser->bio,
                'avatar'              => method_exists($authUser, 'fotoUrl') ? $authUser->fotoUrl() : asset('images/default-avatar.png'),
                'social'              => (bool) $authUser->provider,
                'can_change_username' => false,
                'next_username_date'  => null,
                'days_remaining'      => 0,
            ],
            'stats' => [
                'dibaca'   => BacaBuku::where('user_id', $authUser->id)->where('status', 'sedang_dibaca')->count(),
                'dipinjam' => 0,
                'booking'  => 0,
            ],
        ], $extra);

        return view('profile.koleksi', $data);
    }

    private function anggota(): Anggota
    {
        $a = Auth::user()->anggota;
        abort_if(! $a, 403);
        return $a;
    }

    private static function tgl($d): string
    {
        return $d ? Carbon::parse($d)->translatedFormat('d M Y') : '—';
    }

    /** Data yang dipakai sidebar di SEMUA halaman profil anggota. */
    private function base(array $extra = []): array
    {
        $u = Auth::user();
        $a = $this->anggota();
        $bisaGanti = true;
        $tglBerikut = null;
        $sisa = 0;

        if ($u->username_updated_at) {
            $next = $u->username_updated_at->copy()->addDays(self::JEDA_USERNAME_HARI);
            if (now()->lt($next)) {
                $bisaGanti = false;
                $tglBerikut = $next->translatedFormat('d M Y');
                $sisa = max(1, (int) ceil(now()->diffInDays($next, false)));
            }
        }

        $user = [
            'name'                => $u->username,
            'full_name'           => $u->name,
            'email'               => $u->email,
            'member_id'           => $a->no_anggota,
            'no_telepon'          => (string) $a->no_telepon,
            'alamat'              => (string) $a->alamat,
            'status'              => $a->status_keanggotaan,
            'tgl_daftar'          => self::tgl($a->tgl_daftar),
            'bio'                 => (string) $u->bio,
            'avatar'              => $u->fotoUrl(),
            'social'              => (bool) $u->provider,
            'can_change_username' => $bisaGanti,
            'next_username_date'  => $tglBerikut,
            'days_remaining'      => $sisa,
        ];

        $stats = [
            'dibaca'   => BacaBuku::where('user_id', $u->id)->where('status', 'sedang_dibaca')->count(),
            'dipinjam' => Peminjaman::where('anggota_id', $a->id)->where('status_peminjaman', 'dipinjam')->count(),
            'booking'  => Booking::where('anggota_id', $a->id)->whereIn('status_booking', Sirkulasi::BOOKING_AKTIF)->count(),
        ];

        return array_merge(compact('user', 'stats'), $extra);
    }

    /** Sesi baca di tempat + booking/peminjaman/riwayat. */
    public function peminjaman()
    {
        $u = Auth::user();
        $a = $this->anggota();
        $baris = [];

        $jatuhTempo = fn ($tanggalTenggat, $tanggalDasar) => $tanggalTenggat
            ? self::tgl($tanggalTenggat)
            : ($tanggalDasar ? self::tgl(Carbon::parse($tanggalDasar)->addDays(7)) : self::tgl(now()->addDays(7)));

        $buat = fn ($buku, $pinjam, $tempo, string $status, $urut, array $aksi = []) => [
            'title'     => $buku->judul ?? 'Judul tidak tersedia',
            'author'    => $buku->penulis ?? '—',
            'cover_url' => method_exists($buku, 'coverUrl') ? $buku->coverUrl() : asset('images/book-placeholder.png'),
            'pinjam'    => self::tgl($pinjam),
            'tempo'     => $tempo,
            'status'    => $status,
            'urut'      => $urut ? Carbon::parse($urut)->timestamp : 0,
            'aksi'      => $aksi,
        ];

        $sesiBacaAktif = BacaBuku::with('buku', 'eksemplar')
            ->where('user_id', $u->id)
            ->where('status', 'sedang_dibaca')
            ->latest('mulai_baca_at')
            ->get();

        foreach ($sesiBacaAktif as $sb) {
            if (! $sb->buku) {
                continue;
            }
            $baris[] = $buat(
                $sb->buku,
                $sb->mulai_baca_at ?? $sb->created_at,
                'Baca di tempat',
                'dibaca',
                $sb->mulai_baca_at ?? $sb->created_at,
                [
                    'type'       => 'selesai_baca',
                    'session_id' => $sb->id,
                ]
            );
        }

        $aktif = Peminjaman::with('eksemplar.buku')
            ->where('anggota_id', $a->id)
            ->where('status_peminjaman', 'dipinjam')
            ->get();

        foreach ($aktif as $p) {
            $buku = optional($p->eksemplar)->buku;
            if (! $buku) {
                continue;
            }
            $telat = Sirkulasi::hariTerlambat($p) > 0;
            $baris[] = $buat(
                $buku,
                $p->tgl_pinjam,
                $jatuhTempo($p->tgl_tenggat, $p->tgl_pinjam),
                $telat ? 'terlambat' : 'dipinjam',
                $p->tgl_pinjam
            );
        }

        $booking = Booking::with('buku')
            ->where('anggota_id', $a->id)
            ->whereIn('status_booking', Sirkulasi::BOOKING_AKTIF)
            ->get();

        foreach ($booking as $b) {
            if (! $b->buku) {
                continue;
            }
            $baris[] = $buat(
                $b->buku,
                $b->tgl_booking,
                $jatuhTempo(null, $b->tgl_booking),
                'booking',
                $b->tgl_booking,
                [
                    'type'       => 'batal_booking',
                    'booking_id' => $b->id,
                ]
            );
        }

        $kembali = Peminjaman::with('eksemplar.buku')
            ->where('anggota_id', $a->id)
            ->where('status_peminjaman', 'dikembalikan')
            ->orderByDesc('tgl_pinjam')
            ->limit(30)
            ->get();

        foreach ($kembali as $p) {
            $buku = optional($p->eksemplar)->buku;
            if (! $buku) {
                continue;
            }
            $baris[] = $buat(
                $buku,
                $p->tgl_pinjam,
                $jatuhTempo($p->tgl_tenggat, $p->tgl_pinjam),
                'kembali',
                $p->tgl_pinjam
            );
        }

        $riwayat = collect($baris)->sortByDesc('urut')->values()->all();
        $ringkas = [
            'dibaca'  => $sesiBacaAktif->count(),
            'booking' => $booking->count() + $aktif->count(),
            'kembali' => Peminjaman::where('anggota_id', $a->id)->where('status_peminjaman', 'dikembalikan')->count(),
            'denda'   => (int) Sirkulasi::dendaBelumLunas($a),
        ];

        return view('profile.peminjaman', $this->base(compact('ringkas', 'riwayat')));
    }

    public function selesaiBaca(BacaBuku $bacaBuku): RedirectResponse
    {
        abort_unless((int) $bacaBuku->user_id === (int) Auth::id(), 403);

        if ($bacaBuku->status !== 'selesai') {
            $bacaBuku->update([
                'status'     => 'selesai',
                'selesai_at' => now(),
            ]);
            Sirkulasi::log(Auth::user(), "Selesai baca buku #{$bacaBuku->id} ({$bacaBuku->buku?->judul})");
        }

        return redirect()
            ->route('profile.index', ['tab' => 'selesai'])
            ->with('toast', 'Buku ditandai Selesai dan dipindahkan ke tab Sudah dibaca.');
    }

    public function kartu()
    {
        $a = $this->anggota();
        return view('profile.kartu', $this->base([
            'dibuat'  => self::tgl($a->tgl_daftar),
            'berlaku' => $a->berlaku_sampai ? self::tgl($a->berlaku_sampai) : null,
        ]));
    }

    public function edit()
    {
        return view('profile.edit', $this->base());
    }

    /** Simpan profil: username (jeda 7 hari), no. telepon, alamat, bio. Nama lengkap tidak diubah di sini (hanya via petugas). */
    public function simpan(Request $r)
    {
        $u = Auth::user();
        $a = $this->anggota();
        $r->merge(['username' => Str::lower(trim((string) $r->input('username')))]);
        $data = $r->validate([
            'username'   => ['required', 'string', 'min:3', 'max:30', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($u->id)],
            'no_telepon' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]+$/'],
            'alamat'     => 'nullable|string|max:400',
            'bio'        => 'nullable|string|max:400',
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.min'      => 'Username minimal 3 karakter.',
            'username.regex'    => 'Username hanya boleh huruf kecil, angka, titik, garis bawah, dan strip.',
            'username.unique'   => 'Username itu sudah dipakai.',
            'no_telepon.regex'  => 'No. telepon hanya boleh berisi angka, spasi, +, - dan tanda kurung.',
        ]);
        if ($data['username'] !== $u->username) {
            $next = $u->username_updated_at?->copy()->addDays(self::JEDA_USERNAME_HARI);
            if ($next && now()->lt($next)) {
                return back()->withInput()->withErrors(['username' => 'Username hanya dapat diganti setiap ' . self::JEDA_USERNAME_HARI
                    . ' hari sekali. Bisa diganti lagi pada ' . $next->translatedFormat('d M Y') . '.']);
            }
            $u->username = $data['username'];
            $u->username_updated_at = now();
        }
        $u->bio = $data['bio'] ?? null;
        $u->save();
        $a->update(['no_telepon' => $data['no_telepon'] ?? null, 'alamat' => $data['alamat'] ?? null]);
        Sirkulasi::log($u, 'Memperbarui profil');
        return redirect()->route('profile.peminjaman')->with('toast', 'Perubahan profil berhasil disimpan!');
    }

    /** Ganti kata sandi (akun Google/Apple boleh membuat kata sandi tanpa yang lama). */
    public function ubahPassword(Request $r)
    {
        $u = Auth::user();
        $rules = ['password' => 'required|min:6|confirmed'];
        if (! $u->provider) {
            $rules['current_password'] = 'required';
        }
        $r->validate($rules, [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required'         => 'Kata sandi baru wajib diisi.',
            'password.min'              => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed'        => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);
        if (! $u->provider && ! Hash::check((string) $r->input('current_password'), $u->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
        }
        $u->password = $r->input('password');
        $u->save();
        Sirkulasi::log($u, 'Mengganti kata sandi');
        return back()->with('toast', 'Kata sandi berhasil diperbarui!');
    }

    /** Unggah foto profil -> users.foto (path relatif di /public, dibaca User::fotoUrl()). */
    public function avatar(Request $r)
    {
        $r->validate(['avatar' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048'], [
            'avatar.image' => 'File harus berupa gambar.',
            'avatar.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'avatar.max'   => 'Ukuran foto maksimal 2 MB.',
        ]);
        $u = Auth::user();
        $path = $r->file('avatar')->store('avatars', 'public');
        if ($u->foto && str_starts_with($u->foto, 'storage/avatars/')) {
            Storage::disk('public')->delete(substr($u->foto, strlen('storage/')));
        }
        $u->foto = 'storage/' . $path;
        $u->save();
        if ($r->wantsJson()) {
            return response()->json(['ok' => true, 'url' => $u->fotoUrl()]);
        }
        return back()->with('toast', 'Foto profil berhasil diperbarui!');
    }

    /* ----------------------------- Denda ----------------------------- */
    private function dendaMilik(Denda $denda): Denda
    {
        $denda->loadMissing('peminjaman.eksemplar.buku', 'peminjaman.pengembalian');
        abort_unless($denda->peminjaman->anggota_id === $this->anggota()->id && $denda->status_pembayaran === 'belum_lunas', 404);
        return $denda;
    }

    public function dendaIndex()
    {
        $a = $this->anggota();
        $daftarDenda = Denda::with('peminjaman.eksemplar.buku', 'peminjaman.pengembalian')
            ->where('status_pembayaran', 'belum_lunas')
            ->whereHas('peminjaman', fn ($q) => $q->where('anggota_id', $a->id))
            ->orderBy('id')->get()
            ->map(function (Denda $d) {
                $buku = $d->peminjaman->eksemplar->buku;
                return [
                    'id'        => $d->id,
                    'title'     => $buku->judul,
                    'author'    => $buku->penulis,
                    'cover_url' => $buku->coverUrl(),
                    'pinjam'    => self::tgl($d->peminjaman->tgl_pinjam),
                    'kembali'   => self::tgl($d->peminjaman->pengembalian?->tgl_kembali),
                    'hari'      => $d->jumlah_hari_terlambat,
                    'tarif'     => $d->tarif_per_hari,
                    'total'     => $d->total_denda,
                    'pending'   => (bool) $d->bayar_diajukan_at,
                    'metode'    => $d->metode_bayar,
                ];
            })->all();
        return view('profile.denda', $this->base(compact('daftarDenda')));
    }

    public function bayarDenda(Request $r)
    {
        $data = $r->validate(['denda_id' => 'required|integer|exists:denda,id', 'metode' => 'required|in:qris,tunai']);
        $denda = $this->dendaMilik(Denda::findOrFail($data['denda_id']));
        if ($data['metode'] === 'tunai') {
            $this->ajukan($denda, 'tunai');
            return redirect()->route('profile.denda.index')
                ->with('toast', 'Silakan selesaikan pembayaran tunai di meja layanan DigiPus.');
        }
        return redirect()->route('profile.denda.qris', $denda);
    }

    public function qrisDenda(Denda $denda)
    {
        $denda = $this->dendaMilik($denda);
        $transaksi = [
            'id'    => $denda->id,
            'kode'  => 'DND-' . date('Y') . '-' . str_pad((string) $denda->id, 4, '0', STR_PAD_LEFT),
            'judul' => $denda->peminjaman->eksemplar->buku->judul,
            'total' => (int) $denda->total_denda,
        ];
        return view('profile.denda-qris', $this->base(compact('transaksi')));
    }

    public function selesaiDenda(Denda $denda)
    {
        $this->ajukan($this->dendaMilik($denda), 'qris');
        return redirect()->route('profile.denda.index')
            ->with('toast', 'Terima kasih! Pembayaran akan dicatat lunas setelah diverifikasi petugas.');
    }

    private function ajukan(Denda $denda, string $metode): void
    {
        $denda->update(['metode_bayar' => $metode, 'bayar_diajukan_at' => $denda->bayar_diajukan_at ?? now()]);
        Sirkulasi::log(Auth::user(), "Mengajukan pembayaran denda #{$denda->id} ($metode)");
    }

    public function toggleKoleksi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'buku_id' => ['required', 'integer', 'exists:buku,id'],
            'tipe'    => ['required', 'in:favorit,wishlist'],
        ]);
        $userId = Auth::id();
        $existing = KoleksiBuku::where('user_id', $userId)
            ->where('buku_id', $validated['buku_id'])
            ->where('tipe', $validated['tipe'])
            ->first();
        if ($existing) {
            $existing->delete();
            $message = 'Buku dihapus dari ' . ucfirst($validated['tipe']) . '.';
        } else {
            KoleksiBuku::create([
                'user_id' => $userId,
                'buku_id' => $validated['buku_id'],
                'tipe'    => $validated['tipe'],
            ]);
            $message = 'Buku ditambahkan ke ' . ucfirst($validated['tipe']) . '.';
        }
        return back()->with('success', $message);
    }
}