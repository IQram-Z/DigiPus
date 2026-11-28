@php
    $initial = strtoupper(mb_substr($user['name'], 0, 1));
    $pad = fn ($n) => str_pad($n, 2, '0', STR_PAD_LEFT);
@endphp
<aside class="sidebar">
    <a class="logo" href="{{ route('profile.index') }}">DigiPus<span>.</span></a>

    <div class="avatar-wrap">
        <div class="avatar" id="avatar">
            @if ($user['avatar']) <img src="{{ $user['avatar'] }}" alt="Foto profil">
            @else <span>{{ $initial }}</span> @endif
        </div>
        <button type="button" class="avatar__cam" data-avatar-trigger aria-label="Ganti foto profil"><svg class="ic"><use href="#i-camera"/></svg></button>
        <input type="file" id="avatarInput" accept="image/*" hidden>
    </div>

    <h2 class="uname" id="uName">{{ strtoupper($user['name']) }}</h2>
    @if(!empty($user['full_name']) && $user['full_name'] !== $user['name'])
        <p style="margin: -4px 0 6px; font-size: 0.9rem; font-weight: 500; color: rgba(255, 255, 255, 0.85);">
            {{ $user['full_name'] }}
        </p>
    @endif
    <p class="member-id">ID Member : {{ $user['member_id'] }}</p>
    <span class="badge-active">{{ $user['status'] === 'aktif' ? 'Active member' : ucfirst($user['status']) . ' member' }}</span>
    @if($user['bio'])<p class="bio" id="uBio">{{ $user['bio'] }}</p>@endif

    <div class="stats">
        <div><b data-stat="dibaca">{{ $pad($stats['dibaca']) }}</b><small>Dibaca</small></div>
        <div><b data-stat="dipinjam">{{ $pad($stats['dipinjam']) }}</b><small>Dipinjam</small></div>
        <div><b data-stat="booking">{{ $pad($stats['booking']) }}</b><small>Booking</small></div>
    </div>

    <a href="{{ route('profile.edit') }}" class="btn btn--orange">Edit Profil</a>
    <button type="button" class="btn btn--ghost btn--block" data-modal-open="modal-settings"><svg class="ic"><use href="#i-gear"/></svg> Pengaturan</button>

    @if (Route::has('logout'))
        <form method="POST" action="{{ route('logout') }}" class="logout">
            @csrf
            <button type="submit"><svg class="ic"><use href="#i-logout"/></svg> Log out</button>
        </form>
    @else
        <a href="#" class="logout"><button type="button"><svg class="ic"><use href="#i-logout"/></svg> Log out</button></a>
    @endif
</aside>