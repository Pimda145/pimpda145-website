@extends('layouts.app')

@section('title', 'Materi — PIMPDA 145')

@section('content')
    <h1>Materi</h1>
    <div class="card">
        <form method="GET" action="{{ route('materials.index') }}">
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
            <button class="btn btn-primary" type="submit">Cari</button>
        </form>
    </div>
    <div class="card">
        @if($materials->isEmpty())
            <p class="muted">Belum ada materi yang diterbitkan untuk Anda.</p>
        @else
            @foreach($materials as $material)
                <div>
                    <strong><a href="{{ route('materials.show', $material->slug) }}">{{ $material->title }}</a></strong>
                    <span class="muted">{{ $material->category?->name ?? '—' }} &middot; {{ $material->published_at?->format('d M Y') }}</span>
                    @if($material->is_required)
                        <span class="badge">Wajib</span>
                    @endif
                </div>
            @endforeach
            <div class="pagination">{{ $materials->links() }}</div>
        @endif
    </div>
@endsection
