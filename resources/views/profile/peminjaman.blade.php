@extends('layouts.profile')
@section('title', 'Peminjaman')
@section('page', 'page-peminjaman')
@php
    $label = ['dipinjam' => 'Dipinjam', 'terlambat' => 'Terlambat', 'booking' => 'Booking', 'kembali' => 'Dikembalikan'];
@endphp
@section('content')
<style>
    .stat-card[data-filter] {
        cursor: pointer;
        transition: transform .2s ease, box-shadow .2s ease, outline .2s ease;
        user-select: none;
    }
    .stat-card[data-filter]:hover {
        transform: translateY(-2px);
    }
    .stat-card[data-filter].is-active {
        outline: 2px solid #1a1464;
        background: #f8f9ff;
    }
    
    /* 1. Atur jarak antar kartu (gap) dan jarak bawah menuju tabel */
    .summary {
        gap: 1rem !important;          /* Jarak samping antar kartu */
        margin-bottom: 1.5rem;         /* Jarak dari deretan kartu ke tabel di bawah */
    }
    /* 2. Atur ruang dalam (padding atas-bawah & kiri-kanan) setiap kartu */
    .summary .stat-card {
        padding: 1.5rem 1.15rem !important; /* <-- Angka pertama (0.85rem) untuk mengecilkan tinggi atas-bawah */
        min-height: unset !important;
        display: flex !important;
        flex-direction: column;
        justify-content: center;
    }
    /* 3. Atur ukuran font angka (1, 1, 1, Rp 12.000) agar muat 1 baris */
    .summary .stat-card b {
        font-size: 1.5rem !important; /* Perkecil sedikit dari default agar "Rp 12.000" tidak turun baris */
        white-space: nowrap;           /* Paksa tetap 1 baris (tidak patah ke bawah) */
        line-height: 1.2;
        margin-bottom: 0.35rem;        /* Jarak antara angka dan teks kecil di bawahnya */
    }
    /* 4. Atur ukuran font label kecil di bawah angka */
    .summary .stat-card small {
        font-size: 0.7rem !important;
        letter-spacing: 0.04em;
    }
</style>

<section>
    <header class="head">
        <div>
            <p class="eyebrow">Peminjaman</p>
            <h1 class="title-sans">Riwayat Peminjaman</h1>
        </div>
    </header>

    <div class="summary" style="display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1.25rem;">
        <div class="stat-card" data-filter="dipinjam" style="width: 100%; box-sizing: border-box;">
            <b>{{ $ringkas['dipinjam'] }}</b>
            <small>Sedang dipinjam</small>
        </div>
        <div class="stat-card" data-filter="booking" style="width: 100%; box-sizing: border-box;">
            <b>{{ $ringkas['booking'] }}</b>
            <small>Booking buku</small>
        </div>
        <div class="stat-card" data-filter="kembali" style="width: 100%; box-sizing: border-box;">
            <b>{{ $ringkas['kembali'] }}</b>
            <small>Dikembalikan</small>
        </div>
        <a href="{{ route('profile.denda.index') }}" class="stat-card" style="display: block; width: 100%; box-sizing: border-box; text-decoration: none; color: inherit; cursor: pointer; transition: transform .2s ease;">
            <b>Rp {{ number_format($ringkas['denda'], 0, ',', '.') }}</b>
            <small>Denda belum lunas</small>
        </a>
    </div>

    <div class="table-card">
        <div class="table-scroll">
            <table class="loans" id="loansTable">
                <thead>
                    <tr><th>Buku</th><th>Tanggal Pinjam</th><th>Jatuh Tempo</th><th>Status</th></tr>
                </thead>
                <tbody>
                @forelse ($riwayat as $r)
                    <tr data-status="{{ $r['status'] }}">
                        <td>
                            <div class="loan-book">
                                @include('partials.book-cover', ['book' => $r, 'class' => 'thumb'])
                                <div><strong>{{ $r['title'] }}</strong><small>{{ $r['author'] }}</small></div>
                            </div>
                        </td>
                        <td class="muted">{{ $r['pinjam'] }}</td>
                        <td class="muted">{{ $r['tempo'] }}</td>
                        <td><span class="tag tag--{{ $r['status'] }}">{{ $label[$r['status']] }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted" style="text-align:center;padding:2rem 0">Belum ada riwayat peminjaman.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.stat-card[data-filter]');
    const rows  = document.querySelectorAll('#loansTable tbody tr[data-status]');
    let activeStatus = null;

    cards.forEach(card => {
        card.addEventListener('click', () => {
            const status = card.dataset.filter;
            activeStatus = (activeStatus === status) ? null : status;

            cards.forEach(c => c.classList.toggle('is-active', c.dataset.filter === activeStatus));
            rows.forEach(row => {
                const st = row.dataset.status === 'terlambat' ? 'dipinjam' : row.dataset.status;
                row.style.display = (!activeStatus || st === activeStatus) ? '' : 'none';
            });
        });
    });
});
</script>
@endsection