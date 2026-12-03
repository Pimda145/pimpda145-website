<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Notification;
use App\Models\NotificationTemplate;
use Illuminate\Support\Collection;

/**
 * Notifikasi in-app (N1–N5, API-CONTRACTS §8.8; F-16).
 * Kanal eksternal (email/WhatsApp/SMS) menunggu U-013 — rilis awal
 * in-app saja. Notifikasi hanya dibuat untuk akun aktif; pengiriman
 * tidak pernah membocorkan data pribadi ke penerima yang salah —
 * penerima selalu ditentukan eksplisit oleh pemanggil.
 */
class NotificationService
{
    /**
     * Kirim satu notifikasi ke satu akun aktif.
     * Mengembalikan null bila penerima tidak aktif/tidak ada (bukan error).
     */
    public function send(
        int $recipientAccountId,
        string $type,
        string $title,
        ?string $body = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
    ): ?Notification {
        if (! in_array($type, Notification::TYPES, true)) {
            abort(422, 'Tipe notifikasi tidak dikenal.');
        }

        $recipient = Account::query()
            ->whereKey($recipientAccountId)
            ->where('account_status', Account::STATUS_ACTIVE)
            ->first();

        if ($recipient === null) {
            return null;
        }

        return Notification::query()->create([
            'recipient_account_id' => $recipient->id,
            'type' => $type,
            'title' => mb_substr($title, 0, 255),
            'body' => $body,
            'related_type' => $relatedType,
            'related_id' => $relatedId !== null ? (string) $relatedId : null,
        ]);
    }

    /**
     * Kirim ke banyak akun aktif sekaligus (maks. 500 per panggilan —
     * siaran massal dibatasi agar tidak membanjiri antrean).
     *
     * @param  iterable<int>  $recipientAccountIds
     * @return Collection<int, Notification>
     */
    public function sendMany(
        iterable $recipientAccountIds,
        string $type,
        string $title,
        ?string $body = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
    ): Collection {
        $ids = collect($recipientAccountIds)->unique()->values();

        if ($ids->count() > 500) {
            abort(422, 'Penerima notifikasi maksimal 500 akun per pengiriman.');
        }

        $sent = collect();

        foreach ($ids as $id) {
            $notification = $this->send((int) $id, $type, $title, $body, $relatedType, $relatedId);

            if ($notification !== null) {
                $sent->push($notification);
            }
        }

        return $sent;
    }

    /**
     * Kirim memakai template Admin (N6/N7) dengan placeholder.
     * Bila template tidak ada, pakai judul/pesan yang diberikan.
     *
     * @param  array<string, string>  $placeholders
     */
    public function sendFromTemplate(
        string $templateKey,
        int $recipientAccountId,
        string $type,
        array $placeholders,
        ?string $fallbackTitle = null,
        ?string $fallbackBody = null,
        ?string $relatedType = null,
        ?int $relatedId = null,
    ): ?Notification {
        $template = NotificationTemplate::query()->where('template_key', $templateKey)->first();

        if ($template === null) {
            if ($fallbackTitle === null) {
                return null;
            }

            return $this->send($recipientAccountId, $type, $fallbackTitle, $fallbackBody, $relatedType, $relatedId);
        }

        $rendered = $template->render($placeholders);

        return $this->send($recipientAccountId, $type, $rendered['title'], $rendered['body'], $relatedType, $relatedId);
    }

    /** Daftar notifikasi milik satu akun (terbaru dulu). */
    public function listFor(Account $account, array $filters, int $perPage = 15)
    {
        $query = Notification::query()
            ->where('recipient_account_id', $account->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['is_read'])) {
            $query->whereNull('read_at');
        }

        return $query->paginate($perPage);
    }

    public function unreadCount(Account $account): int
    {
        return Notification::query()
            ->where('recipient_account_id', $account->id)
            ->whereNull('read_at')
            ->count();
    }

    /** Tandai satu notifikasi milik akun sebagai dibaca. */
    public function markRead(Account $account, Notification $notification): Notification
    {
        if ((int) $notification->recipient_account_id !== (int) $account->id) {
            abort(403, 'Notifikasi ini bukan milik Anda.');
        }

        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return $notification->refresh();
    }

    /** Tandai semua notifikasi milik akun sebagai dibaca. */
    public function markAllRead(Account $account): int
    {
        return Notification::query()
            ->where('recipient_account_id', $account->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /** ID akun aktif (untuk siaran pengumuman ke seluruh anggota). */
    public function activeAccountIds(): Collection
    {
        return Account::query()
            ->where('account_status', Account::STATUS_ACTIVE)
            ->pluck('id');
    }

    /** ID akun aktif dengan kode klasifikasi tertentu. */
    public function activeAccountIdsByLevel(array $levelCodes): Collection
    {
        if ($levelCodes === []) {
            return $this->activeAccountIds();
        }

        return Account::query()
            ->where('account_status', Account::STATUS_ACTIVE)
            ->whereHas('member.level', fn ($q) => $q->whereIn('code', $levelCodes))
            ->pluck('id');
    }
}
