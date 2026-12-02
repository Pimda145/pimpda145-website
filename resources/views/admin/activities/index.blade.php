@extends('layouts.app')

@section('title', 'Admin — Kegiatan — PIMPDA 145')

@section('content')
    <h1>Admin — Kegiatan</h1>
    <p><a class="btn btn-primary" href="{{ route('admin.activities.create') }}">Buat Kegiatan</a></p>
    <div class="card">
        <form method="GET" action="{{ route('admin.activities.index') }}">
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
        <h2>Buat kategori kegiatan</h2>
        <form method="POST" action="{{ route('admin.activities.categories.store') }}">
            @csrf
            <div class="field">
                <label for="name">Nama kategori</label>
                <input type="text" id="name" name="name" required maxlength="255">
            </div>
            <button class="btn" type="submit">Buat Kategori</button>
        </form>
    </div>
    <div class="card">
        @if($activities->isEmpty())
            <p class="muted">Belum ada kegiatan.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Judul</th><th>Mulai</th><th>Status</th><th>Terdaftar</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($activities as $activity)
                        <tr>
                            <td>{{ $activity->title }}</td>
                            <td>{{ $activity->starts_at?->format('d M Y H:i') }}</td>
                            <td>{{ $activity->status }}</td>
                            <td>{{ $activity->registeredCount() }}</td>
                            <td><a class="btn" href="{{ route('admin.activities.show', $activity) }}">Kelola</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $activities->links() }}</div>
        @endif
    </div>
@endsection
