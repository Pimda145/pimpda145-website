@extends('layouts.app')

@section('title', 'Kelola UKT — Admin — PIMPDA 145')

@section('content')
    <h1>Kelola UKT</h1>
    <div class="card">
        <h2>Antrean</h2>
        <dl class="kv">
            <dt>Pembayaran menunggu verifikasi</dt>
            <dd>{{ $queues['payments_pending_verification'] }}</dd>
            <dt>Hasil menunggu review</dt>
            <dd>{{ $queues['results_in_review'] }}</dd>
            <dt>Hasil siap disahkan</dt>
            <dd>{{ $queues['results_ready_for_approval'] }}</dd>
            <dt>Event dipublikasikan</dt>
            <dd>{{ $queues['events_published'] }}</dd>
        </dl>
        <p>
            <a class="btn btn-primary" href="{{ route('admin.ukt.create') }}">Buat Event UKT</a>
            <a class="btn" href="{{ route('admin.ukt.banks.index') }}">Bank Soal</a>
        </p>
    </div>
    <div class="card">
        <h2>Event UKT</h2>
        @if($events->isEmpty())
            <p class="muted">Belum ada event UKT.</p>
        @else
            @foreach($events as $event)
                <div>
                    <strong><a href="{{ route('admin.ukt.show', $event) }}">{{ $event->title }}</a></strong>
                    <span class="muted">{{ $event->event_type }} &middot; {{ $event->event_code }} &middot; {{ $event->event_status }}</span>
                </div>
            @endforeach
            <div class="pagination">{{ $events->links() }}</div>
        @endif
    </div>
@endsection
