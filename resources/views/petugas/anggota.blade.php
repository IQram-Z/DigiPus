@extends('layouts.staff')
@section('title', $a->user->name)
@section('sub', 'Detail dan verifikasi anggota')
@section('actions')
  <a href="{{ route('petugas.anggota') }}" class="btn-l">Kembali</a>
  <a href="{{ route('qr.kartu', $a) }}" target="_blank" class="btn-l">Cetak kartu</a>
  <a href="{{ route('petugas.transaksi', ['member' => $a->no_anggota]) }}" class="btn-s">Mulai transaksi</a>
@endsection
@section('content')
<div class="grid gap-4 sm:grid-cols-4">
  <x-stat label="No. anggota" :value="$a->no_anggota" icon="card" />
  <x-stat label="Status" :value="ucfirst($a->status_keanggotaan)" icon="shield" :tone="$a->status_keanggotaan === 'aktif' ? 'green' : 'red'" :hint="$a->berlaku_sampai ? 'Berlaku sampai ' . $a->berlaku_sampai->format('d/m/Y') : null" />
  <x-stat label="Dipinjam" :value="count($s['loans'])" icon="book" />
  <x-stat label="Denda belum lunas" :value="'Rp ' . number_format($s['denda'], 0, ',', '.')" icon="wallet" :tone="$s['denda'] ? 'red' : 'green'" />
</div>
<section class="card mt-6">
  <h2 class="ttl">Identitas Anggota</h2>
  <p class="mt-1 text-xs text-neutral-500">Hanya nama lengkap anggota yang dapat diperbarui oleh petugas untuk keperluan cetak kartu anggota.</p>
  <form action="{{ route('petugas.anggota.nama.update', $a) }}" method="POST" class="mt-4 flex flex-wrap items-end gap-3">
    @csrf
    @method('PATCH')
    <div class="min-w-[240px] flex-1">
      <label for="petugas_nama_lengkap" class="block text-xs font-semibold text-neutral-700">Nama lengkap</label>
      <input id="petugas_nama_lengkap"
             type="text"
             name="nama_lengkap"
             value="{{ old('nama_lengkap', $a->user->name) }}"
             required
             maxlength="60"
             class="mt-1.5 w-full rounded-xl border border-neutral-300 bg-white px-3.5 py-2 text-sm text-neutral-900 focus:border-neutral-500 focus:outline-none">
      @error('nama_lengkap')
        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
      @enderror
    </div>
    <button type="submit" class="btn-s">Simpan nama</button>
  </form>
</section>
<div class="mt-6 grid gap-6 xl:grid-cols-2">
  <section class="card"><h2 class="ttl">Sedang dipinjam</h2><div class="mt-3 space-y-2">
    @forelse ($s['loans'] as $l)
      <div class="flex items-center justify-between gap-3 rounded-xl bg-neutral-50 px-4 py-3"><p class="min-w-0 truncate font-semibold">{{ $l['title'] }}</p><x-badge :tone="$l['late'] ? 'red' : 'green'">{{ $l['late'] ? 'Terlambat · ' : '' }}{{ $l['due'] }}</x-badge></div>
    @empty <p class="rounded-xl bg-neutral-50 px-4 py-6 text-center text-sm text-neutral-500">Tidak ada.</p> @endforelse
  </div></section>
  <section class="card"><h2 class="ttl">Booking aktif</h2><div class="mt-3 space-y-2">
    @forelse ($s['bookings'] as $b)
      <div class="flex items-center justify-between gap-3 rounded-xl bg-neutral-50 px-4 py-3"><p class="min-w-0 truncate font-semibold">{{ $b['title'] }}</p><x-badge tone="amber">{{ ucfirst($b['status']) }}{{ $b['code'] ? ' · ' . $b['code'] : '' }}</x-badge></div>
    @empty <p class="rounded-xl bg-neutral-50 px-4 py-6 text-center text-sm text-neutral-500">Tidak ada.</p> @endforelse
  </div></section>
  <section class="card xl:col-span-2"><h2 class="ttl">Riwayat terakhir</h2><div class="mt-3 grid gap-2 sm:grid-cols-2">
    @forelse ($riwayat as $p)
      <div class="flex items-center justify-between gap-3 rounded-xl bg-neutral-50 px-4 py-3"><p class="min-w-0 truncate font-semibold">{{ $p->eksemplar->buku->judul }}</p><p class="shrink-0 text-xs text-neutral-500">{{ $p->tgl_pinjam->format('d/m/Y') }}</p></div>
    @empty <p class="rounded-xl bg-neutral-50 px-4 py-6 text-center text-sm text-neutral-500 sm:col-span-2">Belum ada riwayat.</p> @endforelse
  </div></section>
</div>
@endsection