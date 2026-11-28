<div class="space-y-8 page-enter">
  {{-- Bagian Atas: Detail Lengkap Buku --}}
  <div class="grid grid-cols-1 gap-8 rounded-3xl bg-white p-6 shadow-sm md:grid-cols-12">
    <div class="md:col-span-4">
      <img src="{{ $buku->cover_url ?? asset('images/book-placeholder.png') }}" alt="{{ $buku->judul }}" class="w-full rounded-2xl object-cover shadow-md">
    </div>
    <div class="space-y-4 md:col-span-8">
      <div class="flex flex-wrap items-center gap-2">
        <span class="rounded-full bg-ink/10 px-3 py-1 text-xs font-semibold text-ink">
          {{ $buku->kategori->nama ?? 'Umum' }}
        </span>
        <span class="text-sm font-semibold text-amber">★ {{ $avgRating }} / 5.0 ({{ $reviews->count() }} review)</span>
      </div>

      <h1 class="text-3xl font-bold text-ink">{{ $buku->judul }}</h1>
      <p class="text-sm font-medium text-neutral-600">Penulis: {{ $buku->penulis ?? '-' }}</p>
      <p class="text-sm leading-relaxed text-neutral-700">{{ $buku->deskripsi ?? $buku->sinopsis ?? 'Belum ada deskripsi buku.' }}</p>

      <div class="flex flex-wrap items-center gap-3 pt-2">
        <button type="button" onclick="toggleBookAction('{{ route('buku.favorite', $buku) }}', this)" class="rounded-xl border border-neutral-200 px-4 py-2 text-xs font-semibold text-ink transition hover:bg-neutral-50">
          ♥ Favorit
        </button>
        <button type="button" onclick="toggleBookAction('{{ route('buku.bookmark', $buku) }}', this)" class="rounded-xl border border-neutral-200 px-4 py-2 text-xs font-semibold text-ink transition hover:bg-neutral-50">
          🔖 Bookmark
        </button>
      </div>
    </div>
  </div>

  {{-- Bagian Bawah: Form Rating & Komentar + Daftar Review --}}
  <div class="rounded-3xl bg-white p-6 shadow-sm space-y-6">
    <h2 class="text-xl font-bold text-ink">Review &amp; Rating Pengguna</h2>

    <form method="POST" action="{{ route('buku.review.store', $buku) }}" class="space-y-4 rounded-2xl bg-neutral-50 p-4">
      @csrf
      <div>
        <label class="block text-xs font-semibold uppercase text-neutral-600">Rating (1 - 5)</label>
        <select name="rating" class="mt-1 rounded-xl border border-neutral-200 bg-white px-3 py-2 text-sm">
          @for ($i = 5; $i >= 1; $i--)
            <option value="{{ $i }}">{{ $i }} Bintang</option>
          @endfor
        </select>
      </div>
      <div>
        <label class="block text-xs font-semibold uppercase text-neutral-600">Komentar / Review</label>
        <textarea name="komentar" rows="3" required placeholder="Tulis pendapatmu tentang buku ini..." class="mt-1 w-full rounded-xl border border-neutral-200 bg-white p-3 text-sm"></textarea>
      </div>
      <button type="submit" class="rounded-xl bg-amber px-5 py-2.5 text-xs font-semibold text-white transition hover:opacity-90">
        Kirim Review
      </button>
    </form>

    <div class="space-y-3">
      @forelse ($reviews as $rev)
        <div class="rounded-2xl border border-neutral-100 p-4">
          <div class="flex items-center justify-between">
            <span class="text-sm font-semibold text-ink">{{ $rev->user_name }}</span>
            <span class="text-xs font-semibold text-amber">★ {{ $rev->rating }}/5</span>
          </div>
          <p class="mt-2 text-sm text-neutral-700">{{ $rev->komentar }}</p>
        </div>
      @empty
        <p class="text-sm text-neutral-500">Belum ada review untuk buku ini.</p>
      @endforelse
    </div>
  </div>
</div>

<script>
  async function toggleBookAction(url, btn) {
    const res = await fetch(url, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
        'Accept': 'application/json'
      }
    });
    if (res.ok) {
      const data = await res.json();
      btn.classList.toggle('bg-ink', data.active);
      btn.classList.toggle('text-white', data.active);
    }
  }
</script>