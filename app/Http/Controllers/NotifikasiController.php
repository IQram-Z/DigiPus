<?php

namespace App\Http\Controllers;

use App\Models\{BacaBuku, Booking, Buku, Denda, NotifikasiBaca, Peminjaman, PengaturanPerpustakaan};
use App\Support\Sirkulasi;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public static function daftarUntukUser($user): array
    {
        $items = [];
        $today = Carbon::today();
        $anggota = $user->anggota;

        $tarifPerHari = (int) (optional(PengaturanPerpustakaan::cfg())->tarif_denda_per_hari ?? 1000);
        if ($tarifPerHari <= 0) {
            $tarifPerHari = 1000;
        }

        if ($anggota) {
            $peminjamanAktif = Peminjaman::with('eksemplar.buku')
                ->where('anggota_id', $anggota->id)
                ->where('status_peminjaman', 'dipinjam')
                ->orderBy('tgl_tenggat')
                ->get();

            foreach ($peminjamanAktif as $p) {
                $judul = optional($p->eksemplar?->buku)->judul ?? 'Buku pinjaman';
                $tenggat = $p->tgl_tenggat ? Carbon::parse($p->tgl_tenggat)->startOfDay() : null;
                $hariTelat = (int) Sirkulasi::hariTerlambat($p);

                if ($hariTelat > 0) {
                    $estimasiDenda = $hariTelat * $tarifPerHari;
                    $items[] = [
                        'key'      => 'pinjam_telat_' . $p->id . '_' . $hariTelat,
                        'kategori' => 'denda',
                        'label'    => 'Terlambat',
                        'tone'     => 'danger',
                        'judul'    => 'Pengembalian terlambat: ' . $judul,
                        'pesan'    => "Terlambat {$hariTelat} hari. Estimasi denda berjalan Rp " . number_format($estimasiDenda, 0, ',', '.') . '.',
                        'waktu'    => $tenggat ? 'Tenggat ' . $tenggat->translatedFormat('d M Y') : 'Aktif',
                        'sort'     => $today->timestamp + 50000,
                        'url'      => route('profile.denda.index'),
                        'cta'      => 'Cek denda',
                    ];
                } elseif ($tenggat) {
                    $sisaHari = $today->diffInDays($tenggat, false);
                    if ($sisaHari <= 3) {
                        $teksWaktu = $sisaHari <= 0
                            ? 'Jatuh tempo hari ini (' . $tenggat->translatedFormat('d M Y') . ')'
                            : "Sisa {$sisaHari} hari lagi (tenggat " . $tenggat->translatedFormat('d M Y') . ')';

                        $items[] = [
                            'key'      => 'pinjam_tempo_' . $p->id . '_' . $tenggat->toDateString(),
                            'kategori' => 'pengingat',
                            'label'    => 'Sisa Waktu',
                            'tone'     => 'amber',
                            'judul'    => 'Pengingat jatuh tempo: ' . $judul,
                            'pesan'    => $teksWaktu . '. Pastikan buku dikembalikan tepat waktu.',
                            'waktu'    => $tenggat->translatedFormat('d M Y'),
                            'sort'     => $today->timestamp + 20000,
                            'url'      => route('profile.peminjaman'),
                            'cta'      => 'Lihat peminjaman',
                        ];
                    }
                }
            }

            $dendaAktif = Denda::with('peminjaman.eksemplar.buku')
                ->where('status_pembayaran', 'belum_lunas')
                ->whereHas('peminjaman', fn ($q) => $q->where('anggota_id', $anggota->id))
                ->orderByDesc('id')
                ->get();

            foreach ($dendaAktif as $d) {
                $judul = optional($d->peminjaman?->eksemplar?->buku)->judul ?? 'Transaksi peminjaman';
                $menungguVerif = (bool) $d->bayar_diajukan_at;

                $items[] = [
                    'key'      => 'denda_' . $d->id . '_' . ($menungguVerif ? 'pending' : 'open'),
                    'kategori' => 'denda',
                    'label'    => $menungguVerif ? 'Menunggu Verifikasi' : 'Denda',
                    'tone'     => $menungguVerif ? 'navy' : 'danger',
                    'judul'    => $menungguVerif
                        ? 'Pembayaran denda diajukan: ' . $judul
                        : 'Denda belum lunas: Rp ' . number_format((int) $d->total_denda, 0, ',', '.'),
                    'pesan'    => $menungguVerif
                        ? 'Pengajuan pembayaran (' . strtoupper((string) $d->metode_bayar) . ') sebesar Rp ' . number_format((int) $d->total_denda, 0, ',', '.') . ' sedang diverifikasi petugas.'
                        : "Buku \"{$judul}\" memiliki denda keterlambatan {$d->jumlah_hari_terlambat} hari sebesar Rp " . number_format((int) $d->total_denda, 0, ',', '.') . '.',
                    'waktu'    => $d->updated_at ? $d->updated_at->translatedFormat('d M Y') : 'Terbaru',
                    'sort'     => $d->updated_at ? $d->updated_at->timestamp : $today->timestamp,
                    'url'      => route('profile.denda.index'),
                    'cta'      => 'Kelola denda',
                ];
            }

            $bookings = Booking::with('buku')
                ->where('anggota_id', $anggota->id)
                ->whereIn('status_booking', array_merge(Sirkulasi::BOOKING_AKTIF, ['dibatalkan']))
                ->orderByDesc('id')
                ->limit(10)
                ->get();

            foreach ($bookings as $b) {
                if (! $b->buku) {
                    continue;
                }
                $status = (string) $b->status_booking;
                $tone = $status === 'disiapkan' ? 'success' : ($status === 'dibatalkan' ? 'danger' : 'amber');
                $label = $status === 'disiapkan' ? 'Siap Diambil' : ($status === 'dibatalkan' ? 'Booking Dibatalkan' : 'Booking');
                $pesan = match ($status) {
                    'disiapkan'  => 'Buku "' . $b->buku->judul . '" sudah disiapkan petugas. Silakan ambil di meja layanan.',
                    'dibatalkan' => 'Booking untuk buku "' . $b->buku->judul . '" telah dibatalkan.',
                    default      => 'Booking buku "' . $b->buku->judul . '" sedang dalam antrean/proses petugas.',
                };

                $items[] = [
                    'key'      => 'booking_' . $b->id . '_' . $status,
                    'kategori' => 'booking',
                    'label'    => $label,
                    'tone'     => $tone,
                    'judul'    => $label . ': ' . $b->buku->judul,
                    'pesan'    => $pesan,
                    'waktu'    => $b->updated_at ? $b->updated_at->translatedFormat('d M Y') : 'Terbaru',
                    'sort'     => $b->updated_at ? $b->updated_at->timestamp : 0,
                    'url'      => route('profile.peminjaman'),
                    'cta'      => 'Cek booking',
                ];
            }
        }

        $sesiAktif = BacaBuku::with('buku')
            ->where('user_id', $user->id)
            ->where('status', 'sedang_dibaca')
            ->orderByDesc('mulai_baca_at')
            ->get();

        foreach ($sesiAktif as $sb) {
            if (! $sb->buku) {
                continue;
            }
            $mulai = $sb->mulai_baca_at ?? $sb->created_at;
            $items[] = [
                'key'      => 'baca_aktif_' . $sb->id,
                'kategori' => 'pengingat',
                'label'    => 'Sesi Baca',
                'tone'     => 'navy',
                'judul'    => 'Sesi baca di tempat sedang berjalan',
                'pesan'    => 'Kamu sedang membaca "' . $sb->buku->judul . '". Klik Selesai di riwayat peminjaman jika sudah rampung membaca.',
                'waktu'    => $mulai ? Carbon::parse($mulai)->translatedFormat('d M Y') : 'Aktif',
                'sort'     => $mulai ? Carbon::parse($mulai)->timestamp : 0,
                'url'      => route('profile.peminjaman'),
                'cta'      => 'Buka sesi baca',
            ];
        }

        $bukuBaru = Buku::with('kategori')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        foreach ($bukuBaru as $buku) {
            $tglMasuk = $buku->created_at ?? null;
            $items[] = [
                'key'      => 'buku_baru_' . $buku->id,
                'kategori' => 'koleksi',
                'label'    => 'Buku Baru',
                'tone'     => 'amber',
                'judul'    => 'Koleksi baru ditambahkan: ' . $buku->judul,
                'pesan'    => 'Karya ' . ($buku->penulis ?: 'penulis') . ($buku->kategori?->nama ? ' (' . $buku->kategori->nama . ')' : '') . ' kini tersedia di koleksi DigiPus.',
                'waktu'    => $tglMasuk ? Carbon::parse($tglMasuk)->translatedFormat('d M Y') : 'Baru',
                'sort'     => $tglMasuk ? Carbon::parse($tglMasuk)->timestamp : (int) $buku->id,
                'url'      => route('buku.show', $buku),
                'cta'      => 'Lihat buku',
            ];
        }

        $dibacaKeys = NotifikasiBaca::where('user_id', $user->id)
            ->whereNotNull('dibaca_at')
            ->pluck('notif_key')
            ->flip();

        foreach ($items as &$item) {
            $item['sudah_dibaca'] = $dibacaKeys->has($item['key']);
        }
        unset($item);

        usort($items, fn ($a, $b) => ($b['sort'] <=> $a['sort']));

        return $items;
    }

    public function index(Request $request): View
    {
        $user = Auth::user();
        $filter = in_array($request->query('filter'), ['semua', 'belum', 'pengingat', 'denda', 'booking', 'koleksi'], true)
            ? $request->query('filter')
            : 'semua';

        $semuaNotif = self::daftarUntukUser($user);
        $belumDibacaCount = collect($semuaNotif)->where('sudah_dibaca', false)->count();

        $notifications = match ($filter) {
            'belum'     => array_values(array_filter($semuaNotif, fn ($n) => ! $n['sudah_dibaca'])),
            'pengingat' => array_values(array_filter($semuaNotif, fn ($n) => $n['kategori'] === 'pengingat')),
            'denda'     => array_values(array_filter($semuaNotif, fn ($n) => $n['kategori'] === 'denda')),
            'booking'   => array_values(array_filter($semuaNotif, fn ($n) => $n['kategori'] === 'booking')),
            'koleksi'   => array_values(array_filter($semuaNotif, fn ($n) => $n['kategori'] === 'koleksi')),
            default     => $semuaNotif,
        };

        $counts = [
            'semua'     => count($semuaNotif),
            'belum'     => $belumDibacaCount,
            'pengingat' => count(array_filter($semuaNotif, fn ($n) => $n['kategori'] === 'pengingat')),
            'denda'     => count(array_filter($semuaNotif, fn ($n) => $n['kategori'] === 'denda')),
            'booking'   => count(array_filter($semuaNotif, fn ($n) => $n['kategori'] === 'booking')),
            'koleksi'   => count(array_filter($semuaNotif, fn ($n) => $n['kategori'] === 'koleksi')),
        ];

        return view('notifikasi.index', compact('notifications', 'filter', 'counts'));
    }

    public function tandaiDibaca(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'key' => ['required', 'string', 'max:120'],
        ]);

        NotifikasiBaca::updateOrCreate(
            [
                'user_id'   => Auth::id(),
                'notif_key' => $data['key'],
            ],
            [
                'dibaca_at' => now(),
            ]
        );

        return back()->with('toast', 'Notifikasi ditandai sudah dibaca.');
    }

    public function tandaiSemuaDibaca(): RedirectResponse
    {
        $user = Auth::user();
        $keys = collect(self::daftarUntukUser($user))->pluck('key')->unique()->values();
        $now = now();

        foreach ($keys as $key) {
            NotifikasiBaca::updateOrCreate(
                [
                    'user_id'   => $user->id,
                    'notif_key' => $key,
                ],
                [
                    'dibaca_at' => $now,
                ]
            );
        }

        return back()->with('toast', 'Semua notifikasi ditandai sudah dibaca.');
    }
}