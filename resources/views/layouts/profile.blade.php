<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Profil') · DigiPus</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/profile.css') }}">
    @vite(['resources/js/qr.js'])
</head>
<body class="@yield('page')">
@if(session('toast'))
<style>
    @keyframes dpPopIn {
        from { opacity: 0; transform: translate(-50%, 20px) scale(0.95); }
        to   { opacity: 1; transform: translate(-50%, 0) scale(1); }
    }
    @keyframes dpPopOut {
        from { opacity: 1; transform: translate(-50%, 0) scale(1); }
        to   { opacity: 0; transform: translate(-50%, 16px) scale(0.95); }
    }
    .dp-popup-toast {
        position: fixed;
        bottom: 28px;
        left: 50%;
        transform: translateX(-50%);
        z-index: 9999;
        display: inline-flex;
        align-items: center;
        gap: 0.55rem;
        background: #1a1464;
        color: #ffffff;
        padding: 0.8rem 1.4rem;
        border-radius: 999px;
        font-family: 'Inter', sans-serif;
        font-size: 0.88rem;
        font-weight: 600;
        box-shadow: 0 12px 28px rgba(26, 20, 100, 0.28);
        border: 1px solid rgba(255, 255, 255, 0.14);
        animation: dpPopIn 0.35s cubic-bezier(0.22, 1, 0.36, 1) forwards;
    }
    .dp-popup-toast.hide {
        animation: dpPopOut 0.35s ease forwards;
    }
    .dp-popup-dot {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: #10b981;
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.72rem;
        font-weight: 800;
    }
</style>

<div class="dp-popup-toast" id="dpPopupToast" role="status">
    <span class="dp-popup-dot">✓</span>
    <span>{{ session('toast') }}</span>
</div>

<script>
    setTimeout(() => {
        const toast = document.getElementById('dpPopupToast');
        if (toast) {
            toast.classList.add('hide');
            setTimeout(() => toast.remove(), 350);
        }
    }, 3000); // Hilang otomatis setelah 3 detik
</script>
@endif
    @include('partials.profile-icons')

    <div class="shell">
        @include('partials.profile-sidebar')
    
        <main class="main">
            @unless(View::hasSection('hide_topbar'))
                @include('partials.profile-topbar')
            @endunless
            @yield('content')
        </main>
    </div>

    {{-- Modal: Pengaturan --}}
    <div class="modal" id="modal-settings" hidden>
        <div class="modal__box">
            <button type="button" class="modal__x" data-modal-close aria-label="Tutup"><svg class="ic"><use href="#i-x"/></svg></button>
            <h3>Pengaturan</h3>
            <label class="switch"><span>Ingatkan saat jatuh tempo</span><input type="checkbox" data-setting="reminder" checked><i></i></label>
            <label class="switch"><span>Tampilkan profil ke anggota lain</span><input type="checkbox" data-setting="public"><i></i></label>
        </div>
    </div>

    <div class="toast" id="toast" role="status" aria-live="polite"></div>

    <script>
        window.DIGIPUS = { avatarUrl: @json(route('profile.avatar')) };
    </script>
    <script src="{{ asset('js/profile.js') }}"></script>
</body>
</html>