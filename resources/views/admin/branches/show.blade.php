@extends('layouts.app')

@section('title', 'Admin — '.$branch->name.' — PIMPDA 145')

@section('content')
    <h1>Admin — {{ $branch->name }}</h1>
    <p>
        <a class="btn" href="{{ route('admin.branches.edit', $branch) }}">Ubah</a>
        <a class="btn" href="{{ route('admin.branches.index') }}">Kembali ke daftar</a>
    </p>

    <div class="card">
        <dl class="kv">
            <dt>Kode cabang</dt><dd>{{ $branch->branch_code }}</dd>
            <dt>Alamat</dt><dd>{{ $branch->address ?? '—' }}</dd>
            <dt>Kontak</dt><dd>{{ $branch->contact ?? '—' }}</dd>
            <dt>Jadwal</dt><dd>{{ $branch->schedule_text ?? '—' }}</dd>
            <dt>Status</dt><dd>{{ $branch->status }}</dd>
            <dt>Publik</dt><dd>{{ $branch->public_visibility ? 'Ya' : 'Tidak' }}</dd>
        </dl>
        @if($branch->status !== 'archived')
            <form method="POST" action="{{ route('admin.branches.archive', $branch) }}">
                @csrf
                <div class="field">
                    <label for="reason">Alasan pengarsipan</label>
                    <input type="text" id="reason" name="reason" required maxlength="500">
                </div>
                <button class="btn" type="submit">Arsipkan Cabang</button>
            </form>
        @endif
    </div>

    <div class="card">
        <h2>Roster Aktif ({{ $roster->count() }})</h2>
        @if($roster->isEmpty())
            <p class="muted">Roster cabang masih kosong.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Nama</th><th>NBDTS</th><th>Tingkatan</th><th>Peran</th><th>Sejak</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($roster as $membership)
                        <tr>
                            <td>{{ $membership->member?->full_name }}</td>
                            <td>{{ $membership->member?->account?->nbdts }}</td>
                            <td>{{ $membership->member?->level?->name }}</td>
                            <td>{{ $membership->role }}</td>
                            <td>{{ $membership->start_date?->format('d M Y') }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.branches.roster.move', [$branch, $membership]) }}" style="display:inline;">
                                    @csrf
                                    <select name="target_branch_id" required aria-label="Cabang tujuan">
                                        @foreach($branches as $target)
                                            @if($target->id !== $branch->id)
                                                <option value="{{ $target->id }}">{{ $target->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <input type="date" name="effective_date" value="{{ now()->toDateString() }}" required aria-label="Tanggal efektif pindah cabang">
                                    <button class="btn" type="submit">Pindah</button>
                                </form>
                                <form method="POST" action="{{ route('admin.branches.roster.remove', [$branch, $membership]) }}" style="display:inline;">
                                    @csrf
                                    <input type="date" name="end_date" value="{{ now()->toDateString() }}" required aria-label="Tanggal akhir afiliasi cabang">
                                    <input type="text" name="reason" placeholder="Alasan" required maxlength="500" aria-label="Alasan mengakhiri afiliasi cabang">
                                    <button class="btn" type="submit">Akhiri</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <h3>Tambah anggota ke roster</h3>
        <form method="POST" action="{{ route('admin.branches.roster.store', $branch) }}">
            @csrf
            <div class="field">
                <label for="member_id">Anggota (profil yang sudah ada)</label>
                <select id="member_id" name="member_id" required>
                    @foreach($members as $member)
                        <option value="{{ $member->id }}">{{ $member->full_name }} — {{ $member->level?->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="start_date">Tanggal mulai</label>
                <input type="date" id="start_date" name="start_date" value="{{ now()->toDateString() }}" required>
            </div>
            <div class="field">
                <label for="role">Peran</label>
                <select id="role" name="role">
                    <option value="member">Anggota</option>
                    <option value="coach">Pelatih</option>
                    <option value="assistant_coach">Asisten Pelatih</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Tambah ke Roster</button>
        </form>
    </div>

    <div class="card">
        <h2>Sesi Latihan</h2>
        @if($sessions->isEmpty())
            <p class="muted">Belum ada sesi latihan.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Sesi</th><th>Waktu</th><th>Tempat</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($sessions as $session)
                        <tr>
                            <td>{{ $session->title }}</td>
                            <td>{{ $session->starts_at?->format('d M Y H:i') }}</td>
                            <td>{{ $session->venue ?? '—' }}</td>
                            <td>{{ $session->status }}</td>
                            <td>
                                @if($session->status !== 'cancelled')
                                    <form method="POST" action="{{ route('admin.branches.sessions.cancel', [$branch, $session]) }}" style="display:inline;">
                                        @csrf
                                        <input type="text" name="reason" placeholder="Alasan pembatalan" required maxlength="500" aria-label="Alasan pembatalan sesi latihan">
                                        <button class="btn" type="submit">Batalkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <h3>Buat sesi latihan</h3>
        <form method="POST" action="{{ route('admin.branches.sessions.store', $branch) }}">
            @csrf
            <div class="field">
                <label for="title">Judul sesi</label>
                <input type="text" id="title" name="title" required maxlength="255">
            </div>
            <div class="field">
                <label for="starts_at">Mulai</label>
                <input type="datetime-local" id="starts_at" name="starts_at" required>
            </div>
            <div class="field">
                <label for="ends_at">Selesai</label>
                <input type="datetime-local" id="ends_at" name="ends_at">
            </div>
            <div class="field">
                <label for="venue">Tempat</label>
                <input type="text" id="venue" name="venue" maxlength="255">
            </div>
            <button class="btn btn-primary" type="submit">Buat Sesi</button>
        </form>

        @if($sessions->isNotEmpty())
            <h3>Catat absensi (satu anggota per pengiriman)</h3>
            <form id="attendance-form" method="POST" action="{{ route('admin.branches.sessions.attendance.store', [$branch, $sessions->first()]) }}">
                @csrf
                <div class="field">
                    <label for="session_id">Sesi</label>
                    <select id="session_id" name="session_id" onchange="document.getElementById('attendance-form').action='/admin/cabang/{{ $branch->id }}/sesi/' + this.value + '/absensi';">
                        @foreach($sessions as $session)
                            <option value="{{ $session->id }}">{{ $session->title }} — {{ $session->starts_at?->format('d M Y H:i') }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="attendance_member_id">Anggota</label>
                    <select id="attendance_member_id" name="records[0][member_id]" required>
                        @foreach($roster as $membership)
                            <option value="{{ $membership->member_id }}">{{ $membership->member?->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="attendance_status">Status kehadiran</label>
                    <select id="attendance_status" name="records[0][attendance_status]">
                        <option value="present">Hadir</option>
                        <option value="absent">Tidak hadir</option>
                        <option value="excused">Izin</option>
                        <option value="late">Terlambat</option>
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Catat Absensi</button>
            </form>
        @endif
    </div>

    <div class="card">
        <h2>Evaluasi Pembinaan</h2>
        @if($evaluations->isEmpty())
            <p class="muted">Belum ada evaluasi pembinaan.</p>
        @else
            @foreach($evaluations as $evaluation)
                <div>
                    <strong>{{ $evaluation->member?->full_name }}</strong>
                    <span class="muted">{{ $evaluation->evaluation_date?->format('d M Y') }} &middot; {{ $evaluation->visibility }}</span>
                    <p>{{ $evaluation->observation }}</p>
                </div>
            @endforeach
        @endif
        <h3>Tambah evaluasi</h3>
        <form method="POST" action="{{ route('admin.branches.evaluations.store', $branch) }}">
            @csrf
            <div class="field">
                <label for="member_id">Anggota yang dievaluasi</label>
                <select id="member_id" name="member_id" required>
                    @foreach($members as $member)
                        <option value="{{ $member->id }}">{{ $member->full_name }} — {{ $member->level?->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="evaluation_date">Tanggal evaluasi</label>
                <input type="date" id="evaluation_date" name="evaluation_date" value="{{ now()->toDateString() }}" required>
            </div>
            <div class="field">
                <label for="observation">Pengamatan</label>
                <textarea id="observation" name="observation"></textarea>
            </div>
            <div class="field">
                <label for="follow_up">Tindak lanjut</label>
                <textarea id="follow_up" name="follow_up"></textarea>
            </div>
            <div class="field">
                <label for="visibility">Visibilitas</label>
                <select id="visibility" name="visibility">
                    <option value="private">Pribadi (penilai + Admin)</option>
                    <option value="branch">Cabang (anggota + pengelola cabang + Admin)</option>
                    <option value="admin">Admin saja</option>
                </select>
            </div>
            <button class="btn btn-primary" type="submit">Simpan Evaluasi</button>
        </form>
    </div>

    <div class="card">
        <h2>Histori Afiliasi</h2>
        @if($history->isEmpty())
            <p class="muted">Belum ada histori afiliasi.</p>
        @else
            <table class="table">
                <thead>
                    <tr><th>Nama</th><th>Peran</th><th>Mulai</th><th>Selesai</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @foreach($history as $membership)
                        <tr>
                            <td>{{ $membership->member?->full_name }}</td>
                            <td>{{ $membership->role }}</td>
                            <td>{{ $membership->start_date?->format('d M Y') }}</td>
                            <td>{{ $membership->end_date?->format('d M Y') ?? '—' }}</td>
                            <td>{{ $membership->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
