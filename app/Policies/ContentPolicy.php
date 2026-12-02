<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Account;
use App\Models\Activity;
use App\Models\Announcement;
use App\Models\GalleryAlbum;
use App\Models\Material;
use App\Services\PermissionService;

/**
 * Otorisasi konten (Tahap 06): materi, kegiatan, pengumuman, galeri.
 * - Pengelola konten (`content.create` / `content.publish` / `activity.manage` /
 *   `gallery.manage` / `announcement.manage`): CRUD + terbit.
 * - Anggota (`material.view`): hanya materi terbit sesuai audience.
 * - Publik: hanya konten terbit (tanpa login), tanpa data pribadi.
 */
class ContentPolicy
{
    public function __construct(
        private readonly PermissionService $permissions,
    ) {}

    public function viewAny(Account $account): bool
    {
        return $this->permissions->has($account, 'material.view');
    }

    public function manageContent(Account $account, ?Material $material = null): bool
    {
        return $this->permissions->has($account, 'content.create');
    }

    public function publishContent(Account $account, ?Material $material = null): bool
    {
        return $this->permissions->has($account, 'content.publish');
    }

    public function viewMaterial(Account $account, Material $material): bool
    {
        if ($this->permissions->has($account, 'content.create')) {
            return true;
        }

        return $this->permissions->has($account, 'material.view')
            && $material->isPublishedNow()
            && $material->visibleToAudience($account);
    }

    public function manageActivity(Account $account, ?Activity $activity = null): bool
    {
        return $this->permissions->has($account, 'activity.manage');
    }

    public function viewActivity(Account $account, Activity $activity): bool
    {
        if ($this->permissions->has($account, 'activity.manage')) {
            return true;
        }

        return $activity->isPublishedNow();
    }

    public function manageAnnouncement(Account $account, ?Announcement $announcement = null): bool
    {
        return $this->permissions->has($account, 'announcement.manage');
    }

    public function manageGallery(Account $account, ?GalleryAlbum $album = null): bool
    {
        return $this->permissions->has($account, 'gallery.manage');
    }

    public function viewGalleryAlbum(Account $account, GalleryAlbum $album): bool
    {
        if ($this->permissions->has($account, 'gallery.manage')) {
            return true;
        }

        return $album->isPublishedNow();
    }
}
