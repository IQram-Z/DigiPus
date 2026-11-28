{{-- Pakai: @include('partials.book-cover', ['book' => $item, 'class' => 'cover'])
     $item butuh: title, cover_url (dari Buku::coverUrl()). --}}
<img class="{{ $class ?? 'cover' }}" src="{{ $book['cover_url'] }}" alt="Sampul {{ $book['title'] }}" loading="lazy"
     onerror="this.onerror=null;this.src='{{ asset('covers/placeholder.svg') }}'">
