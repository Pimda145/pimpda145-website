@extends('layouts.app')

@section('title', 'Laporan Sertifikat — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Laporan Sertifikat</h1>
    <p class="muted">Total sertifikat: <strong>{{ $aggregates['total'] }}</strong>.</p>

    <div class="card">
        <form method="GET" action="{{ route('admin.reports.certificates') }}">
            <div class="field">
                <label for="certificate_type">Jenis sertifikat</label>
                <select id="certificate_type" name="certificate_type">
                    <option value="">— Semua —</option>
                    @foreach(['ukt', 'kegiatan', 'pelatihan', 'lainnya'] as $type)
                        <option value="{{ $type }}" @selected(($filters['certificate_type'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn" type="submit">Tampilkan</button>
            <a class="btn" href="{{ route('admin.reports.export', ['type' => 'certificates']) }}?{{ http_build_query($filters) }}">Ekspor CSV</a>
        </form>
    </div>

    <div class="card">
        @if(empty($rows))
            <p class="muted">Belum ada sertifikat yang cocok dengan filter.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>NBDTS</th>
                        <th>Nama</th>
                        <th>Jenis</th>
                        <th>Judul</th>
                        <th>Penerbit</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row['nbdts'] ?? '—' }}</td>
                            <td>{{ $row['full_name'] }}</td>
                            <td>{{ $row['certificate_type'] }}</td>
                            <td>{{ $row['title'] }}</td>
                            <td>{{ $row['issuer'] ?? '—' }}</td>
                            <td>{{ $row['issue_date'] ?? '—' }}</td>
                            <td>{{ $row['verification_status'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.reports._pager', ['meta' => $meta])
        @endif
    </div>
@endsection
