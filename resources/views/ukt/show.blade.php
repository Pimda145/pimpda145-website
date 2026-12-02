@extends('layouts.app')

@section('title', $event->title.' — UKT — PIMPDA 145')

@section('content')
    <h1>{{ $event->title }}</h1>
    <div class="card">
        <dl class="kv">
            <dt>Kode event</dt>
            <dd>{{ $event->event_code }}</dd>
            <dt>Jenis</dt>
            <dd>UKT {{ $event->event_type }}</dd>
            <dt>Lokasi</dt>
            <dd>{{ $event->location ?? '—' }}</dd>
            <dt>Jadwal</dt>
            <dd>{{ $event->starts_at?->format('d-m-Y H:i') ?? '—' }} s.d. {{ $event->ends_at?->format('d-m-Y H:i') ?? '—' }}</dd>
            <dt>Pendaftaran</dt>
            <dd>{{ $event->registration_open_at?->format('d-m-Y H:i') ?? '—' }} s.d. {{ $event->registration_close_at?->format('d-m-Y H:i') ?? '—' }}</dd>
            <dt>Biaya</dt>
            <dd>@if($event->fee !== null) Rp {{ number_format((float) $event->fee, 0, ',', '.') }} @else <span class="muted">Belum ditentukan (U-009)</span> @endif</dd>
            <dt>Kuota</dt>
            <dd>{{ $event->quota ?? '—' }}</dd>
            <dt>Status</dt>
            <dd><span class="badge">{{ $event->event_status }}</span></dd>
            <dt>Deskripsi</dt>
            <dd>{{ $event->description ?? '—' }}</dd>
            <dt>Persyaratan</dt>
            <dd>{{ $event->requirements ?? '—' }}</dd>
        </dl>
    </div>

    <div class="card">
        <h2>Pendaftaran Saya</h2>
        @if($registration === null)
            @if($event->registrationOpen())
                @if($eligibility['eligible'])
                    <form method="POST" action="{{ route('ukt.register', $event) }}">
                        @csrf
                        <button class="btn btn-primary" type="submit">Daftar UKT ini</button>
                    </form>
                @else
                    <p class="muted">Anda belum memenuhi syarat pendaftaran: {{ $eligibility['reason'] }}</p>
                @endif
            @else
                <p class="muted">Pendaftaran event ini tidak sedang dibuka.</p>
            @endif
        @else
            <dl class="kv">
                <dt>Nomor peserta</dt>
                <dd>{{ $registration->participant_number }}</dd>
                <dt>Status pendaftaran</dt>
                <dd><span class="badge">{{ $registration->registration_status }}</span></dd>
                <dt>Biaya (snapshot)</dt>
                <dd>@if($registration->fee_snapshot !== null) Rp {{ number_format((float) $registration->fee_snapshot, 0, ',', '.') }} @else — @endif</dd>
            </dl>

            @if($registration->registration_status === 'pending_payment')
                <h3>Unggah Bukti Pembayaran</h3>
                <p class="muted">Pembayaran awal manual (transfer bank/e-wallet sesuai data Admin). Unggah bukti <strong>bukan</strong> berarti lunas — petugas memeriksa transaksi aktual sebelum memverifikasi.</p>
                <form method="POST" action="{{ route('ukt.registrations.pay', [$event, $registration]) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="field">
                        <label for="amount">Nominal dibayar (Rp)</label>
                        <input type="number" id="amount" name="amount" value="{{ old('amount', $registration->fee_snapshot) }}" min="0" step="1" required>
                    </div>
                    <div class="field">
                        <label for="method">Metode</label>
                        <select id="method" name="method" required>
                            <option value="bank_transfer" @selected(old('method') === 'bank_transfer')>Transfer bank</option>
                            <option value="e_wallet" @selected(old('method') === 'e_wallet')>E-wallet</option>
                            <option value="other" @selected(old('method') === 'other')>Lainnya</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="payer_name">Nama pengirim</label>
                        <input type="text" id="payer_name" name="payer_name" value="{{ old('payer_name') }}" maxlength="255">
                    </div>
                    <div class="field">
                        <label for="transfer_date">Tanggal transfer</label>
                        <input type="date" id="transfer_date" name="transfer_date" value="{{ old('transfer_date') }}">
                    </div>
                    <div class="field">
                        <label for="transfer_reference">Referensi transfer</label>
                        <input type="text" id="transfer_reference" name="transfer_reference" value="{{ old('transfer_reference') }}" maxlength="255">
                    </div>
                    <div class="field">
                        <label for="proof">Bukti pembayaran (PDF/JPG/PNG, maks. 10 MB)</label>
                        <input type="file" id="proof" name="proof" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    </div>
                    <button class="btn btn-primary" type="submit">Kirim Bukti Pembayaran</button>
                </form>
            @endif

            <h3>Riwayat Pembayaran</h3>
            @if($registration->payments->isEmpty())
                <p class="muted">Belum ada pembayaran.</p>
            @else
                @foreach($registration->payments as $payment)
                    <div>
                        <strong>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</strong>
                        <span class="muted">{{ $payment->method }} &middot; {{ $payment->payment_status }}</span>
                        @if($payment->rejection_reason)
                            <span class="muted">&middot; Alasan ditolak: {{ $payment->rejection_reason }}</span>
                        @endif
                    </div>
                @endforeach
            @endif

            @if($registration->registration_status === 'confirmed' || $registration->registration_status === 'completed')
                <h3>Sesi Ujian Teori</h3>
                @if(empty($sessions))
                    <p class="muted">Belum ada sesi ujian untuk event ini.</p>
                @else
                    @foreach($sessions as $session)
                        <div>
                            <strong>{{ $session->title ?? 'Sesi ujian' }}</strong>
                            <span class="muted">{{ $session->starts_at->format('d-m-Y H:i') }} s.d. {{ $session->ends_at->format('d-m-Y H:i') }} &middot; {{ $session->duration_minutes }} menit &middot; maks. {{ $session->max_attempts }} percobaan</span>
                            <a class="btn" href="{{ route('ukt.exam', $session) }}">Mulai / Lanjutkan Ujian</a>
                        </div>
                    @endforeach
                @endif
            @endif

            @if($registration->result && $registration->result->isPublished())
                <p><a class="btn" href="{{ route('ukt.result', $event) }}">Lihat Hasil UKT</a></p>
            @endif

            @if(in_array($registration->registration_status, ['pending_payment', 'confirmed'], true))
                <form method="POST" action="{{ route('ukt.registrations.cancel', [$event, $registration]) }}">
                    @csrf
                    <div class="field">
                        <label for="reason">Alasan pembatalan</label>
                        <input type="text" id="reason" name="reason" required maxlength="1000">
                    </div>
                    <button class="btn" type="submit">Batalkan Pendaftaran</button>
                </form>
            @endif
        @endif
    </div>
@endsection
