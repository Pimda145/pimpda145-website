@extends('layouts.app')

@section('title', 'Admin — Cabang Latihan — PIMPDA 145')

@section('content')
    <h1>Admin — Cabang Latihan</h1>
    <p><a class="btn btn-primary" href="{{ route('admin.branches.create') }}">Tambah Cabang</a></p>
    <div class="card">
        <form method="GET" action="{{ route('admin.branches.index') }}">
            <div class="field">
                <label for="q">Pencarian nama cabang</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}">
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
        @if($branches->isEmpty())
            <p class="muted">Belum ada cabang latihan.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Kode</th><th>Nama</th><th>Status</th><th>Anggota Aktif</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($branches as $branch)
                        <tr>
                            <td>{{ $branch->branch_code }}</td>
                            <td>{{ $branch->name }}</td>
                            <td>{{ $branch->status }}</td>
                            <td>{{ $branch->activeMemberships()->count() }}</td>
                            <td><a class="btn" href="{{ route('admin.branches.show', $branch) }}">Kelola</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $branches->links() }}</div>
        @endif
    </div>
@endsection
