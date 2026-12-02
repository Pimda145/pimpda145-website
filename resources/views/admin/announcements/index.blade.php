@extends('layouts.app')

@section('title', 'Admin — Pengumuman — PIMPDA 145')

@section('content')
    <h1>Admin — Pengumuman</h1>
    <p><a class="btn btn-primary" href="{{ route('admin.announcements.create') }}">Buat Pengumuman</a></p>
    <div class="card">
        <form method="GET" action="{{ route('admin.announcements.index') }}">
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
        @if($announcements->isEmpty())
            <p class="muted">Belum ada pengumuman.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Judul</th><th>Status</th><th>Terbit</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($announcements as $announcement)
                        <tr>
                            <td>{{ $announcement->title }}</td>
                            <td>{{ $announcement->status }}</td>
                            <td>{{ $announcement->published_at?->format('d M Y') ?? '—' }}</td>
                            <td>
                                <a class="btn" href="{{ route('admin.announcements.edit', $announcement) }}">Ubah</a>
                                @if($announcement->status !== 'published')
                                    <form method="POST" action="{{ route('admin.announcements.publish', $announcement) }}" style="display:inline;">
                                        @csrf
                                        <button class="btn btn-primary" type="submit">Terbitkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $announcements->links() }}</div>
        @endif
    </div>
@endsection
