@extends('layouts.app')

@section('title', 'Galeri — PIMPDA 145')

@section('content')
    <h1>Galeri</h1>
    <div class="card">
        @if($albums->isEmpty())
            <p class="muted">Belum ada album galeri yang diterbitkan.</p>
        @else
            @foreach($albums as $album)
                <div>
                    <strong><a href="{{ route('public.gallery.show', $album->slug) }}">{{ $album->title }}</a></strong>
                    <span class="muted">{{ $album->items()->count() }} item &middot; {{ $album->activity?->title ?? '' }}</span>
                    <p>{{ \Illuminate\Support\Str::limit($album->description, 150) }}</p>
                </div>
            @endforeach
            <div class="pagination">{{ $albums->links() }}</div>
        @endif
    </div>
@endsection
