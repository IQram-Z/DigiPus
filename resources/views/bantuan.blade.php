@extends('layouts.page')
@section('title', 'Bantuan')
@section('heading', 'Help')
@section('sub', 'Pertanyaan yang sering diajukan seputar DigiPus')
@section('body')
<div class="faq">
  @foreach ($faq as [$tanya, $jawab])
    <details class="item-in" style="--i:{{ $loop->index }}"><summary>{{ $tanya }}</summary><p>{{ $jawab }}</p></details>
  @endforeach
</div>
<p class="mt-8 max-w-[46rem] text-sm text-neutral-500">Masih butuh bantuan? Datang ke meja layanan DigiPus dan tanyakan langsung ke petugas perpustakaan.</p>
@endsection
