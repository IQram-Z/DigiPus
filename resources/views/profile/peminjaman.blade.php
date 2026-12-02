@extends('layouts.profile')
@section('title', 'Peminjaman')
@section('page', 'page-peminjaman')
@php
    $label = ['dibaca' => 'Dibaca', 'dipinjam' => 'Dipinjam', 'terlambat' => 'Terlambat', 'booking' => 'Booking', 'kembali' => 'Dikembalikan'];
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
        gap: 1rem !important;
        margin-bottom: 1.5rem;
    }
    /* 2. Atur ruang dalam (padding atas-bawah & kiri-kanan) setiap kartu */
    .summary .stat-card {
        padding: 1.5rem 1.15rem !important;
        min-height: unset !important;
        display: flex !important;
        flex-direction: column;
        justify-content: center;
    }
    /* 3. Atur ukuran font angka agar muat 1 baris */
    .summary .stat-card b {
        font-size: 1.5rem !important;
        white-space: nowrap;
        line-height: 1.2;
        margin-bottom: 0.35rem;
    }
    /* 4. Atur ukuran font label kecil di bawah angka */
    .summary .stat-card small {
        font-size: 0.7rem !important;
        letter-spacing: 0.04em;
    }

    .row-action-btn {
        border: none;
        padding: 0.36rem 0.8rem;
        border-radius: 8px;
        font-family: 'Inter', sans-serif;
        font-size: 0.74rem;
        font-weight: 600;
        cursor: pointer;
        transition: background .15s ease, transform .12s ease;
    }
    .row-action-btn:active {
        transform: scale(0.97);
    }
    .row-action-btn--done {
        background: #dcfce7;
        color: #166534;
    }
    .row-action-btn--done:hover {
        background: #bbf7d0;
    }
    .row-action-btn--cancel {
        background: #fee2e2;
        color: #991b1b;
    }
    .row-action-btn--cancel:hover {
        background: #fecaca;
    }

    /* Tampilan khusus saat mode kartu "Dibaca" aktif */
    .loans.is-dibaca-mode .col-tempo,
    .loans.is-dibaca-mode .col-status-umum {
        display: none;
    }
    .loans:not(.is-dibaca-mode) .col-status-dibaca,
    .loans:not(.is-dibaca-mode) .col-konfirmasi {
        display: none;
    }

    /* Popup Verifikasi Selesai Baca */
    .confirm-backdrop {
        position: fixed;
        inset: 0;
        z-index: 999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 1rem;
        background: rgba(15, 10, 58, 0.48);
        backdrop-filter: blur(2px);
    }
    .confirm-backdrop.is-open {
        display: flex;
    }
    .confirm-modal {
        width: 100%;
        max-width: 24rem;
        border-radius: 18px;
        background: #ffffff;
        padding: 1.4rem 1.5rem;
        box-shadow: 0 20px 44px rgba(15, 10, 58, 0.24);
        border: 1px solid #eceef7;
        font-family: 'Inter', sans-serif;
    }
    .confirm-title {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 700;
        color: #1a1464;
    }
    .confirm-desc {
        margin: 0.5rem 0 0;
        font-size: 0.85rem;
        line-height: 1.55;
        color: #5b5975;
    }
    .confirm-book {
        font-weight: 700;
        color: #1a1464;
    }
    .confirm-actions {
        margin-top: 1.25rem;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 0.6rem;
    }
    .confirm-btn {
        border: none;
        border-radius: 9px;
        padding: 0.48rem 0.95rem;
        font-family: 'Inter', sans-serif;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
        transition: background .15s ease;
    }
    .confirm-btn--ghost {
        background: #f1f2f8;
        color: #3a3852;
    }
    .confirm-btn--ghost:hover {
        background: #e4e6f2;
    }
    .confirm-btn--primary {
        background: #1a1464;
        color: #ffffff;
    }
    .confirm-btn--primary:hover {
        background: #271e8c;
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
        <div class="stat-card" data-filter="dibaca" style="width: 100%; box-sizing: border-box;">
            <b>{{ $ringkas['dibaca'] }}</b>
            <small>Dibaca</small>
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
                    <tr>
                        <th>Buku</th>
                        <th>Tanggal Pinjam</th>
                        <th class="col-tempo">Jatuh Tempo</th>
                        <th class="col-status-dibaca">Status</th>
                        <th class="col-konfirmasi">Konfirmasi</th>
                        <th class="col-status-umum">Status</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($riwayat as $r)
                    @php
                        $filterGroup = match($r['status']) {
                            'dibaca'              => 'dibaca',
                            'booking', 'dipinjam', 'terlambat' => 'booking',
                            'kembali'             => 'kembali',
                            default               => $r['status'],
                        };
                    @endphp
                    <tr data-status="{{ $r['status'] }}" data-filter-group="{{ $filterGroup }}">
                        <td>
                            <div class="loan-book">
                                @include('partials.book-cover', ['book' => $r, 'class' => 'thumb'])
                                <div><strong>{{ $r['title'] }}</strong><small>{{ $r['author'] }}</small></div>
                            </div>
                        </td>
                        <td class="muted">{{ $r['pinjam'] }}</td>
                        <td class="muted col-tempo">{{ $r['tempo'] }}</td>
                        <td class="col-status-dibaca">
                            <span class="tag tag--{{ $r['status'] }}">{{ $label[$r['status']] ?? ucfirst($r['status']) }}</span>
                        </td>
                        <td class="col-konfirmasi">
                            @if (($r['aksi']['type'] ?? null) === 'selesai_baca' && !empty($r['aksi']['session_id']))
                                <form action="{{ route('baca.selesai', $r['aksi']['session_id']) }}"
                                      method="POST"
                                      class="js-selesai-form"
                                      data-book-title="{{ $r['title'] }}"
                                      style="display:inline;">
                                    @csrf
                                    <button type="button" class="row-action-btn row-action-btn--done js-open-confirm">Selesai</button>
                                </form>
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td class="col-status-umum">
                            <div style="display:flex;align-items:center;gap:0.45rem;flex-wrap:wrap;">
                                <span class="tag tag--{{ $r['status'] }}">{{ $label[$r['status']] ?? ucfirst($r['status']) }}</span>
                                @if (($r['aksi']['type'] ?? null) === 'batal_booking' && !empty($r['aksi']['booking_id']))
                                    <form action="{{ route('booking.destroy', $r['aksi']['booking_id']) }}" method="POST" style="display:inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="row-action-btn row-action-btn--cancel">Batal</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted" style="text-align:center;padding:2rem 0">Belum ada riwayat peminjaman.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

<div id="selesaiConfirmModal" class="confirm-backdrop" role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle" aria-hidden="true">
    <div class="confirm-modal">
        <h2 id="confirmModalTitle" class="confirm-title">Konfirmasi Selesai Baca</h2>
        <p class="confirm-desc">
            Apakah kamu yakin sudah selesai membaca <span id="confirmBookTitle" class="confirm-book">buku ini</span>? Buku akan dipindahkan ke tab <strong>Sudah dibaca</strong>.
        </p>
        <div class="confirm-actions">
            <button type="button" id="cancelSelesaiBtn" class="confirm-btn confirm-btn--ghost">Batal</button>
            <button type="button" id="acceptSelesaiBtn" class="confirm-btn confirm-btn--primary">Ya, Selesai</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.stat-card[data-filter]');
    const table = document.getElementById('loansTable');
    const rows  = document.querySelectorAll('#loansTable tbody tr[data-filter-group]');
    let activeFilter = null;

    cards.forEach(card => {
        card.addEventListener('click', () => {
            const filter = card.dataset.filter;
            activeFilter = (activeFilter === filter) ? null : filter;
            cards.forEach(c => c.classList.toggle('is-active', c.dataset.filter === activeFilter));
            table?.classList.toggle('is-dibaca-mode', activeFilter === 'dibaca');
            rows.forEach(row => {
                const group = row.dataset.filterGroup;
                row.style.display = (!activeFilter || group === activeFilter) ? '' : 'none';
            });
        });
    });

    const modal      = document.getElementById('selesaiConfirmModal');
    const titleEl    = document.getElementById('confirmBookTitle');
    const cancelBtn  = document.getElementById('cancelSelesaiBtn');
    const acceptBtn  = document.getElementById('acceptSelesaiBtn');
    let pendingForm  = null;

    const closeModal = () => {
        if (!modal) return;
        modal.classList.remove('is-open');
        modal.setAttribute('aria-hidden', 'true');
        pendingForm = null;
    };

    document.querySelectorAll('.js-open-confirm').forEach(btn => {
        btn.addEventListener('click', () => {
            const form = btn.closest('form.js-selesai-form');
            if (!form || !modal) return;
            pendingForm = form;
            const bookName = form.dataset.bookTitle || 'buku ini';
            if (titleEl) titleEl.textContent = `"${bookName}"`;
            modal.classList.add('is-open');
            modal.setAttribute('aria-hidden', 'false');
        });
    });

    cancelBtn?.addEventListener('click', closeModal);

    modal?.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal?.classList.contains('is-open')) {
            closeModal();
        }
    });

    acceptBtn?.addEventListener('click', () => {
        if (!pendingForm) return;
        const formToSubmit = pendingForm;
        pendingForm = null;
        formToSubmit.submit();
    });
});
</script>
@endsection