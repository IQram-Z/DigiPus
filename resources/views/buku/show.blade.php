@extends('layouts.app')
@section('title', $buku->judul ?? 'Detail Buku')
@section('content')
@php
    $coverSrc = method_exists($buku, 'coverUrl')
        ? $buku->coverUrl()
        : ($buku->cover_url ?? asset('images/book-placeholder.png'));
    $ratingAngka = round((float) ($avgRating ?? ($buku->rating ?? 0)), 1);
    $sinopsis = $buku->sinopsis ?? $buku->deskripsi ?? 'Belum ada sinopsis atau deskripsi untuk buku ini.';
    $penerbit = $buku->penerbit ?? '-';
    $tahun    = $buku->tahun_terbit ?? $buku->tahun ?? '-';
    $bahasa   = $buku->bahasa ?? 'Indonesia';
    $isbn     = $buku->isbn ?? '-';
    $lokasi   = $buku->lokasi ?? $buku->rak ?? ($buku->lokasi_rak ? 'Rak ' . $buku->lokasi_rak : '-');
    $halaman  = $buku->jumlah_halaman ?? $buku->halaman ?? '-';
    $totalEks = (int) ($buku->total ?? $buku->stok ?? $buku->jumlah_eksemplar ?? 0);
    $tersediaEks = (int) ($buku->available ?? $buku->stok_tersedia ?? $totalEks);
    $jumlahUlasan = $reviews->count();
    $kategoriList = collect();
    if ($buku->relationLoaded('kategori') && $buku->kategori) {
        $kategoriList->push($buku->kategori->nama_kategori ?? $buku->kategori->nama ?? 'Umum');
    }
    if (method_exists($buku, 'tagList')) {
        foreach ((array) $buku->tagList() as $t) {
            if ($t && ! $kategoriList->contains($t)) {
                $kategoriList->push($t);
            }
        }
    }
    if ($kategoriList->isEmpty()) {
        $kategoriList->push('Umum');
    }
    $resolveFotoUrl = function (?string $foto): ?string {
        if (! $foto) {
            return null;
        }
        if (str_starts_with($foto, 'http://') || str_starts_with($foto, 'https://')) {
            return $foto;
        }
        $clean = ltrim(preg_replace('#^storage/#', '', $foto), '/');
        return $clean !== '' ? asset('storage/' . $clean) : null;
    };

    $previousUrl = url()->previous();
    $currentUrl = url()->current();
    $fallbackBackUrl = route('dashboard');
    $safeBackUrl = ($previousUrl && $previousUrl !== $currentUrl && str_starts_with($previousUrl, url('/')) && ! str_contains(parse_url($previousUrl, PHP_URL_PATH) ?? '', '/buku/'))
        ? $previousUrl
        : $fallbackBackUrl;
