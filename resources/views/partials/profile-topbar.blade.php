@php
    $profilHref   = Route::has('profile.index') ? route('profile.index') : url('/profil');
    $profilActive = request()->routeIs('profile.index') || request()->is('profil', 'profile');

    $nav = [
        ['Discover',      Route::has('dashboard') ? route('dashboard') : url('/dashboard'), false],
        ['Peminjaman',    route('profile.peminjaman'), request()->routeIs('profile.peminjaman')],
        ['Kartu Anggota', route('profile.kartu'),      request()->routeIs('profile.kartu')],
        ['Profil',        $profilHref,                   $profilActive],
    ];
@endphp
<nav class="topbar" aria-label="Navigasi utama">
    @foreach ($nav as [$label, $href, $active])
        <a href="{{ $href }}" class="topbar__link {{ $active ? 'is-active' : '' }}" @if($active) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>