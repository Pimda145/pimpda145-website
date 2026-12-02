@extends('layouts.app')

@section('title', 'Detail Tingkatan — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — {{ $level->name }}</h1>

    <div class="card">
        <dl class="kv">
            <dt>Kode</dt>
            <dd><code>{{ $level->code }}</code></dd>
            <dt>Kelompok</dt>
            <dd>{{ $level->group_name }}</dd>
            <dt>Urutan</dt>
            <dd>{{ $level->ordinal }}</dd>
            <dt>Melati</dt>
            <dd>{{ $level->melatiLabel() }}</dd>
            <dt>Jumlah anggota</dt>
            <dd>{{ $level->members_count }}</dd>
            <dt>Aktif</dt>
            <dd>{{ $level->is_active ? 'Ya' : 'Tidak' }}</dd>
        </dl>
        <p><a class="btn" href="{{ route('admin.levels.index') }}">Kembali ke Daftar Tingkatan</a></p>
    </div>

    <div class="card">
        <h2>Permission Dasar Klasifikasi Ini</h2>
        @if($basePermissions->isEmpty())
            <p class="muted">Klasifikasi ini tidak memiliki permission dasar.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Permission</th>
                        <th>Deskripsi</th>
                        <th>Diizinkan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($basePermissions as $row)
                        <tr>
                            <td><code>{{ $row->permission?->permission_key ?? '—' }}</code></td>
                            <td>{{ $row->permission?->description ?? '—' }}</td>
                            <td>{{ $row->is_allowed ? 'Ya' : 'Tidak' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <p class="muted">Perubahan permission dasar dilakukan lewat API internal (L6) dan diaudit; ada penjaga anti-penguncian Admin terakhir.</p>
    </div>
@endsection
