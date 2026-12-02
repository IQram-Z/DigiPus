@extends($layout)

@section('title', 'Profil Saya')
@section('sub', 'Kelola foto profil, informasi akun, dan kata sandi')

@section('actions')
  <a href="{{ $user->isAdmin() ? route('admin.dashboard') : route('petugas.dashboard') }}"
     style="display:inline-flex;align-items:center;gap:6px;background:#ffffff;color:#1e1b4b;border:1px solid #e5e7eb;border-radius:12px;padding:8px 14px;font-size:12px;font-weight:600;text-decoration:none;">
    &larr; Kembali ke {{ $user->isAdmin() ? 'Dashboard Admin' : 'Beranda Petugas' }}
  </a>
@endsection

@section('content')
  <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start;">
    {{-- Kartu Foto & Ringkasan Staf --}}
    <div style="flex:0 0 300px;max-width:100%;background:#ffffff;border:1px solid #e5e7eb;border-radius:24px;padding:24px;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
      <div style="display:flex;flex-direction:column;align-items:center;text-align:center;">
        <img
          src="{{ $user->fotoUrl() }}"
          alt="{{ $user->name }}"
          referrerpolicy="no-referrer"
          style="width:104px;height:104px;min-width:104px;min-height:104px;max-width:104px;max-height:104px;border-radius:9999px;object-fit:cover;object-position:center;border:3px solid #e0e7ff;display:block;"
        >
        <h2 style="margin-top:14px;font-size:18px;font-weight:700;color:#1e1b4b;">{{ $user->name }}</h2>
        <p style="margin-top:2px;font-size:12px;color:#6b7280;">{{ $user->roleLabel() }}</p>
        <span style="margin-top:10px;display:inline-block;background:#eef2ff;color:#1e1b4b;border-radius:9999px;padding:4px 12px;font-size:11px;font-weight:600;">
          {{ $user->isAdmin() ? 'Administrator' : 'Petugas Perpustakaan' }}
        </span>
      </div>

      <form method="POST" action="{{ route('profile.avatar') }}" enctype="multipart/form-data" style="margin-top:20px;padding-top:18px;border-top:1px solid #f3f4f6;">
        @csrf
        <label style="display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:8px;">
          Ganti Foto Profil
        </label>
        <input
          type="file"
          name="avatar"
          accept="image/jpg,image/jpeg,image/png,image/webp"
          required
          style="display:block;width:100%;font-size:12px;color:#374151;background:#f9fafb;border:1px solid #e5e7eb;border-radius:12px;padding:8px;box-sizing:border-box;"
        >
        <p style="margin-top:6px;font-size:11px;color:#9ca3af;">JPG, PNG, atau WEBP · Maks. 2 MB</p>
        <button
          type="submit"
          style="margin-top:10px;width:100%;background:#f59e0b;color:#ffffff;border:none;border-radius:12px;padding:10px 14px;font-size:12px;font-weight:600;cursor:pointer;"
        >
          Unggah Foto
        </button>
      </form>
    </div>

    {{-- Form Informasi Akun & Kata Sandi --}}
    <div style="flex:1 1 420px;min-width:0;display:flex;flex-direction:column;gap:20px;">
      <div style="background:#ffffff;border:1px solid #e5e7eb;border-radius:24px;padding:24px;box-shadow:0 1px 3px rgba(0,0,0,0.05);">
        <h2 style="font-size:16px;font-weight:700;color:#1e1b4b;margin:0;">Informasi Akun</h2>
        <p style="margin-top:4px;font-size:12px;color:#6b7280;">Perbarui nama tampilan dan kata sandi akun kamu.</p>

        <form method="POST" action="{{ route('profile.update.put') }}" style="margin-top:18px;">
          @csrf
          @method('PUT')

          <div style="display:flex;flex-wrap:wrap;gap:14px;margin-bottom:14px;">
            <div style="flex:1 1 200px;">
              <label style="display:block;font-size:12px;font-weight:600;color:#4b5563;margin-bottom:6px;">Nama Lengkap</label>
              <input
                type="text"
                name="name"
                value="{{ old('name', $user->name) }}"
                required
                style="width:100%;border:1px solid #d1d5db;border-radius:12px;padding:9px 12px;font-size:13px;box-sizing:border-box;"
              >
            </div>
            <div style="flex:1 1 200px;">
              <label style="display:block;font-size:12px;font-weight:600;color:#4b5563;margin-bottom:6px;">Username</label>
              <input
                type="text"
                value="{{ $user->username ?? '-' }}"
                disabled
                style="width:100%;border:1px solid #e5e7eb;background:#f9fafb;color:#6b7280;border-radius:12px;padding:9px 12px;font-size:13px;box-sizing:border-box;"
              >
            </div>
          </div>

          <div style="margin-bottom:16px;">
            <label style="display:block;font-size:12px;font-weight:600;color:#4b5563;margin-bottom:6px;">Email</label>
            <input
              type="email"
              value="{{ $user->email ?? '-' }}"
              disabled
              style="width:100%;border:1px solid #e5e7eb;background:#f9fafb;color:#6b7280;border-radius:12px;padding:9px 12px;font-size:13px;box-sizing:border-box;"
            >
          </div>

          <div style="border-top:1px solid #f3f4f6;padding-top:16px;">
            <p style="font-size:12px;font-weight:700;color:#374151;margin:0 0 12px 0;">Ubah Kata Sandi (opsional)</p>

            @if (! $user->provider)
              <div style="margin-bottom:12px;">
                <label style="display:block;font-size:12px;font-weight:600;color:#4b5563;margin-bottom:6px;">Kata Sandi Saat Ini</label>
                <input
                  type="password"
                  name="current_password"
                  style="width:100%;border:1px solid #d1d5db;border-radius:12px;padding:9px 12px;font-size:13px;box-sizing:border-box;"
                >
              </div>
            @endif

            <div style="display:flex;flex-wrap:wrap;gap:14px;">
              <div style="flex:1 1 200px;">
                <label style="display:block;font-size:12px;font-weight:600;color:#4b5563;margin-bottom:6px;">Kata Sandi Baru</label>
                <input
                  type="password"
                  name="password"
                  style="width:100%;border:1px solid #d1d5db;border-radius:12px;padding:9px 12px;font-size:13px;box-sizing:border-box;"
                >
              </div>
              <div style="flex:1 1 200px;">
                <label style="display:block;font-size:12px;font-weight:600;color:#4b5563;margin-bottom:6px;">Konfirmasi Kata Sandi Baru</label>
                <input
                  type="password"
                  name="password_confirmation"
                  style="width:100%;border:1px solid #d1d5db;border-radius:12px;padding:9px 12px;font-size:13px;box-sizing:border-box;"
                >
              </div>
            </div>
          </div>

          <div style="margin-top:18px;">
            <button
              type="submit"
              style="background:#1e1b4b;color:#ffffff;border:none;border-radius:12px;padding:10px 18px;font-size:12px;font-weight:600;cursor:pointer;"
            >
              Simpan Perubahan
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
@endsection