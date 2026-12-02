@extends('layouts.app')

@section('title', 'Admin — Materi — PIMPDA 145')

@section('content')
    <h1>Admin — Materi</h1>
    <p><a class="btn btn-primary" href="{{ route('admin.materials.create') }}">Buat Materi</a></p>
    <div class="card">
        <form method="GET" action="{{ route('admin.materials.index') }}">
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
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">— Semua status —</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Cari</button>
        </form>
    </div>
    <div class="card">
        <h2>Buat kategori materi</h2>
        <form method="POST" action="{{ route('admin.materials.categories.store') }}">
            @csrf
            <div class="field">
                <label for="name">Nama kategori</label>
                <input type="text" id="name" name="name" required maxlength="255">
            </div>
            <button class="btn" type="submit">Buat Kategori</button>
        </form>
    </div>
    <div class="card">
        @if($materials->isEmpty())
            <p class="muted">Belum ada materi.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Judul</th><th>Kategori</th><th>Status</th><th>Terbit</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($materials as $material)
                        <tr>
                            <td>{{ $material->title }}</td>
                            <td>{{ $material->category?->name ?? '—' }}</td>
                            <td>{{ $material->status }}</td>
                            <td>{{ $material->published_at?->format('d M Y') ?? '—' }}</td>
                            <td><a class="btn" href="{{ route('admin.materials.show', $material) }}">Kelola</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $materials->links() }}</div>
        @endif
    </div>
@endsection
