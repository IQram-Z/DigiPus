<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Koleksi Bacaanku - DigiPus</title>
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}?v={{ @filemtime(public_path('css/profile.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/tema.css') }}?v={{ @filemtime(public_path('css/tema.css')) }}">
</head>
<body class="digipus-profile-page">
<div class="profile-layout">
    {{-- SIDEBAR KIRI (KONSISTEN DI SEMUA HALAMAN PROFIL) --}}
    <aside class="profile-sidebar">
        <div class="brand-logo">DigiPus<span>.</span></div>

        <div class="avatar-wrapper">
            <img
                src="{{ $user['avatar'] }}"
                alt="Foto {{ $user['full_name'] ?? $user['name'] }}"
                class="avatar-img"
            >
            <a href="{{ route('profile.edit') }}" class="avatar-camera-btn" title="Ganti Foto Profil">📷</a>
        </div>

        <h1 class="user-name">{{ strtoupper($user['name'] ?? 'DEMO') }}</h1>
        <p class="user-role">{{ $user['full_name'] ?? 'Demo Anggota' }}</p>
        <p class="member-id">ID Member : <strong>{{ $user['member_id'] ?? 'DP-2026-0142' }}</strong></p>

        <span class="badge-active">{{ $user['status'] === 'aktif' ? 'Active member' : ($user['status'] ?? 'Active member') }}</span>

        <p class="user-bio">
            {{ $user['bio'] ?: 'Mahasiswa Sistem Informasi Kota Cerdas.' }}
        </p>

        <div class="sidebar-stats">
            <div class="stat-box">
                <strong>{{ str_pad((string) ($stats['dibaca'] ?? 0), 2, '0', STR_PAD_LEFT) }}</strong>
                <span>Dibaca</span>
            </div>
            <div class="stat-box">
                <strong>{{ str_pad((string) ($stats['dipinjam'] ?? 0), 2, '0', STR_PAD_LEFT) }}</strong>
                <span>Dipinjam</span>
            </div>
            <div class="stat-box">
                <strong>{{ str_pad((string) ($stats['booking'] ?? 0), 2, '0', STR_PAD_LEFT) }}</strong>
                <span>Booking</span>
            </div>
        </div>

        <div class="sidebar-actions">
            <a href="{{ route('profile.edit') }}" class="btn-orange-block">Edit Profil</a>
            <a href="{{ route('profile.edit') }}#password" class="btn-outline-light">
                ⚙ Pengaturan
            </a>
        </div>

        <form action="{{ route('logout') }}" method="POST" class="logout-form">
            @csrf
            <button type="submit" class="btn-logout">→ Log out</button>
        </form>
    </aside>

    {{-- KONTEN KANAN --}}
    <main class="profile-main">
        <header class="top-navbar">
            <a href="{{ route('dashboard') }}">DISCOVER</a>
            <a href="{{ route('profile.peminjaman') }}" class="{{ request()->routeIs('profile.peminjaman') ? 'active' : '' }}">PEMINJAMAN</a>
            <a href="{{ route('profile.kartu') }}" class="{{ request()->routeIs('profile.kartu') ? 'active' : '' }}">KARTU ANGGOTA</a>
            <a href="{{ route('profile.index') }}" class="{{ request()->routeIs('profile.index') ? 'active' : '' }}">PROFIL</a>
        </header>

        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif

        <section class="koleksi-header">
            <div>
                <p class="sub-eyebrow">PROFIL &amp; KOLEKSI</p>
                <h2 class="page-title">KOLEKSI BACAANKU</h2>
                <p class="page-subtitle">
                    @if($tab === 'favorit')
                        {{ $favoritCount }} Buku Favorit
                    @elseif($tab === 'wishlist')
                        {{ $wishlistCount }} Buku DiWishlist
                    @else
                        {{ $dibacaCount }} Buku Sudah Dibaca
                    @endif
                </p>
            </div>

            {{-- TAB FILTER: SUDAH DIBACA | WISHLIST | FAVORIT --}}
            <div class="koleksi-tabs">
                <a href="{{ route('profile.index', ['tab' => 'selesai']) }}"
                   class="tab-pill {{ $tab === 'selesai' ? 'active' : '' }}">
                    Sudah dibaca
                </a>
                <a href="{{ route('profile.index', ['tab' => 'wishlist']) }}"
                   class="tab-pill {{ $tab === 'wishlist' ? 'active' : '' }}">
                    Wishlist
                </a>
                <a href="{{ route('profile.index', ['tab' => 'favorit']) }}"
                   class="tab-pill {{ $tab === 'favorit' ? 'active' : '' }}">
                    Favorit
                </a>
            </div>
        </section>

        {{-- GRID BUKU SESUAI TAB AKTIF --}}
        @if($tab === 'favorit')
            <div class="book-grid">
                @forelse($favoritItems as $item)
                    @php $buku = $item->buku; @endphp
                    @if($buku)
                        <article class="book-card">
                            <a href="{{ route('buku.show', $buku->id) }}" class="book-cover-link">
                                <img src="{{ method_exists($buku, 'coverUrl') ? $buku->coverUrl() : asset('covers/' . ($buku->cover ?? 'default-book.jpg')) }}" alt="{{ $buku->judul ?? $buku->title }}">
                            </a>
                            <div class="book-meta">
                                <h3>{{ $buku->judul ?? $buku->title }}</h3>
                                <p class="author">{{ $buku->penulis ?? $buku->author }}</p>
                                <div class="book-card-actions">
                                    <span class="tag-pill">♥ Favorit</span>
                                    <form action="{{ route('koleksi.toggle') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="buku_id" value="{{ $buku->id }}">
                                        <input type="hidden" name="tipe" value="favorit">
                                        <button type="submit" class="btn-remove-small">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    @endif
                @empty
                    <p class="empty-state">Belum ada buku yang ditandai sebagai Favorit.</p>
                @endforelse
            </div>
        @elseif($tab === 'wishlist')
            <div class="book-grid">
                @forelse($wishlistItems as $item)
                    @php $buku = $item->buku; @endphp
                    @if($buku)
                        <article class="book-card">
                            <a href="{{ route('buku.show', $buku->id) }}" class="book-cover-link">
                                <img src="{{ method_exists($buku, 'coverUrl') ? $buku->coverUrl() : asset('covers/' . ($buku->cover ?? 'default-book.jpg')) }}" alt="{{ $buku->judul ?? $buku->title }}">
                            </a>
                            <div class="book-meta">
                                <h3>{{ $buku->judul ?? $buku->title }}</h3>
                                <p class="author">{{ $buku->penulis ?? $buku->author }}</p>
                                <div class="book-card-actions">
                                    <span class="tag-pill">🔖 Wishlist</span>
                                    <form action="{{ route('koleksi.toggle') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="buku_id" value="{{ $buku->id }}">
                                        <input type="hidden" name="tipe" value="wishlist">
                                        <button type="submit" class="btn-remove-small">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    @endif
                @empty
                    <p class="empty-state">Belum ada buku di Wishlist / bookmark kamu.</p>
                @endforelse
            </div>
        @else
            <div class="book-grid">
                @forelse($sudahDibacaItems as $pinjam)
                    @php $buku = optional($pinjam->eksemplar)->buku ?? $pinjam->buku; @endphp
                    @if($buku)
                        <article class="book-card">
                            <a href="{{ route('buku.show', $buku->id) }}" class="book-cover-link">
                                <img src="{{ method_exists($buku, 'coverUrl') ? $buku->coverUrl() : asset('covers/' . ($buku->cover ?? 'default-book.jpg')) }}" alt="{{ $buku->judul ?? $buku->title }}">
                            </a>
                            <div class="book-meta">
                                <h3>{{ $buku->judul ?? $buku->title }}</h3>
                                <p class="author">{{ $buku->penulis ?? $buku->author }}</p>
                                <span class="badge-done">Selesai {{ optional($pinjam->tgl_kembali ?? $pinjam->tgl_pinjam)->format('d M') }}</span>
                            </div>
                        </article>
                    @endif
                @empty
                    <p class="empty-state">Belum ada riwayat buku yang selesai dibaca.</p>
                @endforelse
            </div>
        @endif
    </main>
</div>
</body>
</html>