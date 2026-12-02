@extends('layouts.app')

@section('title', 'Kegiatan — PIMPDA 145')

@section('content')
    <h1>Kegiatan</h1>
    <div class="card">
        @if($activities->isEmpty())
            <p class="muted">Belum ada kegiatan yang diterbitkan.</p>
        @else
            @foreach($activities as $activity)
                <div>
                    <strong><a href="{{ route('public.activities.show', $activity->slug) }}">{{ $activity->title }}</a></strong>
                    <span class="muted">{{ $activity->starts_at?->format('d M Y H:i') }} &middot; {{ $activity->location ?? '—' }}</span>
                    <p>{{ \Illuminate\Support\Str::limit($activity->description, 200) }}</p>
                </div>
            @endforeach
            <div class="pagination">{{ $activities->links() }}</div>
        @endif
    </div>
@endsection
