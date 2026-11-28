@extends('layouts.page')
@section('title', 'Statistik')
@section('heading', 'Statistik')
@section('sub', 'Buku populer, paling banyak dipinjam, dan rating tertinggi · diperbarui setiap minggu')
@section('body')
@php
  $judul = ['populer' => 'Buku Populer', 'dipinjam' => 'Paling Banyak Dipinjam', 'rating' => 'Rating Tertinggi'];
  $kosong = ['populer' => 'Belum ada data populer.', 'dipinjam' => 'Belum ada buku yang dipinjam.', 'rating' => 'Belum ada rating.'];
@endphp
<div class="item-in">
  <div class="st-tabs" role="tablist" aria-label="Jenis statistik">
    @foreach ($judul as $k => $label)
      <button type="button" class="st-tab" role="tab" data-tab="{{ $k }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button>
    @endforeach
  </div>
  <p class="st-note">Periode minggu ini: {{ $periode }}</p>
</div>
 
@foreach ($judul as $k => $label)
  <section class="st-panel" data-panel="{{ $k }}" role="tabpanel" @unless ($loop->first) hidden @endunless>
    @if (count($tabs[$k] ?? []))
      <div class="st-list">
        @foreach ($tabs[$k] as $b)
          <a href="{{ $b['url'] }}" class="st-row item-in" style="--i:{{ $loop->index }}">
            <span class="st-rank">{{ $b['rank'] }}</span>
            <span class="st-cover"><img src="{{ $b['cover'] }}" alt="Sampul {{ $b['title'] }}" loading="lazy"></span>
            <span class="st-body"><strong>{{ $b['title'] }}</strong><small>{{ $b['author'] }} &middot; {{ $b['cat'] }}</small></span>
            <span class="st-chip">{{ $b['label'] }}</span>
          </a>
        @endforeach
      </div>
    @else
      <p class="st-empty">{{ $kosong[$k] }}</p>
    @endif
  </section>
@endforeach
@endsection
 
@push('scripts')
<script>
(() => {
  const tabs = [...document.querySelectorAll('.st-tab')], panels = [...document.querySelectorAll('.st-panel')];
  const show = (k, push) => {
    if (!panels.some((p) => p.dataset.panel === k)) k = tabs[0].dataset.tab;
    tabs.forEach((t) => t.setAttribute('aria-selected', t.dataset.tab === k ? 'true' : 'false'));
    panels.forEach((p) => {
      const on = p.dataset.panel === k;
      p.hidden = !on;
      if (on) p.querySelectorAll('.st-row').forEach((r, i) => { r.style.animation = 'none'; r.offsetWidth; r.style.animation = ''; r.style.setProperty('--i', i); });
    });
    if (push) history.replaceState(null, '', '#' + k);
  };
  tabs.forEach((t) => t.addEventListener('click', () => show(t.dataset.tab, true)));
  show(location.hash.slice(1), false);
})();
</script>
@endpush