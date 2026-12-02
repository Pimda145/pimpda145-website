@extends('layouts.app')

@section('title', 'UKT Saya — PIMPDA 145')

@section('content')
    <h1>UKT Saya</h1>
    <p class="muted">Ujian Kenaikan Tingkat (UKT) Pimda dan UKT Cabang: teori online dan praktik langsung. Biaya, bobot, dan ambang lulus diatur per event oleh Admin dan belum ada angka resmi yang diputuskan (U-006, U-009).</p>

    <div class="card">
        <h2>Pendaftaran Saya</h2>
        @if($registrations->isEmpty())
            <p class="muted">Belum ada pendaftaran UKT.</p>
        @else
            @foreach($registrations as $registration)
                <div>
                    <strong><a href="{{ route('ukt.show', $registration->event) }}">{{ $registration->event->title }}</a></strong>
                    <span class="muted">{{ $registration->event->event_type }} &middot; {{ $registration->participant_number }} &middot; {{ $registration->registration_status }}</span>
                </div>
            @endforeach
        @endif
        @if($pendingPayments > 0)
            <p><strong>{{ $pendingPayments }} pembayaran menunggu verifikasi.</strong></p>
        @endif
        @if($latestResult)
            <p>Hasil UKT terakhir diterbitkan: {{ $latestResult->published_at?->format('d-m-Y') ?? '—' }} &middot; <a href="{{ route('ukt.result', $latestResult->registration->ukt_event_id) }}">Lihat hasil</a></p>
        @endif
    </div>

    <div class="card">
        <h2>Event UKT yang Dibuka</h2>
        <form method="GET" action="{{ route('ukt.index') }}">
            <div class="field">
                <label for="event_type">Jenis</label>
                <select id="event_type" name="event_type">
                    <option value="">— Semua —</option>
                    <option value="Pimda" @selected(request('event_type') === 'Pimda')>UKT Pimda</option>
                    <option value="Cabang" @selected(request('event_type') === 'Cabang')>UKT Cabang</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Cari</button>
        </form>
        @if($events->isEmpty())
            <p class="muted">Belum ada event UKT yang dipublikasikan.</p>
        @else
            @foreach($events as $event)
                <div>
                    <strong><a href="{{ route('ukt.show', $event) }}">{{ $event->title }}</a></strong>
                    <span class="muted">{{ $event->event_type }} &middot; {{ $event->event_code }} &middot; {{ $event->starts_at?->format('d-m-Y H:i') ?? '—' }} &middot; {{ $event->event_status }}</span>
                    @if($event->fee !== null)
                        <span class="muted">&middot; Biaya: Rp {{ number_format((float) $event->fee, 0, ',', '.') }}</span>
                    @endif
                </div>
            @endforeach
            <div class="pagination">{{ $events->links() }}</div>
        @endif
    </div>
@endsection
