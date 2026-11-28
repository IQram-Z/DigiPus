@extends('layouts.profile')
@section('title', 'Profil & Koleksi')
@section('page', 'page-peminjaman')

@php
    $items = match($tab) {
        'favorit'  => $favorit,
        'wishlist' => $wishlist,
        default    => $sudahDibaca,
    };
    $heading = match($tab) {
        'favorit'  => $favorit->count() . ' Buku Favorit',
        'wishlist' => $wishlist->count() . ' Buku DiWishlist',
        default    => $sudahDibaca->count() . ' Buku Sudah Dibaca',
    };
@endphp

@section('content')
<style>
    .koleksi-top {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }
    .koleksi-tabs {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        flex-wrap: wrap;
    }
    .koleksi-tab {
        display: inline-flex;
        align-items: center;
        padding: 0.55rem 1.15rem;
        border-radius: 999px;
        border: 1px solid #d5d7e8;
        background: #ffffff;
        color: #1a1464;
        font-family: 'Inter', sans-serif;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .koleksi-tab:hover {
        background: #f8f9ff;
        border-color: #1a1464;
    }
    .koleksi-tab.is-active {
        background: #1a1464;
        color: #ffffff;
        border-color: #1a1464;
    }

    .koleksi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.95rem;
    }
    @media (max-width: 1024px) {
        .koleksi-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }
    @media (max-width: 768px) {
        .koleksi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 480px) {
        .koleksi-grid {
            grid-template-columns: 1fr;
        }
    }
    .koleksi-card {
        background: #ffffff;
        border: 1px solid #eceef7;
        border-radius: 14px;
        padding: 0.6rem;
        box-shadow: 0 6px 20px rgba(26, 20, 100, 0.05);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        min-width: 0;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .koleksi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 22px rgba(26, 20, 100, 0.08);
    }
    .koleksi-cover {
        width: 100%;
        height: 150px;
        object-fit: cover;
        border-radius: 10px;
        display: block;
    }
    .koleksi-judul {
        font-family: 'Inter', sans-serif;
        font-size: 0.8rem;
        font-weight: 700;
        color: #1a1464;
        margin: 0.5rem 0 0.15rem;
        line-height: 1.3;
    }
    .koleksi-penulis {
        font-family: 'Inter', sans-serif;
        font-size: 0.7rem;
        color: #6b7280;
        margin: 0 0 0.5rem;
    }
    
    .koleksi-aksi {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }
    .koleksi-label {
        font-family: 'Inter', sans-serif;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.24rem 0.65rem;
        border-radius: 999px;
        background: #eef0ff;
        color: #1a1464;
    }
    .koleksi-label--done {
        background: #dcfce7;
        color: #166534;
    }
    .koleksi-hapus {
        border: none;
        background: #fee2e2;
        color: #991b1b;
        font-family: 'Inter', sans-serif;
        font-size: 0.72rem;
        font-weight: 600;
        padding: 0.26rem 0.65rem;
        border-radius: 8px;
        cursor: pointer;
    }
    .koleksi-hapus:hover {
        background: #fecaca;
    }
</style>

<section>
    <div class="koleksi-top">
        <header class="head" style="margin-bottom: 0;">
            <div>
                <p class="eyebrow">KOLEKSI BACAANKU</p>
                <h1 class="title-sans">{{ $heading }}</h1>
            </div>
        </header>

        <div class="koleksi-tabs">
            <a href="{{ route('profile.index', ['tab' => 'selesai']) }}"
               class="koleksi-tab {{ $tab === 'selesai' ? 'is-active' : '' }}">
                Sudah dibaca
            </a>
            <a href="{{ route('profile.index', ['tab' => 'wishlist']) }}"
               class="koleksi-tab {{ $tab === 'wishlist' ? 'is-active' : '' }}">
                Wishlist
            </a>
            <a href="{{ route('profile.index', ['tab' => 'favorit']) }}"
               class="koleksi-tab {{ $tab === 'favorit' ? 'is-active' : '' }}">
                Favorit
            </a>
        </div>
    </div>

    <div class="table-card" style="padding: 1.25rem;">
        @if($items->isEmpty())
            <p class="muted" style="text-align: center; padding: 2rem 0; margin: 0;">
                Belum ada buku pada tab ini.
            </p>
        @else
            <div class="koleksi-grid">
                @foreach($items as $buku)
                    <div class="koleksi-card">
                        <div>
                            <a href="{{ route('buku.show', $buku->id) }}">
                                <img
                                    src="{{ method_exists($buku, 'coverUrl') ? $buku->coverUrl() : ($buku->cover_url ?? asset('images/book-placeholder.png')) }}"
                                    alt="{{ $buku->judul }}"
                                    class="koleksi-cover"
                                >
                            </a>
                            <h2 class="koleksi-judul">{{ $buku->judul }}</h2>
                            <p class="koleksi-penulis">{{ $buku->penulis ?? '-' }}</p>
                        </div>

                        <div class="koleksi-aksi">
                            @if($tab === 'favorit')
                                <span class="koleksi-label">Favorit</span>
                                <form action="{{ route('koleksi.toggle') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="buku_id" value="{{ $buku->id }}">
                                    <input type="hidden" name="tipe" value="favorit">
                                    <button type="submit" class="koleksi-hapus">Hapus</button>
                                </form>
                            @elseif($tab === 'wishlist')
                                <span class="koleksi-label">Wishlist</span>
                                <form action="{{ route('koleksi.toggle') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="buku_id" value="{{ $buku->id }}">
                                    <input type="hidden" name="tipe" value="wishlist">
                                    <button type="submit" class="koleksi-hapus">Hapus</button>
                                </form>
                            @else
                                <span class="koleksi-label koleksi-label--done">Sudah dibaca</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection