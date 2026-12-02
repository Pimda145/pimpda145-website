<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\AttendanceRecord;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Catat absensi sesi (B15): anggota harus terdaftar di cabang sesi. */
class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $session = $this->route('session');

        if ($session === null) {
            return false;
        }

        return Gate::allows('recordAttendance', $session);
    }

    public function rules(): array
    {
        return [
            'records' => ['required', 'array', 'min:1', 'max:200'],
            'records.*.member_id' => ['required', 'integer', 'exists:members,id'],
            'records.*.attendance_status' => ['required', 'string', 'in:'.implode(',', AttendanceRecord::STATUSES)],
            'records.*.note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