@endphp
<style>
    /* =====================================================================
     * [BISA DIUBAH] Variabel warna utama & garis
     * ===================================================================== */
    .bd-page {
        --bg-left: #2d1f9e;        /* Warna blok biru/ungu bagian kiri */
        --bg-right: #160c6b;       /* Warna blok biru/ungu gelap bagian kanan */
        --right-width: 34%;        /* Lebar blok kanan di desktop */
        --banner-height: 365px;    /* Tinggi total background 2 warna (melewati tombol Booking/Favorit/Wishlist) */
        --banner-radius: 44px;     /* Lengkungan pojok kiri bawah background */
        --ink: #1a1464;
        --org: #f07f00;
        --line: #ececf4;
        --muted: #6c6a86;
        background: #ffffff;
        min-height: 100vh;
        font-family: 'Inter', sans-serif;
    }
    /* =====================================================================
     * [BISA DIUBAH] Background 2 warna memanjang ke bawah sampai melewati tombol
     * ===================================================================== */
    .bd-hero-bg {
        position: relative;
        height: var(--banner-height);
        background: var(--bg-left);
        border-bottom-left-radius: var(--banner-radius);
        overflow: hidden;
    }
    .bd-hero-bg::after {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        bottom: 0;
        width: var(--right-width);
        background: var(--bg-right);
    }
    .bd-main {
        position: relative;
        z-index: 2;
        max-width: 1120px;
        margin: calc(-1 * var(--banner-height) + 22px) auto 0;
        padding: 0 42px 64px;
        display: grid;
        grid-template-columns: 235px 1fr;
        gap: 38px;
        align-items: start;
    }
    /* =====================================================================
     * [BISA DIUBAH] Link kembali "‹ Kembali" (bold & ukuran font)
     * ===================================================================== */
    .bd-back {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        color: rgba(255, 255, 255, 0.96);
        font-size: 15px;
        font-weight: 700;
        text-decoration: none;
        margin-bottom: 18px;
    }
    .bd-back:hover {
        color: #ffffff;
        text-decoration: underline;
    }
    /* =====================================================================
     * [BISA DIUBAH] Ukuran & bayangan cover buku di kolom kiri
     * ===================================================================== */
    .bd-cover-wrap {
        width: 100%;
        aspect-ratio: 2 / 3;
        border-radius: 14px;
        overflow: hidden;
        background: #eceaf9;
        box-shadow: 0 10px 22px rgba(15, 10, 58, 0.16);
    }
    .bd-cover-wrap img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .bd-info-card {
        margin-top: 26px;
    }
    .bd-info-card h3 {
        font-family: 'Poppins', 'Inter', sans-serif;
        font-size: 15px;
        font-weight: 700;
        color: var(--ink);
        margin: 0 0 12px;
    }
    .bd-info-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 11px 0;
        border-bottom: 1px solid var(--line);
        font-size: 13px;
        gap: 12px;
    }
    .bd-info-row:last-child {
        border-bottom: 0;
    }
    .bd-info-row span {
        color: var(--muted);
    }
    .bd-info-row strong {
        color: var(--ink);
        font-weight: 600;
        text-align: right;
    }
    .bd-top-meta {
        color: #ffffff;
        padding-top: 34px;
    }
    .bd-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 12px;
    }
    .bd-chip {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 999px;
        background: #ffffff;
        color: var(--ink);
        font-size: 11.5px;
        font-weight: 600;
    }
    .bd-title {
        font-family: 'Poppins', 'Inter', sans-serif;
        font-size: 34px;
        font-weight: 700;
        line-height: 1.15;
        margin: 0;
        color: #ffffff;
    }
    .bd-author {
        margin-top: 6px;
        font-size: 15px;
        color: rgba(255, 255, 255, 0.88);
    }
    .bd-rating-line {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 10px;
        font-size: 13px;
        color: rgba(255, 255, 255, 0.95);
    }
    .bd-stars-row {
        display: inline-flex;
        align-items: center;
        gap: 2px;
    }
    .bd-star-icon {
        width: 15px;
        height: 15px;
        display: block;
    }
    .bd-rating-text {
        font-size: 13px;
        font-weight: 500;
        color: rgba(255, 255, 255, 0.94);
    }
    /* =====================================================================
     * [BISA DIUBAH] Baris tombol Booking buku, Favorit, Wishlist
     * ===================================================================== */
    .bd-actions {
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 22px;
    }
    .bd-btn-booking {
        background: var(--org);
        color: #ffffff;
        border: 0;
        border-radius: 10px;
        padding: 11px 22px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 6px 14px rgba(0, 0, 0, 0.18);
        transition: filter 0.15s ease;
    }
    .bd-btn-booking:hover {
        filter: brightness(1.05);
    }
    .bd-btn-koleksi {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: #ffffff;
        color: #3a3852;
        border: 1px solid #e3e2ee;
        border-radius: 10px;
        padding: 10px 18px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        transition: all 0.15s ease;
    }
    .bd-btn-koleksi:hover {
        border-color: #c8c6dc;
        background: #fafafe;
    }
    .bd-btn-koleksi.is-active {
        border-color: #fda4af;
        background: #fff1f2;
        color: #e11d48;
    }
    /* =====================================================================
     * [BISA DIUBAH] Jarak kartu Ketersediaan, Lokasi, Halaman dari tombol
     * ===================================================================== */
    .bd-stat-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
        margin-top: 44px;
    }
    .bd-stat-box {
        background: #ffffff;
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 14px 16px;
        box-shadow: 0 4px 12px rgba(26, 20, 100, 0.04);
    }
    .bd-stat-box small {
        display: block;
        font-size: 11.5px;
        color: var(--muted);
        margin-bottom: 4px;
    }
    .bd-stat-box strong {
        font-family: 'Poppins', 'Inter', sans-serif;
        font-size: 15px;
        font-weight: 700;
        color: var(--ink);
    }
    .bd-section {
        margin-top: 28px;
    }
    .bd-section-title {
        font-family: 'Poppins', 'Inter', sans-serif;
        font-size: 16px;
        font-weight: 700;
        color: var(--ink);
        margin: 0 0 10px;
    }
    .bd-synopsis {
        font-size: 13.5px;
        line-height: 1.7;
        color: #4b4963;
        margin: 0;
    }
    .bd-rev-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 14px;
    }
    .bd-rev-list {
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .bd-rev-card {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        padding: 14px 16px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: #ffffff;
    }
    .bd-rev-left {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        min-width: 0;
    }
    .bd-avatar-wrap {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        background: var(--org);
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        overflow: hidden;
        border: 1.5px solid #ececf4;
    }
    .bd-avatar-img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .bd-rev-name {
        font-size: 13.5px;
        font-weight: 700;
        color: var(--ink);
        line-height: 1.25;
    }
    .bd-rev-stars {
        color: #fbbf24;
        font-size: 12px;
        letter-spacing: 0.5px;
        margin-top: 2px;
    }
    .bd-rev-comment {
        font-size: 13px;
        line-height: 1.55;
        color: #4b4963;
        margin: 6px 0 0;
    }
    .bd-rev-time {
        font-size: 11.5px;
        color: #8b89a3;
        white-space: nowrap;
    }
    .bd-comment-bar-wrap {
        margin-top: 16px;
        background: #f6f6fb;
        border: 1px solid #e4e3ef;
        border-radius: 18px;
        padding: 10px 12px;
    }
    .bd-comment-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 8px;
        padding: 0 4px;
    }
    .bd-rating-select {
        border: 1px solid #dcdbe8;
        background: #ffffff;
        color: var(--ink);
        border-radius: 999px;
        padding: 4px 11px;
        font-size: 12px;
        font-weight: 600;
        cursor: pointer;
    }
    .bd-comment-composer {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #ffffff;
        border: 1px solid #e2e1ee;
        border-radius: 999px;
        padding: 6px 8px 6px 16px;
    }
    .bd-comment-composer:focus-within {
        border-color: var(--royal);
    }
    .bd-comment-input {
        flex: 1;
        min-width: 0;
        border: 0;
        background: transparent;
        font-size: 13.5px;
        color: var(--ink);
        outline: none;
        padding: 4px 0;
    }
    .bd-comment-input::placeholder {
        color: #8b89a3;
    }
    /* =====================================================================
     * [BISA DIUBAH] Tombol kirim langsung oranye
     * ===================================================================== */
    .bd-send-btn {
        width: 36px;
        height: 36px;
        border-radius: 999px;
        border: 0;
        background: var(--org);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        flex-shrink: 0;
        transition: filter 0.15s ease, transform 0.12s ease;
    }
    .bd-send-btn:hover {
        filter: brightness(0.94);
    }
    .bd-send-btn:active {
        transform: scale(0.95);
    }
    @media (max-width: 900px) {
        .bd-page {
            --banner-height: 330px;
            --banner-radius: 28px;
            --right-width: 0%;
        }
        .bd-main {
            grid-template-columns: 1fr;
            margin-top: calc(-1 * var(--banner-height) + 18px);
            padding: 0 20px 44px;
            gap: 24px;
        }
        .bd-top-meta {
            padding-top: 0;
        }
        .bd-cover-wrap {
            max-width: 195px;
        }
        .bd-title {
            font-size: 26px;
        }
        .bd-stat-grid {
            grid-template-columns: 1fr;
            margin-top: 24px;
        }
    }
