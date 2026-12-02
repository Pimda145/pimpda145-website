@extends('layouts.app')

@section('title', 'Kegiatan — PIMPDA 145')

@section('content')
    <h1>Kegiatan</h1>
    <div class="card">
        <form method="GET" action="{{ route('activities.index') }}">
            <div class="field">
                <label for="q">Pencarian judul</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="field">
                <label for="category_id">Kategori</label>
                <select id="category_id" name="category_id">
                    <option value="">— Semua kategori —</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="upcoming">Hanya yang akan datang</label>
                <input type="checkbox" id="upcoming" name="upcoming" value="1" @checked(! empty($filters['upcoming']))>
            </div>
            <button class="btn btn-primary" type="submit">Cari</button>
        </form>
    </div>
    <div class="card">
        @if($activities->isEmpty())
            <p class="muted">Belum ada kegiatan yang diterbitkan.</p>
        @else
            @foreach($activities as $activity)
                <div>
                    <strong><a href="{{ route('activities.show', $activity->slug) }}">{{ $activity->title }}</a></strong>
                    <span class="muted">{{ $activity->starts_at?->format('d M Y H:i') }} &middot; {{ $activity->location ?? '—' }}</span>
                    @if($myRegistrations[$activity->id] ?? false)
                        <span class="badge">Terdaftar</span>
                    @endif
                </div>
            @endforeach
            <div class="pagination">{{ $activities->links() }}</div>
        @endif
    </div>
@endsection
