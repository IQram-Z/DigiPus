@extends('layouts.app')
@section('title', 'QR Scan')
@section('content')
<style>
  .member-digital-card {
    position: relative;
    overflow: hidden;
    width: 100%;
    max-width: 440px;
    aspect-ratio: 1.586 / 1;
    border-radius: 18px;
    background: linear-gradient(125deg, #251c8f 0%, #171066 62%, #110b4c 100%);
    color: #ffffff;
    box-shadow: 0 12px 24px rgba(25, 17, 99, 0.22);
    display: flex;
    flex-direction: column;
  }
  .member-digital-card::before {
    content: "";
    position: absolute;
    top: -48px;
    right: -36px;
    width: 155px;
    height: 155px;
    border-radius: 9999px;
    background: rgba(16, 8, 66, 0.65);
    pointer-events: none;
  }
  .member-digital-card::after {
    content: "";
    position: absolute;
    bottom: -44px;
    left: -28px;
    width: 104px;
    height: 104px;
    border-radius: 9999px;
    background: #f59e0b;
    pointer-events: none;
  }
  .member-digital-inner {
    position: relative;
    z-index: 1;
    padding: 18px 20px;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
  }
  .member-card-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
  }
  .member-card-body {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
  }
  .member-card-identity {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 0;
    flex: 1;
  }
  .member-card-photo {
    width: 68px;
    height: 86px;
    border-radius: 10px;
    border: 2px solid rgba(255, 255, 255, 0.28);
    object-fit: cover;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
  }
  .member-card-qr-box {
    width: 88px;
    height: 88px;
    padding: 6px;
    border-radius: 12px;
    background: #ffffff;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .member-card-qr-box canvas {
    width: 76px !important;
    height: 76px !important;
    display: block;
  }
</style>
<div id="scan-root" data-staff="0" data-member="{{ $member ? 1 : 0 }}" data-join="{{ route('member.join') }}" class="relative min-h-screen overflow-x-clip">
  <div class="absolute inset-x-0 top-0 h-[17rem] overflow-hidden rounded-bl-[4.4rem] bg-royal">
    <div class="absolute inset-y-0 right-0 hidden w-[24%] bg-ink lg:block"></div>
  </div>
  <div class="relative px-5 pb-16 pt-5 lg:pl-[5.125rem] lg:pr-[2.1875rem] lg:pt-[3.625rem]">
    @include('partials.topbar')
    <h1 class="rise mt-7 text-[2.125rem] font-semibold leading-none text-white lg:mt-0">QR Scan</h1>
    <p class="rise mt-2 text-sm text-white/70" style="--i:1">Pindai QR buku tersedia untuk mulai atau menyelesaikan sesi baca di tempat{{ $member ? ' atau lihat kartu anggota kamu' : '' }}</p>
    <div class="mt-8 grid items-start gap-7 lg:grid-cols-[minmax(0,25rem)_minmax(0,1fr)]">
      @include('partials.scanner-camera', ['qrLink' => false])
      <div class="space-y-6">
        @include('partials.scanner-result', ['mode' => $member ? 'member' : 'visitor'])
        <section class="rise member-digital-card" style="--i:4">
          <div class="member-digital-inner">
            <div class="member-card-top">
              <p style="font-size: 20px; font-weight: 700; line-height: 1; color: #ffffff; margin: 0;">DigiPus<span style="color: #f59e0b;">.</span></p>
              <p style="font-size: 10px; font-weight: 600; letter-spacing: 0.16em; text-transform: uppercase; color: rgba(255,255,255,0.78); margin: 0;">KARTU ANGGOTA</p>
            </div>
            @if ($member)
              <div class="member-card-body">
                <div class="member-card-identity">
                  <img
                    src="{{ $avatar }}"
                    alt="{{ $nama }}"
                    class="member-card-photo"
                  >
                  <div style="min-width: 0;">
                    <p style="font-size: 10px; color: rgba(255,255,255,0.72); margin: 0;">Nama Anggota</p>
                    <p style="font-size: 16px; font-weight: 700; color: #ffffff; margin: 1px 0 0; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ $nama }}</p>
                    <p style="font-size: 10px; color: rgba(255,255,255,0.72); margin: 6px 0 0;">ID Anggota</p>
                    <p style="font-size: 14px; font-weight: 800; letter-spacing: 0.04em; color: #ffffff; margin: 1px 0 0; line-height: 1.2;">{{ $noAnggota }}</p>
                    @if ($berlaku)
                      <p style="font-size: 10px; color: rgba(255,255,255,0.78); margin: 5px 0 0;">Berlaku sampai {{ $berlaku->format('d M Y') }}</p>
                    @endif
                  </div>
                </div>
                <div class="member-card-qr-box">
                  <canvas data-code="{{ $noAnggota }}"></canvas>
                </div>
              </div>
            @else
              <p style="margin-top: 10px; font-size: 12.5px; color: rgba(255,255,255,0.82);">Kamu masih berstatus pengunjung. Kartu anggota digital (dengan QR) dibuat setelah akunmu diverifikasi dan didaftarkan sebagai anggota.</p>
              <a href="{{ route('member.join') }}" class="btn-o mt-3 !h-[2.4rem] !w-auto px-4 !text-xs">Ajukan keanggotaan</a>
            @endif
          </div>
        </section>
      </div>
    </div>
  </div>
</div>
@push('scripts') @vite('resources/js/scan.js') @endpush
@endsection