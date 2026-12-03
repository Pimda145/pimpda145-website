@extends('layouts.app')

@section('title', $event->title.' — Kelola UKT — PIMPDA 145')

@section('content')
    <h1>{{ $event->title }}</h1>
    <div class="card">
        <dl class="kv">
            <dt>Kode / Jenis</dt>
            <dd>{{ $event->event_code }} &middot; UKT {{ $event->event_type }}</dd>
            <dt>Status</dt>
            <dd><span class="badge">{{ $event->event_status }}</span></dd>
            <dt>Jadwal</dt>
            <dd>{{ $event->starts_at?->format('d-m-Y H:i') ?? '—' }} s.d. {{ $event->ends_at?->format('d-m-Y H:i') ?? '—' }}</dd>
            <dt>Pendaftaran</dt>
            <dd>{{ $event->registration_open_at?->format('d-m-Y H:i') ?? '—' }} s.d. {{ $event->registration_close_at?->format('d-m-Y H:i') ?? '—' }}</dd>
            <dt>Biaya / Kuota</dt>
            <dd>@if($event->fee !== null) Rp {{ number_format((float) $event->fee, 0, ',', '.') }} @else — @endif / {{ $event->quota ?? '—' }}</dd>
            <dt>Bobot teori / praktik</dt>
            <dd>{{ $event->configuration?->theory_weight ?? '—' }} / {{ $event->configuration?->practical_weight ?? '—' }}</dd>
            <dt>Ambang lulus</dt>
            <dd>{{ $event->configuration?->passing_threshold ?? '—' }}</dd>
        </dl>
        <p>
            @if($event->event_status === 'draft')
                <form method="POST" action="{{ route('admin.ukt.publish', $event) }}" style="display:inline">
                    @csrf
                    <button class="btn btn-primary" type="submit">Terbitkan Event</button>
                </form>
            @endif
            @if($event->event_status === 'published')
                <form method="POST" action="{{ route('admin.ukt.close-registration', $event) }}" style="display:inline">
                    @csrf
                    <button class="btn" type="submit">Tutup Pendaftaran</button>
                </form>
            @endif
            @if($event->event_status !== 'archived')
                <form method="POST" action="{{ route('admin.ukt.archive', $event) }}" style="display:inline">
                    @csrf
                    <div class="field">
                        <label for="reason">Alasan arsip</label>
                        <input type="text" id="reason" name="reason" required maxlength="1000">
                    </div>
                    <button class="btn" type="submit">Arsipkan Event</button>
                </form>
            @endif
        </p>
    </div>

    <div class="card">
        <h2>Penugasan Peran (Penguji / Penanggung Jawab / Pejabat Pengesah)</h2>
        <p class="muted">Peran ditunjuk per akun untuk event ini (U-011). Satu akun tidak boleh merangkap peran pada hasil yang sama (N-003).</p>
        @foreach($event->assignments as $assignment)
            <div>
                <strong>{{ $assignment->account->member?->full_name ?? $assignment->account->nbdts }}</strong>
                <span class="muted">{{ $assignment->account->nbdts }} &middot; {{ $assignment->role }}</span>
            </div>
        @endforeach
        <form method="POST" action="{{ route('admin.ukt.assignments.store', $event) }}">
            @csrf
            <div class="field">
                <label for="account_id">Akun</label>
                <select id="account_id" name="account_id" required>
                    @foreach($accounts as $account)
                        <option value="{{ $account->id }}">{{ $account->nbdts }} — {{ $account->member?->full_name ?? '—' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="role">Peran</label>
                <select id="role" name="role" required>
                    <option value="examiner">Penguji (examiner)</option>
                    <option value="reviewer">Penanggung jawab (reviewer)</option>
                    <option value="approver">Pejabat pengesah (approver)</option>
                </select>
            </div>
            <button class="btn" type="submit">Tunjuk Peran</button>
        </form>
    </div>

    <div class="card">
        <h2>Peserta</h2>
        @if($registrations->isEmpty())
            <p class="muted">Belum ada peserta.</p>
        @else
            @foreach($registrations as $registration)
                <div>
                    <strong>{{ $registration->member->full_name }}</strong>
                    <span class="muted">{{ $registration->member->account->nbdts }} &middot; {{ $registration->participant_number }} &middot; {{ $registration->registration_status }}</span>
                    <form method="POST" action="{{ route('admin.ukt.results.compile', [$event, $registration]) }}" style="display:inline">
                        @csrf
                        <button class="btn" type="submit">Susun Hasil</button>
                    </form>
                </div>
            @endforeach
            <div class="pagination">{{ $registrations->links() }}</div>
        @endif
    </div>

    <div class="card">
        <h2>Pembayaran Menunggu Verifikasi</h2>
        <p class="muted">Periksa transaksi aktual sebelum memverifikasi; bukti upload bukan berarti lunas.</p>
        @if($pendingPayments->isEmpty())
            <p class="muted">Tidak ada pembayaran menunggu verifikasi.</p>
        @else
            @foreach($pendingPayments as $payment)
                <div>
                    <strong>Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}</strong>
                    <span class="muted">{{ $payment->registration->member->full_name }} &middot; {{ $payment->method }} &middot; {{ $payment->payer_name ?? '—' }} &middot; ref: {{ $payment->transfer_reference ?? '—' }}</span>
                    @if($payment->proof_file_asset_id)
                        <a href="{{ route('api.files.download', ['asset' => $payment->proof_file_asset_id]) }}">Unduh bukti</a>
                    @endif
                    <form method="POST" action="{{ route('admin.ukt.payments.verify', [$event, $payment]) }}" style="display:inline">
                        @csrf
                        <input type="text" name="verified_transaction_reference" placeholder="Referensi transaksi terverifikasi" maxlength="255" aria-label="Referensi transaksi terverifikasi">
                        <button class="btn btn-primary" type="submit">Verifikasi</button>
                    </form>
                    <form method="POST" action="{{ route('admin.ukt.payments.reject', [$event, $payment]) }}" style="display:inline">
                        @csrf
                        <input type="text" name="rejection_reason" placeholder="Alasan penolakan (wajib)" required maxlength="1000" aria-label="Alasan penolakan pembayaran">
                        <button class="btn" type="submit">Tolak</button>
                    </form>
                </div>
            @endforeach
            <div class="pagination">{{ $pendingPayments->links() }}</div>
        @endif
    </div>

    <div class="card">
        <h2>Sesi Ujian Teori</h2>
        @foreach($sessions as $session)
            <div>
                <strong>{{ $session->title ?? 'Sesi ujian' }}</strong>
                <span class="muted">{{ $session->starts_at->format('d-m-Y H:i') }} s.d. {{ $session->ends_at->format('d-m-Y H:i') }} &middot; {{ $session->duration_minutes }} menit &middot; maks. {{ $session->max_attempts }} percobaan &middot; {{ $session->status }}</span>
            </div>
        @endforeach
        <form method="POST" action="{{ route('admin.ukt.sessions.store', $event) }}">
            @csrf
            <div class="field">
                <label for="question_bank_id">Bank soal</label>
                <select id="question_bank_id" name="question_bank_id">
                    <option value="">— Belum menunjuk —</option>
                    @foreach($banks as $bank)
                        <option value="{{ $bank->id }}">{{ $bank->name }} ({{ $bank->category }})</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="title">Judul sesi</label>
                <input type="text" id="title" name="title" maxlength="255">
            </div>
            <div class="field">
                <label for="starts_at">Mulai</label>
                <input type="datetime-local" id="starts_at" name="starts_at" required>
            </div>
            <div class="field">
                <label for="ends_at">Selesai</label>
                <input type="datetime-local" id="ends_at" name="ends_at" required>
            </div>
            <div class="field">
                <label for="duration_minutes">Durasi (menit)</label>
                <input type="number" id="duration_minutes" name="duration_minutes" value="60" min="1" max="1440" required>
            </div>
            <div class="field">
                <label for="max_attempts">Batas percobaan</label>
                <input type="number" id="max_attempts" name="max_attempts" value="1" min="1" max="10">
            </div>
            <button class="btn" type="submit">Buat Sesi Ujian</button>
        </form>
    </div>

    <div class="card">
        <h2>Hasil UKT</h2>
        <p class="muted">D-021: peserta naik otomatis setelah ujian selesai (teori diserahkan + praktik dicatat bila ada) — tidak ada lagi antrean tinjau/sahkan sebagai syarat kenaikan. Tinjau/sahkan di bawah ini hanya jalur manual lama.</p>
        @if($results->isEmpty())
            <p class="muted">Belum ada hasil. Hasil muncul otomatis setelah peserta menyelesaikan ujian; tombol "Susun Hasil" pada peserta juga dapat memicu kenaikan otomatis bila ujiannya sudah selesai.</p>
        @else
            @foreach($results as $result)
                <div>
                    <strong>{{ $result->member->full_name }}</strong>
                    <span class="muted">Teori: {{ $result->theory_score ?? '—' }} &middot; Praktik: {{ $result->practical_score ?? '—' }} &middot; Akhir: {{ $result->final_score ?? '—' }} &middot; {{ $result->result_status }} / {{ $result->review_status }} / {{ $result->approval_status }}</span>
                    @if($result->isApproved())
                        <span class="badge">Naik otomatis @if($result->targetLevel) ke {{ $result->targetLevel->name }} @else (tingkat tertinggi) @endif — D-021</span>
                    @else
                    <form method="POST" action="{{ route('admin.ukt.results.review', [$event, $result]) }}" style="display:inline">
                        @csrf
                        <select name="decision" required aria-label="Keputusan tinjauan hasil UKT">
                            <option value="ready_for_approval">Siap disahkan</option>
                            <option value="return_for_correction">Kembalikan untuk koreksi</option>
                        </select>
                        <input type="text" name="note" placeholder="Catatan / alasan" maxlength="2000" aria-label="Catatan tinjauan hasil UKT">
                        <button class="btn" type="submit">Tinjau</button>
                    </form>
                    <form method="POST" action="{{ route('admin.ukt.results.approve', [$event, $result]) }}" style="display:inline">
                        @csrf
                        <select name="decision" required aria-label="Keputusan pengesahan hasil UKT">
                            <option value="approved">Sahkan</option>
                            <option value="rejected">Tolak pengesahan</option>
                        </select>
                        <select name="target_level_id" aria-label="Tingkatan yang dituju setelah pengesahan">
                            <option value="">— Tingkatan dituju (dari event) —</option>
                            @foreach($levels as $level)
                                <option value="{{ $level->id }}" @selected((int) $result->target_level_id === (int) $level->id)>{{ $level->name }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="note" placeholder="Catatan / alasan" maxlength="2000" aria-label="Catatan pengesahan hasil UKT">
                        <button class="btn btn-primary" type="submit">Putuskan Pengesahan</button>
                    </form>
                    @endif
                </div>
            @endforeach
            <div class="pagination">{{ $results->links() }}</div>
        @endif
    </div>

    <div class="card">
        <h2>Nilai Praktik</h2>
        <p class="muted">Nilai praktik dicatat oleh penguji yang ditunjuk per event (akun yang login harus ditunjuk sebagai examiner). Rubrik dan skala menunggu keputusan resmi (U-008).</p>
        <form method="POST" action="{{ route('admin.ukt.practical.store', $event) }}">
            @csrf
            <div class="field">
                <label for="registration_id">Pendaftaran (ID)</label>
                <input type="number" id="registration_id" name="registration_id" required min="1">
            </div>
            <div class="field">
                <label for="rubric_version">Versi rubrik</label>
                <input type="text" id="rubric_version" name="rubric_version" maxlength="100" placeholder="mis. rubrik-2026-01">
            </div>
            <div class="field">
                <label for="scores_0_category">Kategori 1</label>
                <input type="text" id="scores_0_category" name="scores[0][category]" maxlength="100">
                <label for="scores_0_score">Nilai 1</label>
                <input type="number" id="scores_0_score" name="scores[0][score]" min="0" step="0.01">
            </div>
            <div class="field">
                <label for="scores_1_category">Kategori 2 (opsional)</label>
                <input type="text" id="scores_1_category" name="scores[1][category]" maxlength="100">
                <label for="scores_1_score">Nilai 2</label>
                <input type="number" id="scores_1_score" name="scores[1][score]" min="0" step="0.01">
            </div>
            <div class="field">
                <label for="assessment_date">Tanggal penilaian</label>
                <input type="date" id="assessment_date" name="assessment_date">
            </div>
            <button class="btn" type="submit">Catat Nilai Praktik</button>
        </form>
    </div>
@endsection
