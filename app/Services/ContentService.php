<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Activity;
use App\Models\ActivityAttendance;
use App\Models\ActivityCategory;
use App\Models\ActivityRegistration;
use App\Models\Announcement;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\Material;
use App\Models\MaterialAttachment;
use App\Models\MaterialCategory;
use App\Models\MaterialProgress;
use App\Models\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Logika materi, kegiatan, pengumuman & galeri (Tahap 06).
 *
 * Alur status: draft → scheduled → published → (expired) / archived.
 * Hanya konten `published` yang masih dalam masa berlaku yang tampil
 * di kanal publik/anggota; draft tidak pernah tampil di luar pengelola.
 */
class ContentService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly PermissionService $permissions,
        private readonly NotificationService $notifications,
    ) {}

    /** Slug unik di dalam tabel terkait. */
    public function uniqueSlug(string $table, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name, '-', 'id') ?: 'item';
        $slug = $base;
        $suffix = 2;

        while (true) {
            $exists = DB::table($table)
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists();

            if (! $exists) {
                return $slug;
            }

            $slug = $base.'-'.$suffix++;
        }
    }

    // -----------------------------------------------------------------
    // Kategori materi
    // -----------------------------------------------------------------

    public function createMaterialCategory(string $name, ?string $description): MaterialCategory
    {
        return MaterialCategory::query()->create([
            'name' => $name,
            'slug' => $this->uniqueSlug('material_categories', $name),
            'description' => $description,
        ]);
    }

    public function updateMaterialCategory(MaterialCategory $category, array $data): MaterialCategory
    {
        $category->fill($data);
        $category->save();

        return $category->fresh();
    }

    public function deleteMaterialCategory(MaterialCategory $category, Account $actor, string $reason): void
    {
        if ($category->materials()->exists()) {
            abort(409, 'Kategori masih dipakai oleh materi; pindahkan materi terlebih dahulu.');
        }

        $category->delete();

        $this->audit->log($actor, 'content.material_category.delete', 'material_categories', $category->id, ['name' => $category->name], null, $reason);
    }

    // -----------------------------------------------------------------
    // Materi
    // -----------------------------------------------------------------

    /** Materi yang boleh dibaca akun ini (draft hanya untuk pengelola). */
    public function visibleMaterials(Account $account, array $filters, int $perPage = 15)
    {
        $query = Material::query()->with(['category', 'author']);

        if ($this->permissions->has($account, 'content.create')) {
            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
            }
        } else {
            $query->where('status', Material::STATUS_PUBLISHED)
                ->where(function ($q): void {
                    $q->whereNull('published_at')->orWhere('published_at', '<=', now());
                })
                ->where(function ($q): void {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                });
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['q'])) {
            $query->where('title', 'like', '%'.$filters['q'].'%');
        }

        $page = $query->orderByDesc('published_at')->orderByDesc('id')->paginate($perPage);

        // Terapkan audience di memori (bukan kondisi query) agar aturan
        // target_levels (JSON) tetap konsisten dengan model.
        $page->setCollection(
            $page->getCollection()->filter(function (Material $material) use ($account): bool {
                if ($this->permissions->has($account, 'content.create')) {
                    return true;
                }

                return $material->visibleToAudience($account);
            })->values(),
        );

        return $page;
    }

    public function createMaterial(array $data, Account $actor): Material
    {
        $material = Material::query()->create([
            'category_id' => $data['category_id'],
            'author_account_id' => $actor->id,
            'updated_by' => $actor->id,
            'title' => $data['title'],
            'slug' => $this->uniqueSlug('materials', $data['title']),
            'body' => $data['body'],
            'target_levels' => $data['target_levels'] ?? [],
            'is_required' => (bool) ($data['is_required'] ?? false),
            'status' => Material::STATUS_DRAFT,
        ]);

        $this->audit->log($actor, 'content.material.create', 'materials', $material->id, null, ['title' => $material->title]);

        return $material;
    }

    public function updateMaterial(Material $material, array $data, Account $actor): Material
    {
        $before = $material->only(['title', 'body', 'category_id', 'target_levels', 'is_required', 'status']);
        $data['updated_by'] = $actor->id;
        $material->fill($data);
        $material->save();

        $this->audit->log($actor, 'content.material.update', 'materials', $material->id, $before, $material->only(array_keys($before)));

        return $material->fresh();
    }

    /** Terbitkan materi (status published/scheduled sesuai tanggal). */
    public function publishMaterial(Material $material, ?string $publishedAt, ?string $expiresAt, Account $actor): Material
    {
        $before = ['status' => $material->status];

        $material->update([
            'published_at' => $publishedAt,
            'expires_at' => $expiresAt,
            'status' => $publishedAt !== null && \Illuminate\Support\Carbon::parse($publishedAt)->isFuture()
                ? Material::STATUS_SCHEDULED
                : Material::STATUS_PUBLISHED,
        ]);

        $this->audit->log($actor, 'content.material.publish', 'materials', $material->id, $before, ['status' => $material->status]);

        // Notifikasi materi baru ke audience (Tahap 09, F-16): bila
        // materi diterbitkan sekarang (bukan terjadwal).
        if ($material->status === Material::STATUS_PUBLISHED) {
            $this->notifications->sendMany(
                $this->notifications->activeAccountIdsByLevel($material->target_levels ?? [])->all(),
                Notification::TYPE_MATERIAL_NEW,
                'Materi baru: '.$material->title,
                'Materi "'.$material->title.'" sudah diterbitkan.',
                'materials',
                $material->id,
            );
        }

        return $material->fresh();
    }

    public function archiveMaterial(Material $material, Account $actor, string $reason): Material
    {
        $before = ['status' => $material->status];
        $material->update(['status' => Material::STATUS_ARCHIVED]);

        $this->audit->log($actor, 'content.material.archive', 'materials', $material->id, $before, ['status' => Material::STATUS_ARCHIVED], $reason);

        return $material->fresh();
    }

    public function attachFile(Material $material, int $fileAssetId, ?string $label, int $sortOrder): MaterialAttachment
    {
        return MaterialAttachment::query()->create([
            'material_id' => $material->id,
            'file_asset_id' => $fileAssetId,
            'label' => $label,
            'sort_order' => $sortOrder,
        ]);
    }

    public function markProgress(Material $material, Account $account, bool $completed): MaterialProgress
    {
        return MaterialProgress::query()->updateOrCreate(
            ['material_id' => $material->id, 'account_id' => $account->id],
            [
                'opened_at' => now(),
                'completed_at' => $completed ? now() : null,
            ],
        );
    }

    // -----------------------------------------------------------------
    // Kategori & kegiatan
    // -----------------------------------------------------------------

    public function createActivityCategory(string $name): ActivityCategory
    {
        return ActivityCategory::query()->create([
            'name' => $name,
            'slug' => $this->uniqueSlug('activity_categories', $name),
        ]);
    }

    /** Kegiatan terbit untuk kanal publik/anggota (tanpa data pendaftar). */
    public function publicActivities(array $filters, int $perPage = 15)
    {
        $query = Activity::query()->with('category')
            ->where('status', Activity::STATUS_PUBLISHED)
            ->where(function ($q): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['q'])) {
            $query->where('title', 'like', '%'.$filters['q'].'%');
        }

        if (! empty($filters['upcoming'])) {
            $query->where('starts_at', '>=', now())->orderBy('starts_at');
        } else {
            $query->orderByDesc('starts_at');
        }

        return $query->paginate($perPage);
    }

    public function createActivity(array $data, Account $actor): Activity
    {
        $activity = Activity::query()->create([
            'category_id' => $data['category_id'] ?? null,
            'created_by' => $actor->id,
            'title' => $data['title'],
            'slug' => $this->uniqueSlug('activities', $data['title']),
            'description' => $data['description'] ?? null,
            'organizer' => $data['organizer'] ?? null,
            'starts_at' => $data['starts_at'],
            'ends_at' => $data['ends_at'] ?? null,
            'location' => $data['location'] ?? null,
            'target_audience' => $data['target_audience'] ?? null,
            'requirements' => $data['requirements'] ?? null,
            'contact_info' => $data['contact_info'] ?? null,
            'registration_enabled' => (bool) ($data['registration_enabled'] ?? false),
            'quota' => $data['quota'] ?? null,
            'registration_open_at' => $data['registration_open_at'] ?? null,
            'registration_close_at' => $data['registration_close_at'] ?? null,
            'status' => Activity::STATUS_DRAFT,
        ]);

        $this->audit->log($actor, 'content.activity.create', 'activities', $activity->id, null, ['title' => $activity->title]);

        return $activity;
    }

    public function updateActivity(Activity $activity, array $data, Account $actor): Activity
    {
        $before = $activity->only(['title', 'description', 'starts_at', 'ends_at', 'location', 'status', 'registration_enabled', 'quota']);
        $activity->fill($data);
        $activity->save();

        $this->audit->log($actor, 'content.activity.update', 'activities', $activity->id, $before, $activity->only(array_keys($before)));

        return $activity->fresh();
    }

    public function publishActivity(Activity $activity, Account $actor): Activity
    {
        $before = ['status' => $activity->status];
        $activity->update(['status' => Activity::STATUS_PUBLISHED, 'published_at' => now()]);

        $this->audit->log($actor, 'content.activity.publish', 'activities', $activity->id, $before, ['status' => Activity::STATUS_PUBLISHED]);

        // Notifikasi kegiatan baru ke peserta terdaftar (Tahap 09).
        $recipientIds = $activity->registrations()
            ->where('status', ActivityRegistration::STATUS_REGISTERED)
            ->with('member')
            ->get()
            ->map(fn (ActivityRegistration $r): int => (int) $r->member->account_id)
            ->all();
        $this->notifications->sendMany(
            $recipientIds,
            Notification::TYPE_ACTIVITY_NEW,
            'Kegiatan: '.$activity->title,
            'Kegiatan "'.$activity->title.'" sudah diterbitkan.',
            'activities',
            $activity->id,
        );

        return $activity->fresh();
    }

    public function archiveActivity(Activity $activity, Account $actor, string $reason): Activity
    {
        $before = ['status' => $activity->status];
        $activity->update(['status' => Activity::STATUS_ARCHIVED]);

        $this->audit->log($actor, 'content.activity.archive', 'activities', $activity->id, $before, ['status' => Activity::STATUS_ARCHIVED], $reason);

        return $activity->fresh();
    }

    /**
     * Daftar ke kegiatan: cek jendela pendaftaran, kuota (lock baris
     * kegiatan), lalu kunci unik (activity_id, member_id) di DB.
     * Pendaftaran ulang setelah pembatalan mengaktifkan kembali baris.
     */
    public function registerToActivity(Activity $activity, int $memberId, Account $actor): ActivityRegistration
    {
        return DB::transaction(function () use ($activity, $memberId, $actor): ActivityRegistration {
            $locked = Activity::query()->lockForUpdate()->findOrFail($activity->id);

            if (! $locked->registrationOpenNow()) {
                abort(409, 'Pendaftaran kegiatan ini tidak sedang dibuka.');
            }

            if ($locked->quotaReached()) {
                abort(409, 'Kuota kegiatan sudah penuh.');
            }

            $existing = ActivityRegistration::query()
                ->where('activity_id', $activity->id)
                ->where('member_id', $memberId)
                ->first();

            if ($existing !== null && $existing->status === ActivityRegistration::STATUS_REGISTERED) {
                abort(409, 'Anggota sudah terdaftar pada kegiatan ini.');
            }

            if ($existing !== null) {
                $existing->update([
                    'status' => ActivityRegistration::STATUS_REGISTERED,
                    'registered_at' => now(),
                    'cancelled_at' => null,
                ]);

                $this->audit->log($actor, 'content.activity.register', 'activity_registrations', $existing->id, ['status' => 'cancelled'], ['status' => 'registered']);

                return $existing->fresh();
            }

            $registration = ActivityRegistration::query()->create([
                'activity_id' => $activity->id,
                'member_id' => $memberId,
                'status' => ActivityRegistration::STATUS_REGISTERED,
                'registered_at' => now(),
            ]);

            $this->audit->log($actor, 'content.activity.register', 'activity_registrations', $registration->id, null, [
                'activity_id' => $activity->id,
                'member_id' => $memberId,
            ]);

            return $registration;
        });
    }

    public function cancelRegistration(ActivityRegistration $registration, Account $actor): ActivityRegistration
    {
        if ($registration->status === ActivityRegistration::STATUS_CANCELLED) {
            abort(409, 'Pendaftaran sudah dibatalkan.');
        }

        $registration->update([
            'status' => ActivityRegistration::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        $this->audit->log($actor, 'content.activity.register.cancel', 'activity_registrations', $registration->id, ['status' => 'registered'], ['status' => 'cancelled']);

        return $registration->fresh();
    }

    /**
     * @param  array<int, array{member_id:int, attendance_status:string}>  $records
     */
    public function recordActivityAttendance(Activity $activity, array $records, Account $actor): Collection
    {
        return DB::transaction(function () use ($activity, $records, $actor): Collection {
            $saved = collect();

            foreach ($records as $record) {
                $saved->push(ActivityAttendance::query()->updateOrCreate(
                    ['activity_id' => $activity->id, 'member_id' => $record['member_id']],
                    [
                        'attendance_status' => $record['attendance_status'],
                        'recorded_by' => $actor->id,
                        'recorded_at' => now(),
                    ],
                ));
            }

            $this->audit->log($actor, 'content.activity.attendance', 'activities', $activity->id, null, ['count' => $saved->count()]);

            return $saved;
        });
    }

    // -----------------------------------------------------------------
    // Pengumuman
    // -----------------------------------------------------------------

    /** Pengumuman terbit untuk kanal publik/anggota. */
    public function publicAnnouncements(int $limit = 10)
    {
        return Announcement::query()
            ->where('status', Announcement::STATUS_PUBLISHED)
            ->where(function ($q): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->where(function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    public function createAnnouncement(array $data, Account $actor): Announcement
    {
        $announcement = Announcement::query()->create([
            'created_by' => $actor->id,
            'title' => $data['title'],
            'body' => $data['body'],
            'status' => Announcement::STATUS_DRAFT,
            'published_at' => $data['published_at'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
        ]);

        $this->audit->log($actor, 'content.announcement.create', 'announcements', $announcement->id, null, ['title' => $announcement->title]);

        return $announcement;
    }

    public function updateAnnouncement(Announcement $announcement, array $data, Account $actor): Announcement
    {
        $before = $announcement->only(['title', 'body', 'status', 'published_at', 'expires_at']);
        $announcement->fill($data);
        $announcement->save();

        $this->audit->log($actor, 'content.announcement.update', 'announcements', $announcement->id, $before, $announcement->only(array_keys($before)));

        return $announcement->fresh();
    }

    public function publishAnnouncement(Announcement $announcement, Account $actor): Announcement
    {
        $before = ['status' => $announcement->status];
        $announcement->update(['status' => Announcement::STATUS_PUBLISHED, 'published_at' => now()]);

        $this->audit->log($actor, 'content.announcement.publish', 'announcements', $announcement->id, $before, ['status' => Announcement::STATUS_PUBLISHED]);

        // Pengumuman terbit diberitahukan ke seluruh akun aktif (Tahap 09).
        $this->notifications->sendMany(
            $this->notifications->activeAccountIds()->all(),
            Notification::TYPE_ANNOUNCEMENT,
            'Pengumuman: '.$announcement->title,
            mb_substr($announcement->body ?? '', 0, 500),
            'announcements',
            $announcement->id,
        );

        return $announcement->fresh();
    }

    // -----------------------------------------------------------------
    // Galeri
    // -----------------------------------------------------------------

    /** Album terbit untuk kanal publik. */
    public function publicAlbums(int $perPage = 12)
    {
        return GalleryAlbum::query()
            ->where('status', GalleryAlbum::STATUS_PUBLISHED)
            ->where(function ($q): void {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->orderByDesc('published_at')
            ->paginate($perPage);
    }

    public function createGalleryAlbum(array $data, Account $actor): GalleryAlbum
    {
        $album = GalleryAlbum::query()->create([
            'activity_id' => $data['activity_id'] ?? null,
            'created_by' => $actor->id,
            'title' => $data['title'],
            'slug' => $this->uniqueSlug('gallery_albums', $data['title']),
            'description' => $data['description'] ?? null,
            'status' => GalleryAlbum::STATUS_DRAFT,
        ]);

        $this->audit->log($actor, 'content.gallery.create', 'gallery_albums', $album->id, null, ['title' => $album->title]);

        return $album;
    }

    public function updateGalleryAlbum(GalleryAlbum $album, array $data, Account $actor): GalleryAlbum
    {
        $before = $album->only(['title', 'description', 'activity_id', 'status']);
        $album->fill($data);
        $album->save();

        $this->audit->log($actor, 'content.gallery.update', 'gallery_albums', $album->id, $before, $album->only(array_keys($before)));

        return $album->fresh();
    }

    public function publishGalleryAlbum(GalleryAlbum $album, Account $actor): GalleryAlbum
    {
        if ($album->items()->doesntExist()) {
            abort(409, 'Album belum memiliki item media.');
        }

        $before = ['status' => $album->status];
        $album->update(['status' => GalleryAlbum::STATUS_PUBLISHED, 'published_at' => now()]);

        $this->audit->log($actor, 'content.gallery.publish', 'gallery_albums', $album->id, $before, ['status' => GalleryAlbum::STATUS_PUBLISHED]);

        return $album->fresh();
    }

    /** Tambah item media (alt_text wajib untuk item publik — aksesibilitas). */
    public function addGalleryItem(GalleryAlbum $album, int $fileAssetId, ?string $title, string $altText): GalleryItem
    {
        $sortOrder = (int) ($album->items()->max('sort_order') ?? -1) + 1;

        return GalleryItem::query()->create([
            'album_id' => $album->id,
            'file_asset_id' => $fileAssetId,
            'title' => $title,
            'alt_text' => $altText,
            'sort_order' => $sortOrder,
        ]);
    }
}
