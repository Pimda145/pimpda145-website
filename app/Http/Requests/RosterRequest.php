<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\BranchMembership;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

/** Tambah anggota ke roster / pindah cabang (B5, B8): dari member record. */
class RosterRequest extends FormRequest
{
    public function authorize(): bool
    {
        $branch = $this->route('branch');

        if ($branch === null) {
            return false;
        }

        return Gate::allows('manageRoster', $branch);
    }

    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', 'exists:members,id'],
            'start_date' => ['required', 'date', 'before_or_equal:today'],
            'role' => ['nullable', 'string', 'in:'.implode(',', BranchMembership::ROLES)],
        ];
    }
}
