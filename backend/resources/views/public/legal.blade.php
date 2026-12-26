@extends('layouts.public')

@section('title', $page['title'])

@section('content')
<section class="wrap page prose">
    <span class="eyebrow">Legal DinozLink</span>
    <h1>{{ $page['title'] }}</h1>
    <p class="muted">Terakhir diperbarui untuk MVP DinozLink. Dokumen ini perlu ditinjau kembali sebelum peluncuran komersial penuh.</p>
    @foreach ($page['body'] as $paragraph)
        <p>{{ $paragraph }}</p>
    @endforeach
</section>
@endsection
