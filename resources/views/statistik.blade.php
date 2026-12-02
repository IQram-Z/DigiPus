@extends('layouts.app')
@section('title', 'Statistik')
@section('content')
@php
    $tabs = [
        'populer'    => ['label' => 'Terpopuler',             'judul' => 'Buku terpopuler',                  'data' => $bukuTerpopuler, 'mode' => 'pinjam', 'kosong' => 'Belum ada data buku.'],
        'peminjaman' => ['label' => 'Paling banyak dipinjam', 'judul' => 'Paling banyak dipinjam minggu ini', 'data' => $bukuPopuler,    'mode' => 'pinjam', 'kosong' => 'Belum ada peminjaman minggu ini.'],
        'rating'     => ['label' => 'Rating tertinggi',       'judul' => 'Rating tertinggi',                 'data' => $ratingTertinggi, 'mode' => 'rating', 'kosong' => 'Belum ada data rating.'],
    ];

    // Rentang minggu berjalan untuk konteks grafik
    $labelRentang = \Carbon\Carbon::parse($awalMinggu)->locale('id')->translatedFormat('j M')
        . ' – '
        . \Carbon\Carbon::parse($akhirMinggu)->locale('id')->translatedFormat('j M Y');

    // Data grafik
    $labelHari = $riwayatMingguan->pluck('label');
    $nilaiHari = $riwayatMingguan->pluck('jumlah');
    $maks      = max(1, (int) $nilaiHari->max());
    $idxTinggi = $nilaiHari->max() > 0 ? $nilaiHari->search($nilaiHari->max()) : -1;

    // Mencari file sampul yang sebenarnya di server, apa pun format isi kolom "sampul"
    $urlSampul = function ($sampul) {
        $sampul = trim((string) $sampul);
        if ($sampul === '') {
            return null;
        }
        // URL lengkap
        if (preg_match('#^https?://#i', $sampul)) {
            return $sampul;
        }
        $p    = preg_replace('#^/?(public/|storage/)#', '', ltrim($sampul, '/'));
        $nama = basename($p);

        // 1) Lokasi di folder public (symlink storage atau file langsung)
        $calon = [
            'storage/' . $p,
            $p,
            'images/' . $p,
            'img/' . $p,
            'uploads/' . $p,
            'storage/sampul/' . $nama,
            'sampul/' . $nama,
            'images/sampul/' . $nama,
            'img/sampul/' . $nama,
            'covers/' . $nama,
            'images/covers/' . $nama,
        ];
        foreach ($calon as $c) {
            if (is_file(public_path($c))) {
                return asset($c);
            }
        }

        // 2) File ada di storage/app/public tetapi symlink "storage:link" belum dibuat
        foreach ([$p, 'sampul/' . $nama] as $c) {
            $file = storage_path('app/public/' . $c);
            if (is_file($file) && filesize($file) < 1500000) {
                $mime = mime_content_type($file) ?: 'image/jpeg';
                return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($file));
            }
        }

        // 3) Tidak ketemu: coba tetap lewat storage (akan memicu kotak pengganti bila gagal)
        return asset('storage/' . $p);
    };

    // Kotak pengganti netral (tanpa judul) bila sampul tidak ada
    $ikonBuku = '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 19V5"/><path d="M9 7h6"/></svg>';
