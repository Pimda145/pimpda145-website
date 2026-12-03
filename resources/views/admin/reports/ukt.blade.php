@extends('layouts.app')

@section('title', 'Laporan UKT — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Laporan UKT: {{ $event->title }}</h1>
    <p class="muted">Kode event: {{ $event->event_code }} · Jenis: {{ $event->event_type }} · Status: {{ $event->event_status }}</p>

    <div class="card">
        <h2>Ringkasan</h2>
        <ul>
            <li>Pendaftaran: <strong>{{ $report['registrations_total'] }}</strong></li>
            <li>Pembayaran: <strong>{{ $report['payments_total'] }}</strong> (terverifikasi: Rp {{ number_format((float) $report['payments_verified_amount'], 0, ',', '.') }})</li>
            <li>Hasil: <strong>{{ $report['results_total'] }}</strong></li>
            <li>Perubahan tingkatan: <strong>{{ $report['level_changes'] }}</strong></li>
        </ul>
        <p>
            <a class="btn" href="{{ route('admin.reports.export', ['type' => 'ukt']) }}?event_id={{ $event->id }}">Ekspor CSV pendaftaran</a>
            <a class="btn" href="{{ route('admin.ukt.show', $event) }}">Kelola event UKT</a>
        </p>
    </div>

    <div class="card">
        <h2>Pendaftaran per Status</h2>
        @if(empty($report['registrations_by_status']))
            <p class="muted">Belum ada pendaftaran.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($report['registrations_by_status'] as $status => $total)
                        <tr>
                            <td>{{ $status }}</td>
                            <td>{{ $total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Pembayaran per Status</h2>
        @if(empty($report['payments_by_status']))
            <p class="muted">Belum ada pembayaran.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($report['payments_by_status'] as $status => $total)
                        <tr>
                            <td>{{ $status }}</td>
                            <td>{{ $total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <h2>Hasil per Status</h2>
        @if(empty($report['results_by_status']))
            <p class="muted">Belum ada hasil.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($report['results_by_status'] as $status => $total)
                        <tr>
                            <td>{{ $status }}</td>
                            <td>{{ $total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