</style>
<div class="bd-page">
    <div class="bd-hero-bg" aria-hidden="true"></div>
    <div class="bd-main">
        <div>
            <a href="{{ $safeBackUrl }}" id="bdBackBtn" data-fallback="{{ $fallbackBackUrl }}" class="bd-back">
                <span>&lsaquo;</span>
                <span>Kembali</span>
            </a>
            <div class="bd-cover-wrap">
                <img src="{{ $coverSrc }}" alt="{{ $buku->judul }}">
            </div>
            <div class="bd-info-card">
                <h3>Informasi Buku</h3>
                <div class="bd-info-row"><span>Penerbit</span><strong>{{ $penerbit }}</strong></div>
                <div class="bd-info-row"><span>Tahun</span><strong>{{ $tahun }}</strong></div>
                <div class="bd-info-row"><span>Bahasa</span><strong>{{ $bahasa }}</strong></div>
                <div class="bd-info-row"><span>ISBN</span><strong>{{ $isbn }}</strong></div>
            </div>
        </div>
        <div>
            <div class="bd-top-meta">
                <div class="bd-chips">
                    @foreach ($kategoriList as $kat)
                        <span class="bd-chip">{{ $kat }}</span>
                    @endforeach
                </div>
                <h1 class="bd-title">{{ $buku->judul }}</h1>
                @if (!empty($buku->penulis))
                    <div class="bd-author">{{ $buku->penulis }}</div>
                @endif
                <div class="bd-rating-line">
                    <div class="bd-stars-row" aria-label="Rating {{ number_format($ratingAngka, 1) }} dari 5">
                        @for ($i = 1; $i <= 5; $i++)
                            @php
                                $diff = $ratingAngka - ($i - 1);
                                $gradId = 'starHalfGrad_' . $buku->id . '_' . $i;
                            @endphp
                            @if ($diff >= 0.75)
                                <svg class="bd-star-icon" viewBox="0 0 24 24" fill="#fbbf24">
                                    <path d="M12 2.25l2.95 6.08 6.7.97-4.85 4.72 1.15 6.68L12 17.56l-5.95 3.14 1.15-6.68-4.85-4.72 6.7-.97L12 2.25z" />
                                </svg>
                            @elseif ($diff >= 0.25)
                                <svg class="bd-star-icon" viewBox="0 0 24 24">
                                    <defs>
                                        <linearGradient id="{{ $gradId }}" x1="0%" y1="0%" x2="100%" y2="0%">
                                            <stop offset="50%" stop-color="#fbbf24" />
                                            <stop offset="50%" stop-color="#ffffff" stop-opacity="0.25" />
                                        </linearGradient>
                                    </defs>
                                    <path fill="url(#{{ $gradId }})" stroke="#fbbf24" stroke-width="1.2"
                                          d="M12 2.25l2.95 6.08 6.7.97-4.85 4.72 1.15 6.68L12 17.56l-5.95 3.14 1.15-6.68-4.85-4.72 6.7-.97L12 2.25z" />
                                </svg>
                            @else
                                <svg class="bd-star-icon" viewBox="0 0 24 24" fill="none" stroke="#fbbf24" stroke-width="1.6">
                                    <path d="M12 2.25l2.95 6.08 6.7.97-4.85 4.72 1.15 6.68L12 17.56l-5.95 3.14 1.15-6.68-4.85-4.72 6.7-.97L12 2.25z" />
                                </svg>
                            @endif
                        @endfor
                    </div>
                    <span class="bd-rating-text">{{ number_format($ratingAngka, 1) }} &middot; {{ $jumlahUlasan }} ulasan</span>
                </div>
                <div class="bd-actions">
                    <form method="POST" action="{{ route('booking.store', $buku) }}">
                        @csrf
                        <button type="submit" class="bd-btn-booking">Booking buku</button>
                    </form>
                    <button type="button"
                            id="btn-detail-fav"
                            onclick="toggleDetailKoleksi('{{ route('buku.favorite', $buku) }}', this)"
                            class="bd-btn-koleksi {{ !empty($isFavorite) ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24"
                             fill="{{ !empty($isFavorite) ? '#E11D48' : 'none' }}"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                        <span>Favorit</span>
                    </button>
                    <button type="button"
                            id="btn-detail-bm"
                            onclick="toggleDetailKoleksi('{{ route('buku.bookmark', $buku) }}', this)"
                            class="bd-btn-koleksi {{ !empty($isBookmarked) ? 'is-active' : '' }}">
                        <svg width="15" height="15" viewBox="0 0 24 24"
                             fill="{{ !empty($isBookmarked) ? '#E11D48' : 'none' }}"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                        </svg>
                        <span>Wishlist</span>
                    </button>
                </div>
            </div>
            <div class="bd-stat-grid">
                <div class="bd-stat-box">
                    <small>Ketersediaan</small>
                    <strong>{{ $tersediaEks }} dari {{ max($tersediaEks, $totalEks) }} eksemplar</strong>
                </div>
                <div class="bd-stat-box">
                    <small>Lokasi</small>
                    <strong>{{ $lokasi }}</strong>
                </div>
                <div class="bd-stat-box">
                    <small>Halaman</small>
                    <strong>{{ $halaman }}</strong>
                </div>
            </div>
            <div class="bd-section">
                <h2 class="bd-section-title">Sinopsis</h2>
                <p class="bd-synopsis">{{ $sinopsis }}</p>
            </div>
            <div class="bd-section" id="ulasan-pembaca">
                <div class="bd-rev-header">
                    <h2 class="bd-section-title" style="margin: 0;">Ulasan pembaca</h2>
                </div>
                @include('partials.alerts')
                <div class="bd-rev-list">
                    @forelse ($reviews as $rev)
                        @php
                            $tampilUsername = filled($rev->user_username ?? null)
                                ? $rev->user_username
                                : ($rev->user_name ?? 'pembaca');
                            $inisial = strtoupper(mb_substr(trim((string) $tampilUsername), 0, 1)) ?: 'P';
                            $fotoUrl = $resolveFotoUrl($rev->user_foto ?? null);
                            $ratingRev = (int) ($rev->rating ?? 5);
                            $waktuRev = !empty($rev->created_at)
                                ? \Illuminate\Support\Carbon::parse($rev->created_at)->diffForHumans()
                                : '';
                        @endphp
                        <div class="bd-rev-card">
                            <div class="bd-rev-left">
                                <div class="bd-avatar-wrap">
                                    @if ($fotoUrl)
                                        <img src="{{ $fotoUrl }}"
                                             alt="{{ $tampilUsername }}"
                                             class="bd-avatar-img"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='inline';">
                                        <span style="display:none;">{{ $inisial }}</span>
                                    @else
                                        <span>{{ $inisial }}</span>
                                    @endif
                                </div>
                                <div>
                                    <div class="bd-rev-name">{{ $tampilUsername }}</div>
                                    <div class="bd-rev-stars">
                                        @for ($s = 1; $s <= 5; $s++)
                                            {{ $s <= $ratingRev ? '★' : '☆' }}
                                        @endfor
                                    </div>
                                    <p class="bd-rev-comment">{{ $rev->komentar }}</p>
                                </div>
                            </div>
                            @if ($waktuRev)
                                <span class="bd-rev-time">{{ $waktuRev }}</span>
                            @endif
                        </div>
                    @empty
                        <p class="bd-synopsis">Belum ada ulasan pembaca untuk buku ini.</p>
                    @endforelse
                </div>
                <form method="POST" action="{{ route('buku.review.store', $buku) }}" class="bd-comment-bar-wrap">
                    @csrf
                    <div class="bd-comment-top">
                        <span style="font-size: 12px; color: #6c6a86; font-weight: 500;">Tulis komentar &amp; ratingmu</span>
                        <select name="rating" aria-label="Pilih rating" class="bd-rating-select">
                            @for ($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}" {{ (int) old('rating', 5) === $i ? 'selected' : '' }}>★ {{ $i }}/5</option>
                            @endfor
                        </select>
                    </div>
                    <div class="bd-comment-composer">
                        <input id="comment-bar-input"
                               type="text"
                               name="komentar"
                               value="{{ old('komentar') }}"
                               minlength="3"
                               maxlength="1000"
                               required
                               placeholder="Tulis komentar tentang buku ini..."
                               class="bd-comment-input">
                        <button type="submit" aria-label="Kirim komentar" title="Kirim komentar" class="bd-send-btn">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 2L11 13" />
                                <path d="M22 2L15 22L11 13L2 9L22 2Z" />
                            </svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const backLink = document.getElementById('bdBackBtn');
        if (backLink) {
            backLink.addEventListener('click', (e) => {
                const ref = document.referrer || '';
                let refPath = '';
                try {
                    if (ref) refPath = new URL(ref).pathname || '';
                } catch (_) {}
                const sameOrigin = ref.startsWith(window.location.origin) && !refPath.includes('/buku/');
                if (sameOrigin && window.history.length > 1) {
                    e.preventDefault();
                    window.history.back();
                }
            });
        }
    });

    async function toggleDetailKoleksi(url, btn) {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });
        if (res.ok) {
            const data = await res.json();
            const active = Boolean(data.active);
            btn.classList.toggle('is-active', active);
            const svg = btn.querySelector('svg');
            if (svg) svg.setAttribute('fill', active ? '#E11D48' : 'none');
        }
    }
</script>
@endpush