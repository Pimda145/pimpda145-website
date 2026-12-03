@extends('layouts.app')

@section('title', 'Laporan Cabang — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Laporan Cabang</h1>
    <p class="muted">Total cabang: <strong>{{ $aggregates['total'] }}</strong> (aktif: {{ $aggregates['active'] }}) · Roster aktif: {{ $aggregates['roster_total'] }} · Sesi latihan: {{ $aggregates['sessions_total'] }} · Kehadiran latihan: {{ $aggregates['attendance_total'] }} · Kehadiran kegiatan: {{ $attendance['activity_attendance'] }} · Evaluasi: {{ $aggregates['evaluations_total'] }}.</p>

    <div class="card">
        <a class="btn" href="{{ route('admin.reports.export', ['type' => 'branches']) }}">Ekspor CSV</a>
        @if(empty($rows))
            <p class="muted">Belum ada cabang.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Cabang</th>
                        <th>Status</th>
                        <th>Roster aktif</th>
                        <th>Sesi</th>
                        <th>Kehadiran</th>
                        <th>Evaluasi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row['branch_code'] }}</td>
                            <td>{{ $row['name'] }}</td>
                            <td>{{ $row['status'] }}</td>
                            <td>{{ $row['roster_active'] }}</td>
                            <td>{{ $row['sessions_total'] }}</td>
                            <td>{{ $row['attendance_total'] }}</td>
                            <td>{{ $row['evaluations_total'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.reports._pager', ['meta' => $meta])
        @endif
    </div>
@endsection
