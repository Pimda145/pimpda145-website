@extends('layouts.app')

@section('title', 'Admin — '.$activity->title.' — PIMPDA 145')

@section('content')
    <h1>Admin — {{ $activity->title }}</h1>
    <p>
        <a class="btn" href="{{ route('admin.activities.edit', $activity) }}">Ubah</a>
        <a class="btn" href="{{ route('admin.activities.index') }}">Kembali ke daftar</a>
    </p>
    <div class="card">
        <dl class="kv">
            <dt>Kategori</dt><dd>{{ $activity->category?->name ?? '—' }}</dd>
            <dt>Status</dt><dd>{{ $activity->status }}</dd>
            <dt>Waktu</dt><dd>{{ $activity->starts_at?->format('d M Y H:i') }} @if($activity->ends_at) s.d. {{ $activity->ends_at->format('d M Y H:i') }} @endif</dd>
            <dt>Lokasi</dt><dd>{{ $activity->location ?? '—' }}</dd>
            <dt>Pendaftaran online</dt><dd>{{ $activity->registration_enabled ? 'Ya' : 'Tidak' }}</dd>
            <dt>Kuota</dt><dd>{{ $activity->quota ?? 'Tanpa batas' }}</dd>
            <dt>Terdaftar</dt><dd>{{ $activity->registeredCount() }}</dd>
        </dl>
        <p>{{ $activity->description }}</p>
        @if($activity->status !== 'published')
            <form method="POST" action="{{ route('admin.activities.publish', $activity) }}">
                @csrf
                <button class="btn btn-primary" type="submit">Terbitkan</button>
            </form>
        @endif
        @if($activity->status !== 'archived')
            <form method="POST" action="{{ route('admin.activities.archive', $activity) }}">
                @csrf
                <div class="field">
                    <label for="reason">Alasan pengarsipan</label>
                    <input type="text" id="reason" name="reason" required maxlength="500">
                </div>
                <button class="btn" type="submit">Arsipkan</button>
            </form>
        @endif
    </div>
    <div class="card">
        <h2>Pendaftar ({{ $registrations->total() }})</h2>
        @if($registrations->isEmpty())
            <p class="muted">Belum ada pendaftar.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Nama</th><th>NBDTS</th><th>Status</th><th>Terdaftar</th></tr>
                </thead>
                <tbody>
                    @foreach($registrations as $registration)
                        <tr>
                            <td>{{ $registration->member?->full_name }}</td>
                            <td>{{ $registration->member?->account?->nbdts }}</td>
                            <td>{{ $registration->status }}</td>
                            <td>{{ $registration->registered_at?->format('d M Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $registrations->links() }}</div>
        @endif
    </div>
@endsection
