<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Member;
use App\Services\ProfilePhotoService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Upload foto profil — jalur KHUSUS pengganti pengiriman `photo_path`
 * mentah (yang tetap DITOLAK 422 di UpdateProfileRequest /
 * UpdateMemberRequest: path ditentukan server, bukan klien).
 *
 * Dua pemakaian, dipilih dari route:
 * - tanpa parameter `{member}` (profil sendiri): anggota mengunggah
 *   fotonya sendiri — perlu permission `profile.edit.own`;
 * - dengan parameter `{member}` (Admin): Admin mengatur foto anggota
 *   mana pun — perlu `member.edit` + Policy `update` atas member itu.
 *
 * Field: `photo` (file gambar jpg/jpeg/png/webp, maks. 5 MB).
 * Validasi isi file (bukan hanya MIME browser) diulang di
 * ProfilePhotoService::processImage.
 */
class UploadProfilePhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        $member = $this->route('member');

        if ($member instanceof Member) {
            return $this->user()->can('update', $member);
        }

        return $this->user()->can('profile.edit.own');
    }

    public function rules(): array
    {
        return [
            'photo' => [
                'required',
                'file',
                'image',
                'mimes:'.implode(',', ProfilePhotoService::ALLOWED_EXTENSIONS),
                'max:'.ProfilePhotoService::MAX_PHOTO_KB,
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.required' => 'Pilih file foto terlebih dahulu.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Foto profil harus berformat jpg, jpeg, png, atau webp.',
            'photo.max' => 'Ukuran foto profil maksimal 5 MB.',
        ];
    }
}
