<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Template judul/pesan notifikasi yang dikelola Admin (N6–N7).
 * Placeholder `{nama}`, `{judul}`, `{detail}` diganti saat kirim.
 *
 * @see docs/architecture/DATABASE-DICTIONARY.md §7.3
 */
class NotificationTemplate extends Model
{
    protected $table = 'notification_templates';

    protected $fillable = [
        'template_key',
        'title',
        'body',
    ];

    /**
     * Render template dengan placeholder `{kunci}` → nilai.
     * Placeholder yang tidak dikenal dibiarkan apa adanya.
     *
     * @param  array<string, string>  $placeholders
     */
    public function render(array $placeholders): array
    {
        $replace = [];

        foreach ($placeholders as $key => $value) {
            $replace['{'.$key.'}'] = $value;
        }

        return [
            'title' => strtr($this->title, $replace),
            'body' => strtr($this->body, $replace),
        ];
    }
}
