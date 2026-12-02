@extends('layouts.app')

@section('title', 'Anggota — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Anggota</h1>

    <p><a class="btn btn-primary" href="{{ route('admin.members.create') }}">Tambah Anggota</a></p>

    <div class="card">
        <form method="GET" action="{{ route('admin.members.index') }}">
            <div class="field">
                <label for="q">Pencarian (NBDTS / nama)</label>
                <input type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}">
            </div>
            <div class="field">
                <label for="level_id">Tingkatan</label>
                <select id="level_id" name="level_id">
                    <option value="">— Semua tingkatan —</option>
                    @foreach($levels as $level)
                        <option value="{{ $level->id }}" @selected((string) ($filters['level_id'] ?? '') === (string) $level->id)>{{ $level->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="status">Status akun</label>
                <select id="status" name="status">
                    <option value="">— Semua status —</option>
                    @foreach($statuses as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="sort">Urutkan</label>
                <select id="sort" name="sort">
                    <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Terbaru</option>
                    <option value="name" @selected(($filters['sort'] ?? '') === 'name')>Nama (A–Z)</option>
                    <option value="nbdts" @selected(($filters['sort'] ?? '') === 'nbdts')>NBDTS</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Cari</button>
            <a class="btn" href="{{ route('admin.members.index') }}">Reset</a>
        </form>
    </div>

    <div class="card">
        @if($members->isEmpty())
            <p class="muted">Belum ada anggota yang cocok dengan pencarian.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>NBDTS</th>
                        <th>Nama</th>
                        <th>Klasifikasi</th>
                        <th>Status akun</th>
                        <th>Bergabung</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($members as $member)
                        <tr>
                            <td><strong>{{ $member->account?->nbdts ?? '—' }}</strong></td>
                            <td>{{ $member->full_name }}</td>
                            <td>{{ $member->level?->name ?? '—' }}</td>
                            <td><span class="badge">{{ $member->account?->account_status ?? '—' }}</span></td>
                            <td>{{ $member->joined_at?->format('d-m-Y') ?? '—' }}</td>
                            <td><a href="{{ route('admin.members.show', $member) }}">Lihat</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('partials.pagination', ['paginator' => $members])
        @endif
    </div>
@endsection
