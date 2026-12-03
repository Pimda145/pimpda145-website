@extends('layouts.app')

@section('title', 'Audit Log — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Audit Log</h1>
    <p class="muted">Log audit bersifat append-only: tidak dapat diubah atau dihapus lewat aplikasi. Ringkasan before/after tidak pernah berisi password, token, atau data pribadi lengkap.</p>

    <div class="card">
        <form method="GET" action="{{ route('admin.audit-log.index') }}">
            <div class="field">
                <label for="action">Tindakan (mengandung)</label>
                <input type="text" id="action" name="action" value="{{ $filters['action'] ?? '' }}" placeholder="mis. payment.verify">
            </div>
            <div class="field">
                <label for="entity_type">Jenis entitas</label>
                <input type="text" id="entity_type" name="entity_type" value="{{ $filters['entity_type'] ?? '' }}" placeholder="mis. ukt_results">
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
        </form>
    </div>

    <div class="card">
        @if($logs->isEmpty())
            <p class="muted">Belum ada entri audit log yang cocok dengan filter.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aktor</th>
                        <th>Tindakan</th>
                        <th>Entitas</th>
                        <th>Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d-m-Y H:i') ?? '—' }}</td>
                            <td>{{ $log->actor?->member?->full_name ?? $log->actor?->nbdts ?? 'Sistem' }}</td>
                            <td>{{ $log->action }}</td>
                            <td>{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                            <td>{{ $log->reason ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection
