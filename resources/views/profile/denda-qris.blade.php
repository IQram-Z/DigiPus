@extends('layouts.profile')
@section('title', 'Pembayaran Denda')
@section('page', 'page-denda')
@section('hide_topbar', true)

@section('content')
<style>
    /* Sembunyikan navigasi atas agar fokus ke pembayaran */
    body.page-denda .top-nav,
    body.page-denda header.topbar,
    body.page-denda nav.topnav {
        display: none !important;
    }

    .qr-wrap {
        max-width: 520px;
        margin: 0 auto;
    }

    .qr-back-btn {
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
        margin-top: -0.75rem;    /* <-- Naikkan posisi ke atas (ubah angka minusnya jika kurang naik) */
        margin-left: -0.5rem;
        margin-bottom: 1.25rem;
        transition: background 0.2s ease;
    }
    .qr-back-btn:hover {
        background: #e1e6f4;
    }

    .qr-card {
        background: #ffffff;
        border-radius: 24px;
        padding: 2rem 1.85rem;
        border: 1px solid #eef0f7;
        box-shadow: 0 12px 32px rgba(26, 20, 100, 0.07);
        text-align: center;
    }

    .qr-badge-header {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        background: #f4f5ff;
        color: #1a1464;
        border: 1px solid #dce0f9;
        padding: 0.35rem 0.95rem;
        border-radius: 999px;
        font-size: 0.76rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        margin-bottom: 0.85rem;
    }

    .qr-title {
        font-family: 'Inter', sans-serif;
        font-size: 1.45rem;
        font-weight: 800;
        color: #1a1464;
        margin: 0 0 0.3rem;
    }

    .qr-book-name {
        font-size: 0.88rem;
        color: #64748b;
        margin: 0 0 1.25rem;
    }

    .qr-amount-pill {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 14px;
        padding: 0.85rem 1.25rem;
        margin-bottom: 1.35rem;
    }
    .qr-amount-pill small {
        display: block;
        font-size: 0.74rem;
        color: #64748b;
        margin-bottom: 0.15rem;
    }
    .qr-amount-pill strong {
        font-family: 'Inter', sans-serif;
        font-size: 1.65rem;
        font-weight: 800;
        color: #1a1464;
    }

    /* Frame QR */
    .qr-box {
        display: inline-flex;
        flex-direction: column;
        align-items: center;
        background: #ffffff;
        padding: 1.15rem;
        border-radius: 18px;
        border: 2px solid #eef0f7;
        box-shadow: 0 6px 18px rgba(26, 20, 100, 0.05);
        margin-bottom: 0.9rem;
    }
    .qr-box canvas {
        display: block;
        width: 220px;
        height: 220px;
    }
    .qr-nmid {
        margin-top: 0.65rem;
        font-size: 0.72rem;
        font-weight: 600;
        color: #94a3b8;
        letter-spacing: 0.04em;
    }

    .qr-hint {
        font-size: 0.82rem;
        color: #64748b;
        line-height: 1.5;
        margin: 0 0 1.45rem;
    }

    /* Tombol Aksi */
    .qr-actions {
        display: flex;
        flex-direction: column;
        gap: 0.7rem;
    }
    .qr-btn-download {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        width: 100%;
        background: #1a1464;
        color: #ffffff;
        border: none;
        padding: 0.85rem 1.25rem;
        border-radius: 999px;
        font-family: 'Inter', sans-serif;
        font-size: 0.9rem;
        font-weight: 700;
        cursor: pointer;
        box-shadow: 0 6px 16px rgba(26, 20, 100, 0.2);
        transition: background 0.2s ease, transform 0.15s ease;
    }
    .qr-btn-download:hover {
        background: #28208c;
        transform: translateY(-1px);
    }

    .qr-btn-confirm {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        width: 100%;
        background: #f59e0b;
        color: #ffffff;
        border: none;
        padding: 0.82rem 1.25rem;
        border-radius: 999px;
        font-family: 'Inter', sans-serif;
        font-size: 0.88rem;
        font-weight: 700;
        cursor: pointer;
        transition: background 0.2s ease;
    }
    .qr-btn-confirm:hover {
        background: #d97706;
    }
</style>

<div class="qr-wrap">
        <a href="{{ route('profile.denda.index') }}" class="qr-back-btn">
            ← Kembali ke Daftar Denda
        </a>

    <div class="qr-card">
        <div class="qr-badge-header">PEMBAYARAN DENDA · DIGIPUS</div>
        <h1 class="qr-title">Kode QR Pembayaran Denda</h1>
        <p class="qr-book-name">Denda Buku: <strong>{{ $transaksi['judul'] }}</strong></p>

        <div class="qr-amount-pill">
            <small>Total yang Harus Dibayar</small>
            <strong>Rp {{ number_format($transaksi['total'], 0, ',', '.') }}</strong>
        </div>

        <div class="qr-box">
            <canvas id="digipusQrCanvas" width="320" height="320"></canvas>
            <span class="qr-nmid">Ref: {{ $transaksi['kode'] }}</span>
        </div>

        <p class="qr-hint">
            Gunakan kode ini sebagai referensi pembayaran denda. Setelah membayar, tekan tombol di bawah;<br>
            denda tercatat lunas setelah diverifikasi petugas perpustakaan.</p>

        <div class="qr-actions">
            <button type="button" class="qr-btn-download" id="btnDownloadQr">
                ⬇ Unduh QR ke Galeri
            </button>
        </div>

            <form method="POST" action="{{ route('profile.denda.finish', $transaksi['id']) }}">
                @csrf
                <button type="submit" class="qr-btn-confirm">
                    ✓ Saya Sudah Membayar
                </button>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('digipusQrCanvas');
    // QR sungguhan (bisa dipindai) berisi kode referensi + nominal; dibuat oleh resources/js/qr.js
    const isi = @js('DIGIPUS|' . $transaksi['kode'] . '|' . $transaksi['total']);
    window.DigiPusQR(canvas, isi, { width: 320, margin: 2, keepSize: true });

    // Unduh QR sebagai PNG berbingkai
    document.getElementById('btnDownloadQr').addEventListener('click', () => {
        const ex = document.createElement('canvas'); ex.width = 480; ex.height = 600;
        const c = ex.getContext('2d');
        c.fillStyle = '#ffffff'; c.fillRect(0, 0, 480, 600);
        c.fillStyle = '#1a1464'; c.fillRect(0, 0, 480, 95);
        c.fillStyle = '#ffffff'; c.font = 'bold 24px Inter, sans-serif'; c.textAlign = 'center';
        c.fillText('PEMBAYARAN DENDA DIGIPUS', 240, 44);
        c.font = '15px Inter, sans-serif'; c.fillStyle = '#cbd5e1';
        c.fillText(@js($transaksi['judul']), 240, 72);
        c.drawImage(canvas, 80, 125, 320, 320);
        c.fillStyle = '#64748b'; c.font = '14px Inter, sans-serif'; c.fillText('TOTAL TAGIHAN DENDA', 240, 482);
        c.fillStyle = '#1a1464'; c.font = 'bold 30px Inter, sans-serif';
        c.fillText(@js('Rp ' . number_format($transaksi['total'], 0, ',', '.')), 240, 520);
        c.fillStyle = '#94a3b8'; c.font = '13px Inter, sans-serif';
        c.fillText(@js('Ref: ' . $transaksi['kode']), 240, 565);
        const a = document.createElement('a');
        a.download = @js('Denda-DigiPus-' . $transaksi['kode'] . '.png');
        a.href = ex.toDataURL('image/png'); a.click();
    });
});
</script>
@endsection