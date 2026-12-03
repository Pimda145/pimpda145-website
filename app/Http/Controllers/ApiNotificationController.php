<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API JSON internal notifikasi in-app — Tahap 09 (API-CONTRACTS §8.8,
 * N1–N5). Envelope { success, data, meta, errors } (§3.1).
 * Kanal eksternal menunggu U-013 — rilis awal in-app saja.
 */
class ApiNotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly PermissionService $permissions,
    ) {}

    /** N1 — daftar notifikasi milik sendiri. */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'filter.type' => ['nullable', 'string', 'in:'.implode(',', Notification::TYPES)],
            'filter.is_read' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $filters = [];
        if ($request->query('filter.type') !== null) {
            $filters['type'] = $request->query('filter.type');
        }
        if ($request->boolean('filter.is_read')) {
            $filters['is_read'] = true;
        }

        $page = $this->notifications->listFor(
            $request->user(),
            $filters,
            (int) ($request->query('per_page') ?? 15),
        );

        return response()->json([
            'success' => true,
            'data' => $page->getCollection()->map(fn (Notification $n): array => $this->summary($n))->all(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'last_page' => $page->lastPage(),
                'unread_count' => $this->notifications->unreadCount($request->user()),
            ],
            'errors' => null,
        ]);
    }

    /** N2 — jumlah notifikasi belum dibaca (badge header). */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ['unread_count' => $this->notifications->unreadCount($request->user())],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** N3 — tandai satu notifikasi milik sendiri sebagai dibaca. */
    public function read(Request $request, Notification $notification): JsonResponse
    {
        $notification = $this->notifications->markRead($request->user(), $notification);

        return response()->json([
            'success' => true,
            'data' => $this->summary($notification),
            'meta' => null,
            'errors' => null,
        ]);
    }

    /** N4 — tandai semua notifikasi milik sendiri sebagai dibaca. */
    public function readAll(Request $request): JsonResponse
    {
        $count = $this->notifications->markAllRead($request->user());

        return response()->json([
            'success' => true,
            'data' => ['marked_read' => $count],
            'meta' => null,
            'errors' => null,
        ]);
    }

    /**
     * N5 — kirim notifikasi in-app (Admin). Penerima: daftar akun
     * eksplisit ATAU filter (`all` = seluruh akun aktif,
     * `level:<kode>` = akun aktif satu klasifikasi).
     */
    public function send(Request $request): JsonResponse
    {
        if (! $this->permissions->has($request->user(), 'admin.access')) {
            abort(403, 'Permission admin.access diperlukan.');
        }

        $data = $request->validate([
            'recipient_account_ids' => ['nullable', 'array', 'max:500'],
            'recipient_account_ids.*' => ['integer', 'exists:accounts,id'],
            'recipient_filter' => ['nullable', 'string', 'max:100'],
            'type' => ['required', 'string', 'in:'.implode(',', Notification::TYPES)],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:2000'],
            'related_type' => ['nullable', 'string', 'max:100'],
            'related_id' => ['nullable', 'integer'],
        ]);

        if (empty($data['recipient_account_ids']) && empty($data['recipient_filter'])) {
            abort(422, 'Tentukan penerima: recipient_account_ids atau recipient_filter.');
        }

        $recipientIds = $data['recipient_account_ids'] ?? [];

        if (! empty($data['recipient_filter'])) {
            $filter = $data['recipient_filter'];

            if ($filter === 'all') {
                $recipientIds = $this->notifications->activeAccountIds()->all();
            } elseif (str_starts_with($filter, 'level:')) {
                $code = substr($filter, 6);

                if (! \App\Models\MemberLevel::query()->where('code', $code)->exists()) {
                    abort(422, 'Kode klasifikasi pada recipient_filter tidak dikenal.');
                }

                $recipientIds = $this->notifications
                    ->activeAccountIdsByLevel([$code])->all();
            } else {
                abort(422, 'recipient_filter tidak dikenal (pakai "all" atau "level:<kode>").');
            }
        }

        $sent = $this->notifications->sendMany(
            $recipientIds,
            $data['type'],
            $data['title'],
            $data['body'] ?? null,
            $data['related_type'] ?? null,
            $data['related_id'] ?? null,
        );

        return response()->json([
            'success' => true,
            'data' => ['sent_count' => $sent->count()],
            'meta' => null,
            'errors' => null,
        ], 201);
    }

    private function summary(Notification $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'title' => $notification->title,
            'body' => $notification->body,
            'related_type' => $notification->related_type,
            'related_id' => $notification->related_id,
            'read_at' => $notification->read_at?->toDateTimeString(),
            'created_at' => $notification->created_at?->toDateTimeString(),
        ];
    }
}
