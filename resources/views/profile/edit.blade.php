@extends('layouts.profile')
@section('title', 'Edit Profil')
@section('page', 'page-edit-profile')
@section('hide_topbar', true)
@section('content')
<style>
    .ep-container {
        max-width: 820px;
        margin: 0 auto;
        padding: 0.5rem 0 3rem;
        font-family: 'Inter', sans-serif;
    }
    @keyframes epFadeUp {
        from { opacity: 0; transform: translateY(12px); }
        to   { opacity: 1; transform: translateY(0); }
    }
    .ep-anim { opacity: 0; animation: epFadeUp 0.45s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
    .ep-d1 { animation-delay: 0.05s; }
    .ep-d2 { animation-delay: 0.12s; }
    /* Header Luar Container */
    .ep-page-header {
        margin-bottom: 1.65rem;
    }
    .ep-back-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.5rem 1.05rem;
        border-radius: 999px;
        background: #f1f5f9;
        color: #1a1464;
        font-size: 0.85rem;
        font-weight: 600;
        text-decoration: none;
        margin-bottom: 1.1rem;
        transition: all 0.2s ease;
    }
    .ep-back-btn:hover {
        background: #1a1464;
        color: #ffffff;
        transform: translateX(-3px);
    }
    .ep-main-title {
        font-family: 'Inter', sans-serif;
        font-size: 2.6rem;
        color: #1a1464;
        margin: 0 0 0.35rem;
        line-height: 1.;
    }
    .ep-main-subtitle {
        font-size: 0.9rem;
        color: #64748b;
        margin: 0;
        line-height: 1.5;
    }
    /* Card Utama */
    .ep-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.75rem 2rem;
        box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);
    }
    @media (max-width: 640px) {
        .ep-card { padding: 1.35rem 1.25rem; }
        .ep-main-title { font-size: 1.8rem; }
    }
    /* Baris Foto Profil di dalam Card */
    .ep-avatar-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 1rem;
        padding-bottom: 1.35rem;
        margin-bottom: 1.4rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .ep-avatar-info {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    .ep-avatar-img {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        object-fit: cover;
        border: 2.5px solid #f59e0b;
        flex-shrink: 0;
    }
    .ep-section-label {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #1a1464;
        margin: 0 0 1.15rem;
    }
    /* Grid Form Presisi */
    .ep-form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.2rem 1.35rem;
        align-items: start;
    }
    @media (max-width: 640px) {
        .ep-form-grid { grid-template-columns: 1fr; }
    }
    .ep-span-2 { grid-column: 1 / -1; }
    .ep-field-wrap {
        display: flex;
        flex-direction: column;
    }
    .ep-label-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 0.42rem;
        min-height: 22px;
    }
    .ep-label-row label {
        font-size: 0.84rem;
        font-weight: 600;
        color: #1e293b;
        margin: 0;
    }
    /* Tag Status Field */
    .ep-tag-lock {
        font-size: 0.7rem;
        font-weight: 600;
        color: #64748b;
        background: #f1f5f9;
        padding: 0.15rem 0.5rem;
        border-radius: 6px;
    }
    .ep-tag-warn {
        font-size: 0.7rem;
        font-weight: 600;
        color: #b45309;
        background: #fef3c7;
        padding: 0.15rem 0.5rem;
        border-radius: 6px;
    }
    /* Input */
    .ep-input {
        width: 100% !important;
        height: 42px !important;
        padding: 0 0.9rem !important;
        border: 1.5px solid #cbd5e1 !important;
        border-radius: 10px !important;
        font-family: 'Inter', sans-serif !important;
        font-size: 0.9rem !important;
        color: #0f172a !important;
        background: #ffffff !important;
        box-sizing: border-box !important;
        margin: 0 !important;
        transition: border-color 0.2s, box-shadow 0.2s !important;
    }
    textarea.ep-input {
        height: auto !important;
        padding: 0.65rem 0.9rem !important;
        line-height: 1.5 !important;
        resize: vertical;
    }
    .ep-input:focus {
        outline: none !important;
        border-color: #1a1464 !important;
        box-shadow: 0 0 0 3px rgba(26, 20, 100, 0.1) !important;
    }
    .ep-input[readonly] {
        background: #f8fafc !important;
        color: #64748b !important;
        border-color: #e2e8f0 !important;
        cursor: not-allowed;
        user-select: none;
    }
    .ep-helper {
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 0.32rem;
        line-height: 1.35;
    }
    /* Buttons */
    .ep-footer-actions {
        margin-top: 1.5rem;
        padding-top: 1.25rem;
        border-top: 1px solid #f1f5f9;
        display: flex;
        justify-content: flex-end;
    }
    .ep-btn-orange {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #f59e0b;
        color: #ffffff;
        border: none;
        padding: 0.72rem 1.6rem;
        border-radius: 10px;
        font-size: 0.9rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .ep-btn-orange:hover {
        background: #d97706;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(245, 158, 11, 0.28);
    }
    .ep-btn-outline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #ffffff;
        color: #1a1464;
        border: 1.5px solid #cbd5e1;
        padding: 0.55rem 1.05rem;
        border-radius: 10px;
        font-size: 0.83rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .ep-btn-outline:hover {
        border-color: #1a1464;
        background: #f8fafc;
    }
    /* Alert */
    .ep-alert {
        padding: 0.85rem 1.1rem;
        border-radius: 10px;
        font-size: 0.86rem;
        font-weight: 500;
        margin-bottom: 1.25rem;
    }
    .ep-alert-ok  { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
    .ep-alert-err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
</style>
<div class="ep-container">
    {{-- Header Halaman di Luar Container --}}
    <div class="ep-page-header ep-anim ep-d1">
        <a href="{{ route('profile.index') }}" class="ep-back-btn">← Kembali ke Profil</a>
        <h1 class="ep-main-title">Edit Profil</h1>
        <p class="ep-main-subtitle">Perbarui informasi identitas dan kontak keanggotaan kamu.</p>
    </div>
    @if($errors->any())
        <div class="ep-alert ep-alert-err ep-anim">⚠ {{ $errors->first() }}</div>
    @endif
    {{-- Container Form Edit Profil --}}
    <div class="ep-card ep-anim ep-d2">
        {{-- Baris Ganti Foto --}}
        <div class="ep-avatar-bar">
            <div class="ep-avatar-info">
                <img src="{{ $user['avatar'] }}"
                     alt="Foto Profil" class="ep-avatar-img">
                <div>
                    <strong style="display:block;color:#1a1464;font-size:0.95rem;">Foto Profil Anggota</strong>
                    <span style="font-size:0.8rem;color:#64748b;">Format JPG/PNG, maksimal ukuran 2 MB.</span>
                </div>
            </div>
            <form action="{{ route('profile.avatar') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <label class="ep-btn-outline">
                    Ubah Foto
                    <input type="file" name="avatar" accept="image/*" hidden onchange="this.form.submit()">
                </label>
            </form>
        </div>
        <p class="ep-section-label">Informasi Keanggotaan</p>
        <form action="{{ route('profile.update') }}" method="POST">
            @csrf
            <div class="ep-form-grid">
                {{-- ID Member (Read-only) --}}
                <div class="ep-field-wrap">
                    <div class="ep-label-row">
                        <label>ID Member</label>
                        <span class="ep-tag-lock">Tidak dapat diubah</span>
                    </div>
                    <input type="text" class="ep-input" value="{{ $user['member_id'] }}" readonly>
                </div>
                {{-- Email (Read-only) --}}
                <div class="ep-field-wrap">
                    <div class="ep-label-row">
                        <label>Alamat Email</label>
                        <span class="ep-tag-lock">Tidak dapat diubah</span>
                    </div>
                    <input type="email" class="ep-input" value="{{ $user['email'] }}" readonly>
                </div>
                {{-- Username (Jeda 7 Hari) --}}
                <div class="ep-field-wrap">
                    <div class="ep-label-row">
                        <label for="f-name">Username</label>
                        @if($user['can_change_username'])
                        @else
                            <span class="ep-tag-lock">{{ $user['days_remaining'] }} hari lagi</span>
                        @endif
                    </div>
                    <input id="f-name" type="text" name="username" maxlength="30" class="ep-input" autocomplete="off"
                           value="{{ old('username', $user['name']) }}"
                           {{ $user['can_change_username'] ? 'required' : 'readonly' }}>
                    <span class="ep-helper">
                        @if($user['can_change_username'])
                            Dapat diganti setiap 7 hari sekali.
                        @else
                            Dapat diganti lagi pada <strong>{{ $user['next_username_date'] }}</strong>.
                        @endif
                    </span>
                </div>
                {{-- Nama Lengkap (Permanen · Hanya Petugas) --}}
                <div class="ep-field-wrap">
                    <div class="ep-label-row">
                        <label for="f-fullname">Nama Lengkap</label>
                        <span class="ep-tag-lock">Hanya petugas</span>
                    </div>
                    <input id="f-fullname" type="text" maxlength="60" class="ep-input"
                           value="{{ $user['full_name'] }}" readonly aria-readonly="true">
                    <span class="ep-helper">Nama lengkap permanen untuk kartu anggota. Perubahan hanya dapat dilakukan oleh petugas.</span>
                </div>
                {{-- No HP / Telepon --}}
                <div class="ep-field-wrap ep-span-2">
                    <div class="ep-label-row">
                        <label for="f-telp">No. HP / Telepon</label>
                    </div>
                    <input id="f-telp" type="text" name="no_telepon" maxlength="20" class="ep-input"
                           placeholder="Contoh: 0812-3456-7890" value="{{ old('no_telepon', $user['no_telepon']) }}">
                </div>
                {{-- Alamat --}}
                <div class="ep-field-wrap ep-span-2">
                    <div class="ep-label-row">
                        <label for="f-alamat">Alamat Lengkap</label>
                    </div>
                    <textarea id="f-alamat" name="alamat" rows="2" class="ep-input"
                              placeholder="Masukkan alamat tempat tinggal">{{ old('alamat', $user['alamat']) }}</textarea>
                </div>
                {{-- Bio --}}
                <div class="ep-field-wrap ep-span-2">
                    <div class="ep-label-row">
                        <label for="f-bio">Bio Singkat</label>
                    </div>
                    <textarea id="f-bio" name="bio" rows="2" maxlength="400" class="ep-input"
                              placeholder="Tulis deskripsi singkat tentang dirimu...">{{ old('bio', $user['bio']) }}</textarea>
                </div>
            </div>
            <div class="ep-footer-actions">
                <button type="submit" class="ep-btn-orange">Simpan Perubahan</button>
            </div>
        </form>
    </div>
    {{-- Ganti kata sandi --}}
    <div class="ep-card ep-anim ep-d2" style="margin-top:1.25rem">
        <p class="ep-section-label">Ganti Kata Sandi</p>
        <form action="{{ route('profile.password') }}" method="POST">
            @csrf
            <div class="ep-form-grid">
                @unless ($user['social'])
                <div class="ep-field-wrap ep-span-2">
                    <div class="ep-label-row"><label for="f-pw-now">Kata sandi saat ini</label></div>
                    <input id="f-pw-now" type="password" name="current_password" class="ep-input" autocomplete="current-password" required>
                </div>
                @endunless
                <div class="ep-field-wrap">
                    <div class="ep-label-row"><label for="f-pw">Kata sandi baru</label></div>
                    <input id="f-pw" type="password" name="password" minlength="6" class="ep-input" autocomplete="new-password" required>
                    <span class="ep-helper">Minimal 6 karakter.</span>
                </div>
                <div class="ep-field-wrap">
                    <div class="ep-label-row"><label for="f-pw2">Ulangi kata sandi baru</label></div>
                    <input id="f-pw2" type="password" name="password_confirmation" minlength="6" class="ep-input" autocomplete="new-password" required>
                </div>
            </div>
            <div class="ep-footer-actions"><button type="submit" class="ep-btn-orange">Perbarui Kata Sandi</button></div>
        </form>
    </div>
</div>
@endsection