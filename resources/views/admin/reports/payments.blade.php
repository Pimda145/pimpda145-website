@extends('layouts.app')

@section('title', 'Laporan Pembayaran — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Laporan Pembayaran</h1>
    <p class="muted">Total pembayaran: <strong>{{ $aggregates['total'] }}</strong> · Total terverifikasi: <strong>Rp {{ number_format((float) $aggregates['verified_amount'], 0, ',', '.') }}</strong>. Referensi transaksi hanya muncul di ekspor sensitif.</p>

    <div class="card">
        <form method="GET" action="{{ route('admin.reports.payments') }}">
            <div class="field">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <option value="">— Semua —</option>
                    @foreach(['pending_verification', 'verified', 'rejected'] as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn" type="submit">Tampilkan</button>
            <a class="btn" href="{{ route('admin.reports.export', ['type' => 'payments']) }}?{{ http_build_query($filters) }}">Ekspor CSV</a>
        </form>
    </div>

    <div class="card">
        @if(empty($rows))
            <p class="muted">Belum ada pembayaran yang cocok dengan filter.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>NBDTS</th>
                        <th>Nama</th>
                        <th>Event UKT</th>
                        <th>Nominal</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Diajukan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $row)
                        <tr>
                            <td>{{ $row['nbdts'] ?? '—' }}</td>
                            <td>{{ $row['full_name'] ?? '—' }}</td>
                            <td>{{ $row['ukt_event'] ?? '—' }}</td>
                            <td>Rp {{ number_format((float) $row['amount'], 0, ',', '.') }}</td>
                            <td>{{ $row['method'] }}</td>
                            <td>{{ $row['payment_status'] }}</td>
                            <td>{{ $row['submitted_at'] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.reports._pager', ['meta' => $meta])
        @endif
    </div>
@endsection
