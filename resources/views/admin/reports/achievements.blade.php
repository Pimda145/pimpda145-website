@extends('layouts.app')

@section('title', 'Laporan Prestasi — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Laporan Prestasi</h1>
    <p class="muted">Total prestasi: <strong>{{ $aggregates['total'] }}</strong>.</p>

    <div class="card">
        <form method="GET" action="{{ route('admin.reports.achievements') }}">
            <div class="field">
                <label for="participation_type">Jenis partisipasi</label>
                <select id="participation_type" name="participation_type">
                    <option value="">— Semua —</option>
                    <option value="Prestasi" @selected(($filters['participation_type'] ?? '') === 'Prestasi')>Prestasi</option>
                    <option value="Pemasalan" @selected(($filters['participation_type'] ?? '') === 'Pemasalan')>Pemasalan</option>
                </select>
            </div>
            <div class="field">
                <label for="category">Kategori</label>
                <input type="text" id="category" name="category" value="{{ $filters['category'] ?? '' }}">
            </div>
            <button class="btn" type="submit">Tampilkan</button>
            <a class="btn" href="{{ route('admin.reports.export', ['type' => 'achievements']) }}?{{ http_build_query($filters) }}">Ekspor CSV</a>
        </form>
    </div>

    <div class="card">
        @if(empty($rows))
            <p class="muted">Belum ada prestasi yang cocok dengan filter.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>NBDTS</th>
                        <th>Nama</th>
                        <th>Event</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Hasil</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row['nbdts'] ?? '—' }}</td>
                            <td>{{ $row['full_name'] }}</td>
                            <td>{{ $row['event_name'] }}</td>
                            <td>{{ $row['participation_type'] }}</td>
                            <td>{{ $row['category'] ?? '—' }}</td>
                            <td>{{ $row['result'] ?? '—' }}</td>
                            <td>{{ $row['review_status'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.reports._pager', ['meta' => $meta])
        @endif
    </div>
@endsection
