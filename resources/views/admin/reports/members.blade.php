@extends('layouts.app')

@section('title', 'Laporan Anggota — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Laporan Anggota</h1>
    <p class="muted">Total anggota: <strong>{{ $aggregates['total'] }}</strong>. Kolom sensitif (telepon, alamat, data wali) hanya muncul di ekspor bila Anda memiliki permission ekspor sensitif.</p>

    <div class="card">
        <form method="GET" action="{{ route('admin.reports.members') }}">
            <div class="field">
                <label for="status">Status keanggotaan</label>
                <input type="text" id="status" name="status" value="{{ $filters['status'] ?? '' }}" placeholder="mis. active">
            </div>
            <div class="field">
                <label for="date_from">Dari tanggal</label>
                <input type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="field">
                <label for="date_to">Sampai tanggal</label>
                <input type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            </div>
            <button class="btn" type="submit">Tampilkan</button>
            <a class="btn" href="{{ route('admin.reports.export', ['type' => 'members']) }}?{{ http_build_query($filters) }}">Ekspor CSV</a>
        </form>
    </div>

    <div class="card">
        @if(empty($rows))
            <p class="muted">Belum ada anggota yang cocok dengan filter.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>NBDTS</th>
                        <th>Nama</th>
                        <th>Klasifikasi</th>
                        <th>Cabang</th>
                        <th>Status</th>
                        <th>Bergabung</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row['nbdts'] ?? '—' }}</td>
                            <td>{{ $row['full_name'] }}</td>
                            <td>{{ $row['level'] ?? '—' }}</td>
                            <td>{{ $row['branch'] ?? '—' }}</td>
                            <td>{{ $row['membership_status'] }} / {{ $row['account_status'] ?? '—' }}</td>
                            <td>{{ $row['joined_at'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.reports._pager', ['meta' => $meta])
        @endif
    </div>
@endsection
