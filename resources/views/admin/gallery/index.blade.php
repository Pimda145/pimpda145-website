@extends('layouts.app')

@section('title', 'Admin — Galeri — PIMPDA 145')

@section('content')
    <h1>Admin — Galeri</h1>
    <p><a class="btn btn-primary" href="{{ route('admin.gallery.create') }}">Buat Album</a></p>
    <div class="card">
        <form method="GET" action="{{ route('admin.gallery.index') }}">
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">— Semua status —</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Filter</button>
        </form>
    </div>
    <div class="card">
        @if($albums->isEmpty())
            <p class="muted">Belum ada album galeri.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Judul</th><th>Kegiatan</th><th>Status</th><th>Item</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($albums as $album)
                        <tr>
                            <td>{{ $album->title }}</td>
                            <td>{{ $album->activity?->title ?? '—' }}</td>
                            <td>{{ $album->status }}</td>
                            <td>{{ $album->items()->count() }}</td>
                            <td><a class="btn" href="{{ route('admin.gallery.show', $album) }}">Kelola</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $albums->links() }}</div>
        @endif
    </div>
@endsection
