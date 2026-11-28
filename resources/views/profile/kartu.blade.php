@extends('layouts.profile')
@section('title', 'Kartu Anggota')
@section('page', 'page-kartu')

@section('content')
<section>
    <header class="head head--col">
        <p class="eyebrow">Kartu digital saya</p>
        <h1 class="title-serif title-upper">Kartu Digital Saya</h1>
    </header>

    <div class="kartu-layout">
        <div>
            <div class="id-card" id="member-card">
                <div class="id-card__logo">DigiPus<span>.</span></div>
                <div class="id-card__type">KARTU ANGGOTA</div>

                <div class="id-card__photo">
                    @if ($user['avatar']) <img src="{{ $user['avatar'] }}" alt="Foto anggota">
                    @else <span>{{ strtoupper(mb_substr($user['full_name'], 0, 1)) }}</span> @endif
                </div>

                <div class="id-card__info">
                    <small>Nama Anggota</small>
                    <strong class="id-card__name">{{ $user['full_name'] }}</strong>
                    <small>ID Anggota</small>
                    <strong class="id-card__id">{{ $user['member_id'] }}</strong>
                    <small class="id-card__date">{{ $berlaku ? 'Berlaku sampai ' . $berlaku : 'Dibuat pada ' . $dibuat }}</small>
                </div>

                <div class="id-card__qr"><canvas data-code="{{ $user['member_id'] }}" aria-label="QR kartu anggota"></canvas></div>
            </div>

            <div class="card-actions">
                <button type="button" class="btn btn--orange btn--sm" id="btnDownload">Unduh kartu</button>
                <button type="button" class="btn btn--outline btn--sm" id="btnShare">Bagikan</button>
            </div>
        </div>

        <aside class="howto">
            <h4>Cara menggunakan</h4>
            <ol>
                <li><i>1</i><span>Buka kartu saat datang ke perpustakaan</span></li>
                <li><i>2</i><span>Tunjukkan QR Code ke petugas</span></li>
                <li><i>3</i><span>Petugas memindai untuk mencatat transaksi</span></li>
            </ol>
        </aside>
    </div>
</section>
@endsection
