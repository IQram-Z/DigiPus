@extends('layouts.profile')
@section('title', 'Transaksi Denda')
@section('page', 'page-denda')
@section('hide_topbar', true)

@section('content')
<style>
    /* Sembunyikan navigasi atas (Discover, Peminjaman, Kartu Anggota, Profil) khusus di halaman denda */
    body.page-denda .top-nav,
    body.page-denda header.topbar,
    body.page-denda nav.topnav,
    .page-denda .top-nav,
    .page-denda header.topbar,
    .page-denda nav.topnav {
        display: none !important;
    }

    .dn-wrap {
        max-width: 900px;
    }

    /* Tombol Kembali */
    .dn-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #eef1f8;
        color: #1a1464;
        padding: 0.5rem 1.05rem;
        border-radius: 999px;
        font-size: 0.84rem;
        font-weight: 600;
        text-decoration: none;
        margin-bottom: 1.15rem;
        transition: background 0.2s ease, transform 0.15s ease;
    }
    .dn-back-btn:hover {
        background: #e1e6f4;
        transform: translateX(-2px);
    }

    /* Header Halaman */
    .dn-header {
        margin-bottom: 1.65rem;
    }
    .dn-title {
        font-family: 'Inter', sans-serif;
        font-weight: 700;
        letter-spacing: -0.02em;
        font-size: 1.95rem;
        color: #1a1464;
        margin: 0 0 0.35rem;
        line-height: 1.2;
    }
    .dn-subtitle {
        font-size: 0.92rem;
        color: #64748b;
        margin: 0;
    }

    /* Ringkasan Banner Total Tagihan (Warna Lembut / Muda) */
    .dn-summary-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        background: linear-gradient(135deg, #f4f5ff 0%, #eaedff 100%);
        color: #1a1464;
        padding: 1.35rem 1.75rem;
        border-radius: 20px;
        border: 1px solid #dce0f9;
        margin-bottom: 1.5rem;
        box-shadow: 0 8px 20px rgba(26, 20, 100, 0.05);
        flex-wrap: wrap;
    }
    .dn-summary-banner small {
        display: block;
        font-size: 0.74rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #64748b;
        margin-bottom: 0.25rem;
    }
    .dn-summary-banner strong {
        font-family: 'Inter', sans-serif;
        font-size: 1.75rem;
        font-weight: 800;
        color: #1a1464;
        letter-spacing: -0.01em;
    }
    .dn-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #fee2e2;
        border: 1px solid #fecaca;
        color: #b91c1c;
        padding: 0.45rem 1rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 700;
    }

    /* Kartu Item Denda */
    .dn-list {
        display: flex;
        flex-direction: column;
        gap: 1.15rem;
    }
    .dn-card {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.5rem;
        background: #ffffff;
        border-radius: 20px;
        padding: 1.45rem 1.65rem;
        border: 1px solid #eef0f7;
        box-shadow: 0 8px 22px rgba(26, 20, 100, 0.05);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .dn-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 28px rgba(26, 20, 100, 0.08);
    }

    .dn-card-left {
        display: flex;
        align-items: flex-start;
        gap: 1.25rem;
        flex: 1;
        min-width: 0;
    }
    .dn-cover {
        width: 72px;
        height: 102px;
        border-radius: 10px;
        object-fit: cover;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
        flex-shrink: 0;
        background: #e2e8f0;
    }

    /* Judul Buku + Lama Lewat Denda Sejajar di Paling Atas */
    .dn-title-row {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        flex-wrap: wrap;
        margin: 0 0 0.2rem;
    }
    .dn-book-title {
        font-family: 'Inter', sans-serif;
        font-size: 1.12rem;
        font-weight: 700;
        color: #1a1464;
        margin: 0;
    }
    .dn-late-inline {
        font-size: 0.84rem;
        font-weight: 600;
        color: #b91c1c;
        background: #fee2e2;
        padding: 0.18rem 0.65rem;
        border-radius: 999px;
    }
    .dn-book-author {
        font-size: 0.84rem;
        color: #64748b;
        margin: 0 0 0.85rem;
    }

    .dn-details-grid {
        display: grid;
        grid-template-columns: repeat(3, auto);
        gap: 0.4rem 1.35rem;
        font-size: 0.82rem;
        color: #64748b;
    }
    .dn-details-grid span {
        display: block;
        font-size: 0.72rem;
        color: #94a3b8;
    }
    .dn-details-grid strong {
        color: #1e293b;
        font-weight: 600;
    }

    /* Kolom Kanan (Nominal & Tombol) */
    .dn-card-right {
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        justify-content: space-between;
        gap: 0.85rem;
        padding-left: 1.5rem;
        border-left: 1px dashed #e2e8f0;
        flex-shrink: 0;
    }
    .dn-amount-box {
        text-align: right;
    }
    .dn-amount-box small {
        display: block;
        font-size: 0.74rem;
        color: #94a3b8;
        margin-bottom: 0.15rem;
    }
    .dn-amount-box b {
        font-family: 'Inter', sans-serif;
        font-size: 1.45rem;
        font-weight: 800;
        color: #1a1464;
    }

    .dn-pay-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        background: #f59e0b;
        color: #ffffff;
        border: none;
        padding: 0.65rem 1.35rem;
        border-radius: 999px;
        font-family: 'Inter', sans-serif;
        font-size: 0.86rem;
        font-weight: 700;
        cursor: pointer;
        text-decoration: none;
        box-shadow: 0 6px 14px rgba(245, 158, 11, 0.28);
        transition: background 0.2s ease, transform 0.15s ease;
    }
    .dn-pay-btn:hover {
        background: #d97706;
        transform: translateY(-1px);
    }

    /* State Kosong */
    .dn-empty {
        background: #ffffff;
        border-radius: 20px;
        padding: 3rem 1.5rem;
        text-align: center;
        border: 1px solid #eef0f7;
        box-shadow: 0 8px 22px rgba(26, 20, 100, 0.04);
    }
    .dn-empty-icon {
        width: 54px;
        height: 54px;
        border-radius: 50%;
        background: #dcfce7;
        color: #15803d;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        font-weight: 800;
        margin-bottom: 0.85rem;
    }

    /* Modal Pembayaran Denda */
    .dn-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        backdrop-filter: blur(3px);
        display: none;
        align-items: center;
        justify-content: center;
        z-index: 9998;
        padding: 1rem;
    }
    .dn-modal-backdrop.open {
        display: flex;
    }
    .dn-modal {
        background: #ffffff;
        border-radius: 22px;
        max-width: 430px;
        width: 100%;
        padding: 1.75rem;
        box-shadow: 0 20px 45px rgba(26, 20, 100, 0.22);
        animation: dnModalPop 0.25s ease;
    }
    @keyframes dnModalPop {
        from { opacity: 0; transform: scale(0.95) translateY(10px); }
        to   { opacity: 1; transform: scale(1) translateY(0); }
    }
    .dn-modal h3 {
        font-family: 'Inter', sans-serif;
        font-size: 1.2rem;
        font-weight: 700;
        color: #1a1464;
        margin: 0 0 0.35rem;
    }
    .dn-modal p {
        font-size: 0.86rem;
        color: #64748b;
        margin: 0 0 1.25rem;
    }
    .dn-pay-methods {
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        margin-bottom: 1.35rem;
    }
    .dn-method-option {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        cursor: pointer;
        font-size: 0.88rem;
        font-weight: 600;
        color: #1e293b;
        transition: border-color 0.15s ease, background 0.15s ease;
    }
    .dn-method-option:has(input:checked) {
        border-color: #1a1464;
        background: #f8f9ff;
        color: #1a1464;
    }
    .dn-modal-actions {
        display: flex;
        justify-content: flex-end;
        gap: 0.65rem;
    }
    .dn-btn-cancel {
        background: #f1f5f9;
        color: #475569;
        border: none;
        padding: 0.65rem 1.15rem;
        border-radius: 999px;
        font-weight: 600;
        font-size: 0.85rem;
        cursor: pointer;
    }

    @media (max-width: 760px) {
        .dn-card {
            flex-direction: column;
            align-items: stretch;
        }
        .dn-card-right {
            flex-direction: row;
            align-items: center;
            border-left: none;
            border-top: 1px dashed #e2e8f0;
            padding-left: 0;
            padding-top: 1rem;
        }
        .dn-amount-box { text-align: left; }
        .dn-details-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="dn-wrap">
    <a href="{{ route('profile.peminjaman') }}" class="dn-back-btn">
        ← Kembali ke Peminjaman
    </a>

    <header class="dn-header">
        <h1 class="dn-title">Transaksi Denda Belum Lunas</h1>
        <p class="dn-subtitle">Selesaikan tagihan keterlambatan pengembalian buku untuk memulihkan kuota peminjamanmu.</p>
    </header>
@php
        $totalTagihan  = collect($daftarDenda)->sum('total');
        $jumlahPending = collect($daftarDenda)->where('pending', true)->count();
        $jumlahBelum   = count($daftarDenda) - $jumlahPending;
    @endphp

    @if(count($daftarDenda) > 0)
        {{-- Banner Total Tagihan (Warna Muda + Pill Merah) --}}
        <div class="dn-summary-banner">
            <div>
                <small>Total Tagihan Denda Aktif</small>
                <strong>Rp {{ number_format($totalTagihan, 0, ',', '.') }}</strong>
            </div>
                <span class="dn-status-pill">
                    ● {{ $jumlahBelum }} Belum Dibayar · {{ $jumlahPending }} Menunggu Verifikasi Petugas
                </span>
        </div>

        {{-- Daftar Kartu Denda --}}
        <div class="dn-list">
            @foreach($daftarDenda as $item)
                <div class="dn-card">
                    <div class="dn-card-left">
                        @include('partials.book-cover', ['book' => $item, 'class' => 'dn-cover'])

                        <div>
                            <div class="dn-title-row">
                                <h2 class="dn-book-title">{{ $item['title'] }}</h2>
                                <span class="dn-late-inline">(Lewat {{ $item['hari'] }} hari)</span>
                            </div>

                            <p class="dn-book-author">{{ $item['author'] }}</p>

                            <div class="dn-details-grid">
                                <div>
                                    <span>Tanggal Peminjaman</span>
                                    <strong>{{ $item['pinjam'] }}</strong>
                                </div>
                                <div>
                                    <span>Tanggal Pengembalian</span>
                                    <strong>{{ $item['kembali'] }}</strong>
                                </div>
                                <div>
                                    <span>Rincian Tarif</span>
                                    <strong>{{ $item['hari'] }} hari × Rp {{ number_format($item['tarif'], 0, ',', '.') }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="dn-card-right">
                        <div class="dn-amount-box">
                            <small>Total Denda</small>
                            <b>Rp {{ number_format($item['total'], 0, ',', '.') }}</b>
                        </div>
                        @if($item['pending'])
                            <span class="dn-wait">Menunggu verifikasi petugas</span>
                        @else
                            <button type="button" class="dn-pay-btn"
                                    onclick="openPayModal({{ $item['id'] }}, @js($item['title']), {{ $item['total'] }})">
                                Bayar Denda →
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="dn-empty">
            <div class="dn-empty-icon">✓</div>
            <h3 style="margin:0 0 0.35rem; color:#1a1464;">Tidak Ada Denda Aktif</h3>
            <p style="margin:0; color:#64748b; font-size:0.9rem;">Semua tagihan keterlambatanmu sudah lunas.</p>
        </div>
    @endif
</div>

{{-- Modal Konfirmasi Pembayaran --}}
<div class="dn-modal-backdrop" id="dnPayModal">
    <div class="dn-modal">
        <h3>Konfirmasi Pembayaran Denda</h3>
        <p id="dnModalDesc">Pilih metode pembayaran untuk menyelesaikan tagihan denda buku.</p>

        <form method="POST" action="{{ route('profile.denda.pay') }}">
            @csrf
            <input type="hidden" name="denda_id" id="dnModalKode">
            <div style="background:#f8fafc; padding:0.85rem 1rem; border-radius:12px; margin-bottom:1rem; display:flex; justify-content:space-between; align-items:center;">
                <span style="font-size:0.82rem; color:#64748b;">Total Pembayaran</span>
                <strong id="dnModalTotal" style="font-size:1.15rem; color:#1a1464;">Rp 0</strong>
            </div>

            <div class="dn-pay-methods">
                <label class="dn-method-option">
                    <input type="radio" name="metode" value="qris" checked>
                    <span>Kode QR pembayaran (diverifikasi petugas)</span>
                </label>
                <label class="dn-method-option">
                    <input type="radio" name="metode" value="tunai">
                    <span>Bayar Tunai di Meja Layanan DigiPus</span>
                </label>
            </div>

            <div class="dn-modal-actions">
                <button type="button" class="dn-btn-cancel" onclick="closePayModal()">Batal</button>
                <button type="submit" class="dn-pay-btn">Konfirmasi Bayar</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPayModal(kode, judul, nominal) {
    document.getElementById('dnModalKode').value = kode;
    document.getElementById('dnModalDesc').textContent = 'Pembayaran denda untuk buku "' + judul + '".';
    document.getElementById('dnModalTotal').textContent = 'Rp ' + Number(nominal).toLocaleString('id-ID');
    document.getElementById('dnPayModal').classList.add('open');
}
function closePayModal() {
    document.getElementById('dnPayModal').classList.remove('open');
}
document.getElementById('dnPayModal').addEventListener('click', function(e) {
    if (e.target === this) closePayModal();
});
</script>
@endsection