@endphp
<style>
    .st{--ink:#1E1566;--royal:#2D1F9E;--bar:#4F3AAE;--org:#F07F00;--pill:#ECEAF9;--mut:#8A88A6;--line:#ECEBF3;
        font-family:var(--font-sans, 'Inter', system-ui, sans-serif);background:#fff;min-height:100vh}
    .st *{box-sizing:border-box}
    .st h1,.st h2,.st h3,.st b,.st p{margin:0}
    .st-head{background:var(--royal);color:#fff;height:165px;border-bottom-left-radius:48px;padding:34px 44px 0}
    .st-head h1{font-family:var(--font-pop, 'Poppins', sans-serif);font-size:28px;font-weight:700;line-height:1.2;letter-spacing:-.01em}
    .st-head p{margin-top:8px;font-size:14px;font-weight:400;line-height:1.4;color:rgba(255,255,255,.88)}
    .st-wrap{padding:0 44px 44px;margin-top:-32px;position:relative}
    .st-card{background:#fff;border:1px solid var(--line);border-radius:20px;box-shadow:0 6px 24px rgba(30,21,102,.07)}
    .st-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:18px}
    .st-stat{padding:20px 24px}
    .st-stat small{display:block;font-size:13.5px;font-weight:500;color:var(--mut)}
    .st-stat b{display:block;margin-top:4px;font-family:var(--font-pop, 'Poppins', sans-serif);font-size:32px;font-weight:800;line-height:1.15;color:var(--ink)}
    .st-pills{display:flex;gap:10px;margin:22px 0 20px;overflow-x:auto;padding-bottom:2px}
    .st-pill{flex:none;white-space:nowrap;border:0;border-radius:999px;padding:10px 20px;font-family:var(--font-sans, 'Inter', sans-serif);font-size:13.5px;font-weight:600;background:var(--pill);color:var(--bar);cursor:pointer;transition:background .15s,color .15s}
    .st-pill:hover{filter:brightness(.97)}
    .st-pill.on{background:var(--ink);color:#fff}
    .st-grid{display:grid;grid-template-columns:1.05fr 1fr;gap:20px;align-items:start}
    .st-chart{padding:24px 26px 20px}
    .st-ch{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
    .st-ch h2{font-family:var(--font-pop, 'Poppins', sans-serif);font-size:18px;font-weight:700;color:var(--ink)}
    .st-sub{margin-top:3px;font-size:12.5px;color:var(--mut)}
    .st-trend{font-size:13.5px;font-weight:600;white-space:nowrap}
    .st-up{color:#10a56a}.st-down{color:#e5484d}
    .st-bars{display:flex;align-items:flex-end;justify-content:space-between;gap:8px;height:210px;margin-top:22px;padding-top:26px}
    .st-bars .st-bar{flex:1;max-width:42px;background:var(--bar);border-radius:8px 8px 0 0;position:relative;border:0;padding:0;cursor:pointer;transition:filter .15s,transform .15s}
    .st-bars .st-bar.hi{background:var(--org)}
    .st-bars .st-bar:hover{filter:brightness(1.12)}
    .st-bars .st-bar.sel{filter:brightness(.82)}
    .st-bars .st-bar.sel::after{content:attr(data-jumlah);position:absolute;top:-28px;left:50%;transform:translateX(-50%);
        background:var(--ink);color:#fff;padding:2px 8px;border-radius:6px;font-family:var(--font-pop, 'Poppins', sans-serif);font-size:12px;font-weight:700;white-space:nowrap}
    .st-lbl{display:flex;justify-content:space-between;gap:8px;margin-top:10px;font-size:13px;color:var(--mut)}
    .st-lbl i{flex:1;max-width:42px;text-align:center;font-style:normal}
    .st-info{margin-top:14px;padding:11px 14px;border-radius:12px;background:var(--pill);color:var(--ink);font-size:13px}
    .st-info b{font-family:var(--font-pop, 'Poppins', sans-serif)}
    .st-listcard{padding:24px 26px 8px}
    .st-listcard h3{margin-bottom:4px;font-family:var(--font-pop, 'Poppins', sans-serif);font-size:18px;font-weight:700;line-height:1.3;color:var(--ink)}
    .st-row{display:flex;align-items:center;gap:16px;padding:14px 8px;margin:0 -8px;border-bottom:1px solid var(--line)}
    .st-row:last-child{border-bottom:0}
    .st-no{width:18px;font-family:var(--font-pop, 'Poppins', sans-serif);font-size:18px;font-weight:700;color:#A9A7C3;text-align:center;flex:none}
    .st-no.first{color:var(--org)}
    .st-cov{width:52px;height:76px;border-radius:6px;flex:none;box-shadow:0 3px 10px rgba(0,0,0,.16);object-fit:cover;display:block;background:var(--pill)}
    .st-ph{display:none;width:52px;height:76px;border-radius:6px;flex:none;align-items:center;justify-content:center;background:var(--pill);color:var(--bar);box-shadow:0 3px 10px rgba(0,0,0,.1)}
    .st-ph.show{display:flex}
    .st-t{flex:1;min-width:0}
    .st-t b{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;font-family:var(--font-pop, 'Poppins', sans-serif);font-size:15px;font-weight:700;color:var(--ink);line-height:1.3}
    .st-t small{display:block;margin-top:3px;font-size:13px;color:#7b7a93;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .st-n{font-family:var(--font-pop, 'Poppins', sans-serif);font-size:13.5px;font-weight:700;color:var(--bar);white-space:nowrap;text-align:right}
    .st-empty{padding:28px 0;text-align:center;font-size:13.5px;color:var(--mut)}
    .st-klik{cursor:pointer;border-radius:12px;transition:background .15s}
    .st-klik:hover{background:#faf9ff}
    .st-klik:focus-visible{outline:2px solid var(--bar);outline-offset:2px}
    /* Jendela deskripsi buku */
    .st-modal{position:fixed;inset:0;z-index:80;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(20,12,70,.52)}
    .st-modal[hidden]{display:none}
    .st-box{position:relative;width:100%;max-width:560px;max-height:86vh;overflow-y:auto;background:#fff;border-radius:22px;padding:26px;box-shadow:0 20px 50px rgba(0,0,0,.25)}
    .st-x{position:absolute;top:14px;right:16px;width:34px;height:34px;border:0;border-radius:50%;background:var(--pill);color:var(--bar);font-size:20px;line-height:1;cursor:pointer}
    .st-md{display:flex;gap:20px;align-items:flex-start}
    .st-md .st-cov,.st-md .st-ph{width:92px;height:134px}
    .st-md h4{margin:0;font-family:var(--font-pop, 'Poppins', sans-serif);font-size:20px;font-weight:700;line-height:1.3;color:var(--ink);padding-right:32px}
    .st-md .pen{margin-top:4px;font-size:14px;color:#7b7a93}
    .st-chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
    .st-chips span{padding:5px 12px;border-radius:999px;background:var(--pill);color:var(--bar);font-size:12.5px;font-weight:600}
    .st-desk-t{margin:20px 0 6px!important;font-family:var(--font-pop, 'Poppins', sans-serif);font-size:14px;font-weight:700;color:var(--ink)}
    .st-desk{font-size:14px;line-height:1.65;color:#444;white-space:pre-line}
    @media (max-width:600px){.st-md{flex-direction:column}.st-box{padding:20px}}
    /* Layar tablet / HP: tumpuk ke bawah */
    @media (max-width:1023px){
        .st-head{height:148px;padding:28px 20px 0;border-bottom-left-radius:36px}
        .st-head h1{font-size:24px}
        .st-wrap{padding:0 16px 32px;margin-top:-28px}
        .st-stats{gap:10px}
        .st-stat{padding:14px}
        .st-stat b{font-size:24px}
        .st-grid{grid-template-columns:1fr}
        .st-chart{padding:18px 18px 16px}
        .st-bars{height:175px;padding-top:24px}
        .st-t b{font-size:14px}
        .st-n{font-size:12.5px}
    }
</style>
<div class="st">
    {{-- HEADER --}}
    <div class="st-head">
        <h1>Statistik</h1>
        <p>Pantau pinjaman, pembaca &amp; rating</p>
    </div>
    <div class="st-wrap">
        {{-- KARTU RINGKASAN --}}
        <div class="st-stats">
            <div class="st-card st-stat"><small>Dipinjam</small><b>{{ $totalPeminjaman }}</b></div>
            <div class="st-card st-stat"><small>Pembaca</small><b>{{ $totalPembaca }}</b></div>
            <div class="st-card st-stat"><small>Rating rata²</small><b>{{ number_format($ratingRataRata, 1) }}</b></div>
        </div>
        {{-- TAB --}}
        <div class="st-pills">
            @foreach ($tabs as $key => $tab)
                <button type="button" data-tab="{{ $key }}" class="st-pill {{ $loop->first ? 'on' : '' }}">{{ $tab['label'] }}</button>
            @endforeach
        </div>
        <div class="st-grid">
            {{-- GRAFIK --}}
            <div class="st-card st-chart">
                <div class="st-ch">
                    <div>
                        <h2>Peminjaman minggu ini</h2>
                        <p class="st-sub">{{ $labelRentang }}</p>
                    </div>
                    @if (!is_null($tren))
                        <span class="st-trend {{ $tren >= 0 ? 'st-up' : 'st-down' }}">
                            {{ $tren >= 0 ? '↗ +' : '↘ ' }}{{ $tren }}%
                        </span>
                    @endif
                </div>
                <div class="st-bars">
                    @foreach ($riwayatMingguan->values() as $i => $hari)
                        <button type="button"
                                class="st-bar {{ $i === $idxTinggi ? 'hi' : '' }}"
                                style="height:{{ max(4, round($hari['jumlah'] / $maks * 100)) }}%"
                                data-jumlah="{{ $hari['jumlah'] }}"
                                data-tanggal="{{ $hari['tanggal'] }}"
                                aria-label="{{ $hari['tanggal'] }}: {{ $hari['jumlah'] }} buku dipinjam"></button>
                    @endforeach
                </div>
                <div class="st-lbl">
                    @foreach ($labelHari as $label)
                        <i>{{ $label }}</i>
                    @endforeach
                </div>
                <p id="st-info" class="st-info">Klik salah satu batang untuk melihat jumlah buku yang dipinjam.</p>
            </div>
            {{-- DAFTAR BUKU --}}
            <div class="st-card st-listcard">
                <h3 id="judul-daftar">{{ $tabs['populer']['judul'] }}</h3>
                @foreach ($tabs as $key => $tab)
                    <div id="tab-{{ $key }}" class="tab-content" data-judul="{{ $tab['judul'] }}" @if(!$loop->first) hidden @endif>
                        @forelse ($tab['data'] as $index => $buku)
                            @php $gambar = $urlSampul($buku->sampul); @endphp
                            <div class="st-row st-klik" tabindex="0" role="button"
                                 data-judul="{{ $buku->judul }}"
                                 data-penulis="{{ $buku->penulis }}"
                                 data-rating="{{ number_format((float) ($buku->rating ?? 0), 1) }}"
                                 data-pinjam="{{ $buku->total_pinjam ?? '' }}"
                                 data-deskripsi="{{ $buku->deskripsi ?? '' }}">
                                <span class="st-no {{ $index === 0 ? 'first' : '' }}">{{ $index + 1 }}</span>
                                @if ($gambar)
                                    <img class="st-cov" src="{{ $gambar }}" alt="{{ $buku->judul }}" loading="lazy"
                                         onerror="this.style.display='none';this.nextElementSibling.classList.add('show')">
                                    <div class="st-ph">{!! $ikonBuku !!}</div>
                                @else
                                    <div class="st-ph show">{!! $ikonBuku !!}</div>
                                @endif
                                <div class="st-t">
                                    <b>{{ $buku->judul }}</b>
                                    <small>{{ $buku->penulis }}</small>
                                </div>
                                <span class="st-n">
                                    @if ($tab['mode'] === 'pinjam')
                                        {{ $buku->total_pinjam }}x dipinjam
                                    @else
                                        <span style="color:var(--org)">★</span> {{ number_format((float) ($buku->rating ?? 0), 1) }}
                                    @endif
                                </span>
                            </div>
                        @empty
                            <p class="st-empty">{{ $tab['kosong'] }}</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    {{-- JENDELA DESKRIPSI BUKU --}}
    <div id="st-modal" class="st-modal" hidden>
        <div class="st-box" role="dialog" aria-modal="true">
            <button type="button" class="st-x" id="st-tutup" aria-label="Tutup">×</button>
            <div class="st-md">
                <img id="md-cover" class="st-cov" src="" alt="" style="display:none">
                <div id="md-ph" class="st-ph">{!! $ikonBuku !!}</div>
                <div>
                    <h4 id="md-judul"></h4>
                    <p class="pen" id="md-penulis"></p>
                    <div class="st-chips">
                        <span id="md-rating"></span>
                        <span id="md-pinjam"></span>
                    </div>
                </div>
            </div>
            <h5 class="st-desk-t">Deskripsi</h5>
            <p id="md-desk" class="st-desk"></p>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
    // Pergantian tab daftar buku
    document.querySelectorAll('.st-pill').forEach(tombol => {
        tombol.addEventListener('click', () => {
            document.querySelectorAll('.st-pill').forEach(el => el.classList.remove('on'));
            document.querySelectorAll('.tab-content').forEach(el => el.hidden = true);
            const panel = document.getElementById('tab-' + tombol.dataset.tab);
            panel.hidden = false;
            tombol.classList.add('on');
            document.getElementById('judul-daftar').textContent = panel.dataset.judul;
        });
    });

    // Klik batang grafik: tampilkan jumlah buku pada hari tersebut
    const info = document.getElementById('st-info');
    document.querySelectorAll('.st-bar').forEach(bar => {
        bar.addEventListener('click', () => {
            document.querySelectorAll('.st-bar').forEach(el => el.classList.remove('sel'));
            bar.classList.add('sel');
            info.textContent = '';
            const tgl = document.createElement('b');
            tgl.textContent = bar.dataset.tanggal;
            info.append(tgl, ' · ' + bar.dataset.jumlah + ' buku dipinjam');
        });
    });

    // Klik buku: tampilkan deskripsi
    const modal = document.getElementById('st-modal');
    function bukaBuku(baris) {
        const d = baris.dataset;
        const gambar = baris.querySelector('img.st-cov');
        const tampilGambar = gambar && gambar.style.display !== 'none';
        const cover = document.getElementById('md-cover');
        cover.style.display = tampilGambar ? 'block' : 'none';
        if (tampilGambar) cover.src = gambar.src;
        document.getElementById('md-ph').style.display = tampilGambar ? 'none' : 'flex';
        document.getElementById('md-judul').textContent = d.judul;
        document.getElementById('md-penulis').textContent = d.penulis || '';
        document.getElementById('md-rating').textContent = '★ ' + d.rating;
        const pinjam = document.getElementById('md-pinjam');
        pinjam.style.display = d.pinjam ? '' : 'none';
        pinjam.textContent = d.pinjam + 'x dipinjam';
        document.getElementById('md-desk').textContent =
            d.deskripsi && d.deskripsi.trim() !== '' ? d.deskripsi : 'Belum ada deskripsi untuk buku ini.';
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
    }
    function tutupBuku() {
        modal.hidden = true;
        document.body.style.overflow = '';
    }
    document.querySelectorAll('.st-klik').forEach(baris => {
        baris.addEventListener('click', () => bukaBuku(baris));
        baris.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); bukaBuku(baris); }
        });
    });
    document.getElementById('st-tutup').addEventListener('click', tutupBuku);
    modal.addEventListener('click', e => { if (e.target === modal) tutupBuku(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !modal.hidden) tutupBuku(); });
</script>
@endpush