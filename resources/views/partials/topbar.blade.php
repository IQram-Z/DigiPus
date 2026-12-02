@php
  $tu = auth()->user();
  $unreadNotifCount = $tu
    ? collect(\App\Http\Controllers\NotifikasiController::daftarUntukUser($tu))
        ->where('sudah_dibaca', false)
        ->count()
    : 0;
@endphp
{{--
  [CATATAN ADJUST POSISI TOPBAR]
  - lg:top-[0.25rem]    -> naikkan/turunkan posisi profil & lonceng di desktop (makin kecil angkanya, makin ke atas; misal 0rem / 0.25rem / 0.5rem).
  - lg:right-[2.1875rem] -> geser kiri-kanan dari tepi kanan layar.
--}}
<div class="flex items-center justify-between lg:absolute lg:right-[2.1875rem] lg:top-[0.25rem] lg:z-20 lg:justify-end">
  <button id="menu" type="button" class="grid size-10 place-items-center rounded-xl bg-white/15 text-white lg:hidden" aria-label="Buka menu">
    @include('partials.icons', ['icon' => 'rows', 'cls' => 'size-5'])
  </button>
  <div class="relative flex items-center gap-3 text-white">
    <div class="flex items-center gap-2">
      <a href="{{ route('profile.index') }}" class="flex items-center gap-2.5">
        <img
          src="{{ $tu->fotoUrl() }}"
          alt="{{ $tu->name }}"
          class="size-10 shrink-0 rounded-full border-2 border-white object-cover"
        >
        <span class="hidden max-w-[11rem] truncate font-pop text-sm font-semibold tracking-wide sm:inline">
          {{ $tu->name }}
        </span>
      </a>
      <button id="user-menu-btn" type="button" class="grid size-7 shrink-0 place-items-center rounded-lg text-white/90 transition hover:bg-white/10 hover:text-white" aria-label="Buka menu ringkasan" aria-expanded="false" aria-controls="user-menu">
        @include('partials.icons', ['icon' => 'down', 'cls' => 'size-3 transition-transform duration-200'])
      </button>
    </div>
    {{-- [CATATAN ADJUST ICON NOTIF & BADGE]: ubah size-9 jika ingin ukuran tombol lonceng lebih besar/kecil, atau top/right pada span badge --}}
    <a href="{{ route('notifikasi.index') }}"
       class="relative grid size-9 shrink-0 place-items-center rounded-xl bg-white/10 text-white/95 transition hover:bg-white/20 hover:text-white"
       title="Notifikasi"
       aria-label="Notifikasi">
      @include('partials.icons', ['icon' => 'bell', 'cls' => 'size-[1.125rem]'])
      @if ($unreadNotifCount > 0)
        <span style="position:absolute;top:-3px;right:-3px;min-width:17px;height:17px;padding:0 4px;border-radius:9999px;background:#f59e0b;color:#ffffff;font-family:'Inter',sans-serif;font-size:10px;font-weight:700;line-height:17px;text-align:center;box-shadow:0 2px 6px rgba(0,0,0,0.2);">
          {{ $unreadNotifCount > 99 ? '99+' : $unreadNotifCount }}
        </span>
      @endif
    </a>
    {{-- [CATATAN ADJUST DROPDOWN USER]: sesuaikan top-[2.4rem] jika posisi topbar diubah --}}
    <div id="user-menu" class="invisible absolute right-0 top-[2.4rem] z-30 w-56 origin-top-right scale-90 rounded-2xl bg-white p-4 text-black opacity-0 shadow-2xl transition duration-300">
      <p class="truncate font-pop text-sm font-semibold">{{ $tu->name }}</p>
      <p class="font-pop text-xs text-neutral-500">{{ $tu->roleLabel() }}@if ($tu->anggota) &middot; {{ $tu->anggota->no_anggota }}@endif</p>
      @if ($tu->isAnggota())
        <div class="mt-2 grid grid-cols-3 gap-1 border-y border-neutral-100 py-2 text-center font-pop">
          <div><p class="text-base font-semibold text-ink">{{ $stats['dipinjam'] ?? 0 }}</p><p class="text-[0.5625rem] text-neutral-500">Dipinjam</p></div>
          <div><p class="text-base font-semibold text-ink">{{ $stats['booking'] ?? 0 }}</p><p class="text-[0.5625rem] text-neutral-500">Booking</p></div>
          <div><p class="text-[0.6875rem] font-semibold leading-6 text-amber">Rp {{ number_format($stats['denda'] ?? 0, 0, ',', '.') }}</p><p class="text-[0.5625rem] text-neutral-500">Denda</p></div>
        </div>
      @endif
      <a href="{{ route('profile.edit') }}" class="mt-3 block rounded-xl bg-ink/5 py-2 text-center font-pop text-xs font-semibold text-ink transition hover:bg-ink/10">Profil &amp; kata sandi</a>
      <form method="POST" action="{{ route('logout') }}" class="mt-2">
        @csrf
        <button type="submit" class="w-full rounded-xl bg-ink/5 py-2 font-pop text-xs font-semibold text-ink transition hover:bg-ink hover:text-white">Log out</button>
      </form>
    </div>
  </div>
</div>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const trigger = document.getElementById('user-menu-btn');
    const menu = document.getElementById('user-menu');
    if (!trigger || !menu) return;
    const setOpen = (open) => {
      trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
      menu.classList.toggle('invisible', !open);
      menu.classList.toggle('opacity-0', !open);
      menu.classList.toggle('scale-90', !open);
      menu.classList.toggle('opacity-100', open);
      menu.classList.toggle('scale-100', open);
    };
    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      setOpen(menu.classList.contains('invisible'));
    });
    document.addEventListener('click', (e) => {
      if (!menu.contains(e.target) && !trigger.contains(e.target)) {
        setOpen(false);
      }
    });
  });
</script>