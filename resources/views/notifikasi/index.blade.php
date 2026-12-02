@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<style>
  .notif-page {
    position: relative;
    min-height: 100vh;
    overflow-x: clip;
    background: #ffffff;
    font-family: 'Inter', sans-serif;
  }
  /* [CATATAN ADJUST BANNER]:
     - padding-top: jarak atas banner sebelum judul
     - padding-bottom: tinggi area biru di bawah hero (sebelum panel putih overlap)
  */
  .notif-banner {
    position: relative;
    background: #2b149e;
    border-bottom-left-radius: 4.4rem;
    padding: 1.15rem 1.25rem 4.75rem;
    color: #ffffff;
    overflow: hidden;
  }
  @media (min-width: 1024px) {
    .notif-banner {
      padding: 1.25rem 2.1875rem 5.15rem 5.125rem;
    }
    .notif-banner::after {
      content: "";
      position: absolute;
      inset: 0 0 0 auto;
      width: 24%;
      background: #13084e;
      pointer-events: none;
      z-index: 0;
    }
  }
  .notif-inner {
    position: relative;
    z-index: 1;
    max-width: 1120px;
    margin: 0 auto;
  }
  /* [CATATAN ADJUST HERO]: ubah margin-top jika ingin judul "Notifikasi" lebih naik/turun dari topbar */
  .notif-hero {
    margin-top: 0.35rem;
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
  }
  .notif-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.25rem 0.7rem;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.14);
    color: #ffffff;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
  }
  .notif-title {
    margin: 0.55rem 0 0;
    font-size: 2rem;
    font-weight: 800;
    line-height: 1.15;
    letter-spacing: -0.02em;
    color: #ffffff;
  }
  @media (min-width: 640px) {
    .notif-title {
      font-size: 2.35rem;
    }
  }
  .notif-sub {
    margin: 0.4rem 0 0;
    max-width: 42rem;
    font-size: 0.88rem;
    line-height: 1.55;
    color: rgba(255, 255, 255, 0.84);
  }
  .notif-mark-all-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    border: none;
    background: #f7941d;
    color: #ffffff;
    border-radius: 10px;
    padding: 0.65rem 1.15rem;
    font-family: 'Inter', sans-serif;
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 8px 18px rgba(19, 8, 78, 0.22);
    transition: background .15s ease, transform .15s ease;
  }
  .notif-mark-all-btn:hover {
    background: #e2820d;
    transform: translateY(-1px);
  }
  /* [CATATAN ADJUST OVERLAP PANEL]: margin-top negatif mengatur seberapa tinggi panel putih naik menimpa banner biru */
  .notif-content-wrap {
    max-width: 1120px;
    margin: -3.25rem auto 0;
    padding: 0 1.25rem 3.5rem;
    position: relative;
    z-index: 10;
  }
  @media (min-width: 1024px) {
    .notif-content-wrap {
      padding: 0 2.1875rem 4rem 5.125rem;
    }
  }
  .notif-panel {
    background: #ffffff;
    border: 1px solid #e6e8f4;
    border-radius: 22px;
    padding: 1.35rem;
    box-shadow: 0 12px 30px rgba(19, 8, 78, 0.08);
  }
  @media (min-width: 640px) {
    .notif-panel {
      padding: 1.65rem;
    }
  }
  .notif-toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    padding-bottom: 1.15rem;
    border-bottom: 1px solid #eef0f8;
  }
  .notif-tabs {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
  }
  .notif-tab {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.48rem 0.92rem;
    border-radius: 999px;
    font-size: 0.78rem;
    font-weight: 600;
    text-decoration: none;
    color: #433e6e;
    background: #f4f5fb;
    border: 1px solid transparent;
    transition: all .15s ease;
  }
  .notif-tab:hover {
    background: #e9ecf9;
    color: #13084e;
  }
  .notif-tab.is-active {
    background: #13084e;
    color: #ffffff;
    box-shadow: 0 6px 14px rgba(19, 8, 78, 0.18);
  }
  .notif-tab-count {
    font-size: 0.7rem;
    font-weight: 700;
    padding: 0.08rem 0.46rem;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.18);
  }
  .notif-tab:not(.is-active) .notif-tab-count {
    background: #ffffff;
    color: #13084e;
    border: 1px solid #e2e6f3;
  }
  .notif-status-note {
    font-size: 0.78rem;
    color: #676582;
  }
  .notif-list {
    margin-top: 1.15rem;
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
  }
  .notif-item {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 1rem;
    flex-wrap: wrap;
    padding: 1.05rem 1.2rem;
    border-radius: 18px;
    border: 1px solid #eceef7;
    background: #ffffff;
    transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease;
  }
  .notif-item:hover {
    border-color: #cfd5f2;
    box-shadow: 0 8px 20px rgba(19, 8, 78, 0.05);
  }
  .notif-item.is-unread {
    background: #fafaff;
    border-left: 4px solid #f7941d;
    border-color: #dce2f8;
    border-left-color: #f7941d;
  }
  .notif-item.is-read {
    background: #fafbfe;
    opacity: 0.88;
  }
  .notif-item-main {
    display: flex;
    align-items: flex-start;
    gap: 0.95rem;
    flex: 1;
    min-width: 240px;
  }
  .notif-icon-box {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    display: grid;
    place-items: center;
    flex-shrink: 0;
    margin-top: 0.1rem;
  }
  .notif-icon-box--amber  { background: #fef3c7; color: #d97706; }
  .notif-icon-box--danger { background: #fee2e2; color: #b91c1c; }
  .notif-icon-box--success{ background: #dcfce7; color: #15803d; }
  .notif-icon-box--navy   { background: #eceeff; color: #2b149e; }
  .notif-meta-row {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
  }
  .notif-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.18rem 0.6rem;
    border-radius: 999px;
    font-size: 0.69rem;
    font-weight: 700;
  }
  .notif-badge--amber  { background: #fef3c7; color: #b45309; }
  .notif-badge--danger { background: #fee2e2; color: #b91c1c; }
  .notif-badge--success{ background: #dcfce7; color: #15803d; }
  .notif-badge--navy   { background: #eceeff; color: #2b149e; }
  .notif-new-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.15rem 0.5rem;
    border-radius: 999px;
    background: #fff4e6;
    border: 1px solid #ffd8a8;
    color: #d97706;
    font-size: 0.67rem;
    font-weight: 700;
  }
  .notif-time {
    font-size: 0.74rem;
    color: #74728e;
  }
  .notif-item-title {
    margin: 0.4rem 0 0;
    font-size: 0.96rem;
    font-weight: 700;
    color: #13084e;
    line-height: 1.35;
  }
  .notif-item-desc {
    margin: 0.28rem 0 0;
    font-size: 0.84rem;
    line-height: 1.55;
    color: #54526e;
  }
  .notif-item-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    align-self: center;
  }
  .notif-link-btn {
    display: inline-flex;
    align-items: center;
    padding: 0.48rem 0.92rem;
    border-radius: 10px;
    background: #13084e;
    color: #ffffff;
    font-size: 0.77rem;
    font-weight: 600;
    text-decoration: none;
    transition: background .15s ease, transform .12s ease;
  }
  .notif-link-btn:hover {
    background: #2b149e;
    transform: translateY(-1px);
  }
  .notif-read-btn {
    border: 1px solid #d6daf0;
    background: #ffffff;
    color: #13084e;
    border-radius: 10px;
    padding: 0.46rem 0.82rem;
    font-family: 'Inter', sans-serif;
    font-size: 0.76rem;
    font-weight: 600;
    cursor: pointer;
    transition: background .15s ease, border-color .15s ease;
  }
  .notif-read-btn:hover {
    background: #f2f4fc;
    border-color: #b7bfe3;
  }
  .notif-empty {
    padding: 3rem 1.25rem;
    text-align: center;
    border-radius: 18px;
    background: #f9fafe;
    border: 1px dashed #dce1f4;
  }
  .notif-empty-title {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    color: #13084e;
  }
  .notif-empty-desc {
    margin: 0.35rem auto 1.15rem;
    max-width: 28rem;
    font-size: 0.84rem;
    color: #676582;
    line-height: 1.5;
  }
</style>

@php
  $tabs = [
    'semua'     => 'Semua',
    'belum'     => 'Belum dibaca',
    'pengingat' => 'Pengingat & Sesi',
    'denda'     => 'Denda',
    'booking'   => 'Booking',
    'koleksi'   => 'Buku Baru',
  ];
@endphp

<div class="notif-page">
  <div class="notif-banner">
    <div class="notif-inner">
      @include('partials.topbar')

      <div class="notif-hero">
        <div>
          <span class="notif-eyebrow">Pusat Informasi DigiPus</span>
          <h1 class="notif-title">Notifikasi</h1>
          <p class="notif-sub">Pantau sisa waktu pinjaman, denda berjalan, status booking buku, sesi baca di tempat, dan koleksi terbaru perpustakaan.</p>
        </div>
        @if ($counts['belum'] > 0)
          <form action="{{ route('notifikasi.baca.semua') }}" method="POST">
            @csrf
            <button type="submit" class="notif-mark-all-btn">
              <span>Tandai semua dibaca ({{ $counts['belum'] }})</span>
            </button>
          </form>
        @endif
      </div>
    </div>
  </div>

  <div class="notif-content-wrap">
    <section class="notif-panel">
      <div class="notif-toolbar">
        <div class="notif-tabs">
          @foreach ($tabs as $key => $labelTab)
            <a href="{{ route('notifikasi.index', $key === 'semua' ? [] : ['filter' => $key]) }}"
               class="notif-tab {{ $filter === $key ? 'is-active' : '' }}">
              <span>{{ $labelTab }}</span>
              <span class="notif-tab-count">{{ $counts[$key] ?? 0 }}</span>
            </a>
          @endforeach
        </div>
        <span class="notif-status-note">
          <strong>{{ $counts['belum'] }}</strong> belum dibaca dari <strong>{{ $counts['semua'] }}</strong> pesan
        </span>
      </div>

      <div class="notif-list">
        @forelse ($notifications as $n)
          @php
            $tone = in_array($n['tone'] ?? '', ['amber', 'danger', 'success', 'navy'], true) ? $n['tone'] : 'navy';
            $kat  = $n['kategori'] ?? 'pengingat';
          @endphp
          <article class="notif-item {{ $n['sudah_dibaca'] ? 'is-read' : 'is-unread' }}">
            <div class="notif-item-main">
              <div class="notif-icon-box notif-icon-box--{{ $tone }}" aria-hidden="true">
                @if ($kat === 'denda')
                  <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                @elseif ($kat === 'booking')
                  <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                @elseif ($kat === 'koleksi')
                  <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                @else
                  <svg xmlns="http://www.w3.org/2000/svg" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                @endif
              </div>

              <div>
                <div class="notif-meta-row">
                  <span class="notif-badge notif-badge--{{ $tone }}">{{ $n['label'] }}</span>
                  @if (! $n['sudah_dibaca'])
                    <span class="notif-new-pill">Baru</span>
                  @endif
                  <span class="notif-time">{{ $n['waktu'] }}</span>
                </div>
                <h2 class="notif-item-title">{{ $n['judul'] }}</h2>
                <p class="notif-item-desc">{{ $n['pesan'] }}</p>
              </div>
            </div>

            <div class="notif-item-actions">
              @if (! empty($n['url']))
                <a href="{{ $n['url'] }}" class="notif-link-btn">{{ $n['cta'] ?? 'Buka' }}</a>
              @endif
              @if (! $n['sudah_dibaca'])
                <form action="{{ route('notifikasi.baca') }}" method="POST" style="display:inline;">
                  @csrf
                  <input type="hidden" name="key" value="{{ $n['key'] }}">
                  <button type="submit" class="notif-read-btn">Tandai dibaca</button>
                </form>
              @endif
            </div>
          </article>
        @empty
          <div class="notif-empty">
            <h2 class="notif-empty-title">Tidak ada notifikasi di kategori ini</h2>
            <p class="notif-empty-desc">Semua pesan pada filter ini sudah kosong atau selesai ditangani. Kamu bisa kembali menjelajah katalog atau cek halaman lain.</p>
            <a href="{{ route('dashboard') }}" class="notif-link-btn">Kembali ke Discover</a>
          </div>
        @endforelse
      </div>
    </section>
  </div>
</div>
@endsection