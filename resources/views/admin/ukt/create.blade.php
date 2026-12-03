@extends('layouts.app')

@section('title', 'Buat Event UKT — Admin — PIMPDA 145')

@section('content')
    <h1>Buat Event UKT</h1>
    <p class="muted">Biaya, kuota, bobot, ambang lulus, dan remedial adalah konfigurasi per event — kosongkan bila belum diputuskan pemilik proyek (U-006, U-009, U-010). Jangan mengarang rekening, pejabat, atau angka kebijakan.</p>
    <div class="card form-narrow">
        <form method="POST" action="{{ route('admin.ukt.store') }}">
            @csrf
            <div class="field">
                <label for="event_code">Kode event</label>
                <input type="text" id="event_code" name="event_code" value="{{ old('event_code') }}" required maxlength="50" placeholder="mis. UKT-2026-01">
            </div>
            <div class="field">
                <label for="event_type">Jenis</label>
                <select id="event_type" name="event_type" required>
                    <option value="Pimda" @selected(old('event_type') === 'Pimda')>UKT Pimda</option>
                    <option value="Cabang" @selected(old('event_type') === 'Cabang')>UKT Cabang</option>
                </select>
            </div>
            <div class="field">
                <label for="title">Judul</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" required maxlength="255">
            </div>
            <div class="field">
                <label for="branch_id">Cabang (untuk UKT Cabang)</label>
                <select id="branch_id" name="branch_id">
                    <option value="">— Tidak ada —</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((int) old('branch_id') === (int) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="organizer_ref">Penyelenggara (referensi)</label>
                <input type="text" id="organizer_ref" name="organizer_ref" value="{{ old('organizer_ref') }}" maxlength="255">
            </div>
            <div class="field">
                <label for="description">Deskripsi</label>
                <textarea id="description" name="description" rows="3">{{ old('description') }}</textarea>
            </div>
            <div class="field">
                <label for="location">Lokasi</label>
                <input type="text" id="location" name="location" value="{{ old('location') }}" maxlength="255">
            </div>
            <div class="field">
                <label for="starts_at">Mulai event</label>
                <input type="datetime-local" id="starts_at" name="starts_at" value="{{ old('starts_at') }}">
            </div>
            <div class="field">
                <label for="ends_at">Selesai event</label>
                <input type="datetime-local" id="ends_at" name="ends_at" value="{{ old('ends_at') }}">
            </div>
            <div class="field">
                <label for="registration_open_at">Pendaftaran dibuka</label>
                <input type="datetime-local" id="registration_open_at" name="registration_open_at" value="{{ old('registration_open_at') }}">
            </div>
            <div class="field">
                <label for="registration_close_at">Pendaftaran ditutup</label>
                <input type="datetime-local" id="registration_close_at" name="registration_close_at" value="{{ old('registration_close_at') }}">
            </div>
            <div class="field">
                <label for="fee">Biaya (Rp, kosong bila belum diputuskan)</label>
                <input type="number" id="fee" name="fee" value="{{ old('fee') }}" min="0" step="1">
            </div>
            <div class="field">
                <label for="quota">Kuota (kosong bila tidak dibatasi)</label>
                <input type="number" id="quota" name="quota" value="{{ old('quota') }}" min="1" step="1">
            </div>
            <div class="field">
                <label for="requirements">Persyaratan</label>
                <textarea id="requirements" name="requirements" rows="3">{{ old('requirements') }}</textarea>
            </div>
            <div class="field">
                <label for="eligibility_config_min_level_code">Tingkatan minimum (opsional)</label>
                <select id="eligibility_config_min_level_code" name="eligibility_config[min_level_code]">
                    <option value="">— Tidak ada —</option>
                    @foreach($levels as $level)
                        <option value="{{ $level->code }}" @selected(old('eligibility_config.min_level_code') === $level->code)>{{ $level->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="eligibility_config_target_level_code">Tingkatan dituju setelah mengikuti ujian (opsional — kosong berarti tingkat berikutnya)</label>
                <select id="eligibility_config_target_level_code" name="eligibility_config[target_level_code]">
                    <option value="">— Tidak ada —</option>
                    @foreach($levels as $level)
                        <option value="{{ $level->code }}" @selected(old('eligibility_config.target_level_code') === $level->code)>{{ $level->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="eligibility_config_practical_required">
                    <input type="checkbox" id="eligibility_config_practical_required" name="eligibility_config[practical_required]" value="1" @checked(old('eligibility_config.practical_required', true))>
                    Ujian praktik wajib (bila tidak dicentang, ujian hanya teori dan penyerahan teori saja sudah menaikkan tingkat — D-021)
                </label>
            </div>
            <div class="field">
                <label for="scoring_config_theory_weight">Bobot teori (0–1, kosong bila belum diputuskan)</label>
                <input type="number" id="scoring_config_theory_weight" name="scoring_config[theory_weight]" value="{{ old('scoring_config.theory_weight') }}" min="0" max="1" step="0.01">
            </div>
            <div class="field">
                <label for="scoring_config_practical_weight">Bobot praktik (0–1, kosong bila belum diputuskan)</label>
                <input type="number" id="scoring_config_practical_weight" name="scoring_config[practical_weight]" value="{{ old('scoring_config.practical_weight') }}" min="0" max="1" step="0.01">
            </div>
            <div class="field">
                <label for="scoring_config_passing_threshold">Ambang lulus (0–100, kosong bila belum diputuskan)</label>
                <input type="number" id="scoring_config_passing_threshold" name="scoring_config[passing_threshold]" value="{{ old('scoring_config.passing_threshold') }}" min="0" max="100" step="0.01">
            </div>
            <button class="btn btn-primary" type="submit">Buat Event (Draft)</button>
        </form>
    </div>
@endsection
