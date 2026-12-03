@extends('layouts.app')

@section('title', 'Detail Anggota — Admin — PIMPDA 145')

@section('content')
    <h1>Admin — Detail Anggota</h1>

    @if(session()->has('temporary_password'))
        <div class="alert alert-success" role="alert">
            <strong>Password sementara (hanya tampil sekali):</strong>
            <code>{{ session('temporary_password') }}</code>
            <br>Serahkan langsung ke pemilik akun. Pemilik wajib menggantinya saat login pertama. Password ini tidak akan ditampilkan lagi.
        </div>
    @endif

    <div class="card">
        <div class="profile-photo-row">
            @include('partials.profile-photo', ['member' => $member, 'size' => 96])
            <div>
                <h2 style="margin:0;">{{ $member->full_name }}</h2>
                <span class="muted">{{ $member->account?->nbdts ?? '—' }} &middot; {{ $member->level?->name ?? '—' }}</span>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.members.photo.update', $member) }}" enctype="multipart/form-data" style="margin-bottom: var(--space-4);">
            @csrf
            <div class="field">
                <label for="photo">Atur / ganti foto profil anggota (jpg/jpeg/png/webp, maks. 5 MB)</label>
                <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                @error('photo')
                    <p class="alert alert-error" role="alert">{{ $message }}</p>
                @enderror
            </div>
            <button class="btn btn-primary" type="submit">Simpan Foto Profil</button>
        </form>
        <dl class="kv">
            <dt>NBDTS</dt>
            <dd><strong>{{ $member->account?->nbdts ?? '—' }}</strong></dd>
            <dt>Klasifikasi</dt>
            <dd>{{ $member->level?->name ?? '—' }} &middot; {{ $member->level?->melatiLabel() ?? '—' }}</dd>
            <dt>Status akun</dt>
            <dd><span class="badge">{{ $member->account?->account_status ?? '—' }}</span></dd>
            <dt>Status keanggotaan</dt>
            <dd><span class="badge">{{ $member->membership_status }}</span></dd>
            <dt>Tempat / tanggal lahir</dt>
            <dd>{{ $member->birth_place ?? '—' }} / {{ $member->birth_date?->format('d-m-Y') ?? '—' }}</dd>
            <dt>Sekolah / pendidikan</dt>
            <dd>{{ $member->education_name ?? '—' }}</dd>
            <dt>Alamat</dt>
            <dd>{{ $member->address ?? '—' }}</dd>
            <dt>Telepon</dt>
            <dd>{{ $member->phone ?? '—' }}</dd>
            <dt>Email</dt>
            <dd>{{ $member->email ?? '—' }}</dd>
            <dt>Tanggal bergabung</dt>
            <dd>{{ $member->joined_at?->format('d-m-Y') ?? '—' }}</dd>
            <dt>Kontak darurat</dt>
            <dd>{{ $member->emergency_contact_name ?? '—' }} ({{ $member->emergency_contact_phone ?? '—' }})</dd>
            <dt>Wali</dt>
            <dd>{{ $member->guardian_name ?? '—' }} ({{ $member->guardian_contact ?? '—' }})</dd>
            <dt>Login terakhir</dt>
            <dd>{{ $member->account?->last_login_at?->format('d-m-Y H:i') ?? '—' }}</dd>
        </dl>
        <p>
            <a class="btn" href="{{ route('admin.members.edit', $member) }}">Ubah Data</a>
            <a class="btn" href="{{ route('admin.members.permissions', $member) }}">Lihat Izin Efektif</a>
            <a class="btn" href="{{ route('admin.members.index') }}">Kembali ke Daftar</a>
        </p>
        <p class="muted">NBDTS tidak pernah berubah. Tingkatan resmi hanya berubah setelah pengesahan UKT (D-013) — bukan lewat edit manual.</p>
    </div>

    <div class="card">
        <h2>Aksi Status Akun</h2>
        @if(in_array(\App\Models\Account::STATUS_SUSPENDED, $allowedStatusTransitions, true))
        <form method="POST" action="{{ route('admin.members.suspend', $member) }}" style="display:inline;">
            @csrf
            <input type="hidden" name="reason" value="Ditangguhkan oleh Admin dari halaman detail anggota.">
            <button class="btn" type="submit">Tangguhkan</button>
        </form>
        @endif
        @if(in_array(\App\Models\Account::STATUS_ACTIVE, $allowedStatusTransitions, true))
        <form method="POST" action="{{ route('admin.members.activate', $member) }}" style="display:inline;">
            @csrf
            <input type="hidden" name="reason" value="Diaktifkan kembali oleh Admin dari halaman detail anggota.">
            <button class="btn" type="submit">Aktifkan Kembali</button>
        </form>
        @endif
        @if(in_array(\App\Models\Account::STATUS_INACTIVE, $allowedStatusTransitions, true))
        <form method="POST" action="{{ route('admin.members.archive', $member) }}" style="display:inline;">
            @csrf
            <input type="hidden" name="reason" value="Diarsipkan oleh Admin dari halaman detail anggota.">
            <button class="btn" type="submit">Arsipkan</button>
        </form>
        @endif
        <form method="POST" action="{{ route('admin.members.reset-password', $member) }}" style="display:inline;">
            @csrf
            <input type="hidden" name="reason" value="Password sementara diterbitkan oleh Admin dari halaman detail anggota.">
            <button class="btn" type="submit">Terbitkan Password Sementara</button>
        </form>
        <p class="muted">Hanya aksi yang diizinkan dari status akun saat ini yang ditampilkan. Semua aksi status diaudit.</p>
    </div>

    <div class="card">
        <h2>Riwayat Perubahan Tingkatan</h2>
        @if($rankHistories->isEmpty())
            <p class="muted">Belum ada perubahan tingkatan tercatat.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Tanggal efektif</th>
                        <th>Dari</th>
                        <th>Ke</th>
                        <th>Referensi pengesahan</th>
                        <th>Disahkan oleh</th>
                        <th>Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rankHistories as $history)
                        <tr>
                            <td>{{ $history->effective_at?->format('d-m-Y H:i') ?? '—' }}</td>
                            <td>{{ $history->fromLevel?->name ?? '—' }}</td>
                            <td>{{ $history->toLevel->name }}</td>
                            <td>{{ $history->approval_reference ?? '—' }}</td>
                            <td>{{ $history->approvedBy?->nbdts ?? '—' }}</td>
                            <td>{{ $history->reason ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
        <p class="muted">Riwayat bersifat append-only dan tidak dapat diedit.</p>
    </div>

    <div class="card">
        <h2>Riwayat Audit Terkait Anggota Ini</h2>
        @if($auditLogs->isEmpty())
            <p class="muted">Belum ada entri audit terkait anggota ini.</p>
        @else
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aktor</th>
                        <th>Tindakan</th>
                        <th>Alasan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($auditLogs as $log)
                        <tr>
                            <td>{{ $log->created_at?->format('d-m-Y H:i') ?? '—' }}</td>
                            <td>{{ $log->actor?->member?->full_name ?? $log->actor?->nbdts ?? 'Sistem' }}</td>
                            <td>{{ $log->action }}</td>
                            <td>{{ $log->reason ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
