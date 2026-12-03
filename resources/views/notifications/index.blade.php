@extends('layouts.app')

@section('title', 'Notifikasi — PIMPDA 145')

@section('content')
    <h1>Notifikasi</h1>
    <p class="muted">Notifikasi in-app: kegiatan, materi, UKT, pembayaran, jadwal ujian, hasil, dan verifikasi. Belum dibaca: <strong>{{ $unreadCount }}</strong>.</p>

    <div class="card">
        <form method="POST" action="{{ route('notifications.read-all') }}" style="margin-bottom: 12px;">
            @csrf
            <button class="btn" type="submit">Tandai semua sudah dibaca</button>
        </form>

        @if($notifications->isEmpty())
            <p class="muted">Belum ada notifikasi.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Judul</th>
                        <th>Pesan</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($notifications as $notification)
                        <tr>
                            <td>{{ $notification->created_at?->format('d-m-Y H:i') ?? '—' }}</td>
                            <td><strong>{{ $notification->title }}</strong><br><span class="muted">{{ $notification->type }}</span></td>
                            <td>{{ $notification->body ?? '—' }}</td>
                            <td>{{ $notification->read_at ? 'Dibaca' : 'Belum dibaca' }}</td>
                            <td>
                                @if(! $notification->read_at)
                                    <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                        @csrf
                                        <button class="btn" type="submit">Tandai dibaca</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="pagination">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
