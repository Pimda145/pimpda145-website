<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ActivityRequest;
use App\Http\Requests\AnnouncementRequest;
use App\Http\Requests\FileUploadRequest;
use App\Http\Requests\GalleryAlbumRequest;
use App\Http\Requests\MaterialRequest;
use App\Http\Requests\PublishMaterialRequest;
use App\Models\Activity;
use App\Models\ActivityCategory;
use App\Models\Announcement;
use App\Models\GalleryAlbum;
use App\Models\GalleryItem;
use App\Models\Material;
use App\Models\MaterialCategory;
use App\Models\MemberLevel;
use App\Services\ContentService;
use App\Services\FileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Panel Admin — Materi, Kegiatan, Pengumuman, Galeri (Tahap 06).
 * Semua aksi memeriksa permission di backend; publikasi terpisah dari
 * pembuatan (draft tidak tampil publik).
 */
class ContentController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
        private readonly FileService $files,
    ) {}

    /**
     * Pemeriksaan permission teknis untuk aksi tanpa model (daftar, buat).
     * Kunci permission diperiksa lewat Gate::before → PermissionService.
     */
    private function requirePermission(string $permissionKey): void
    {
        abort_unless(Gate::allows($permissionKey), 403);
    }

    // -----------------------------------------------------------------
    // Materi
    // -----------------------------------------------------------------

    public function materials(Request $request): View
    {
        $this->requirePermission('content.create');

        $materials = $this->content->visibleMaterials($request->user(), [
            'q' => $request->query('q'),
            'category_id' => $request->query('category_id') !== null ? (int) $request->query('category_id') : null,
            'status' => $request->query('status'),
        ], 15);

        return view('admin.materials.index', [
            'materials' => $materials,
            'categories' => MaterialCategory::query()->orderBy('name')->get(),
            'statuses' => Material::STATUSES,
            'filters' => $request->only(['q', 'category_id', 'status']),
        ]);
    }

    public function createMaterial(): View
    {
        $this->requirePermission('content.create');

        return view('admin.materials.create', [
            'categories' => MaterialCategory::query()->orderBy('name')->get(),
            'levels' => MemberLevel::query()->orderBy('ordinal')->get(),
        ]);
    }

    public function storeMaterial(MaterialRequest $request): RedirectResponse
    {
        $material = $this->content->createMaterial($request->validated(), $request->user());

        return redirect()->route('admin.materials.show', $material)->with('status', 'Materi dibuat sebagai draft.');
    }

    public function showMaterial(Material $material): View
    {
        $this->requirePermission('content.create');

        return view('admin.materials.show', ['material' => $material->load(['category', 'attachments.fileAsset'])]);
    }

    public function editMaterial(Material $material): View
    {
        $this->requirePermission('content.create');

        return view('admin.materials.edit', [
            'material' => $material,
            'categories' => MaterialCategory::query()->orderBy('name')->get(),
            'levels' => MemberLevel::query()->orderBy('ordinal')->get(),
        ]);
    }

    public function updateMaterial(MaterialRequest $request, Material $material): RedirectResponse
    {
        $this->content->updateMaterial($material, $request->validated(), $request->user());

        return redirect()->route('admin.materials.show', $material)->with('status', 'Materi diperbarui.');
    }

    public function publishMaterial(PublishMaterialRequest $request, Material $material): RedirectResponse
    {
        $this->content->publishMaterial(
            $material,
            $request->validated('published_at'),
            $request->validated('expires_at'),
            $request->user(),
        );

        return redirect()->route('admin.materials.show', $material)->with('status', 'Materi diterbitkan.');
    }

    public function archiveMaterial(Request $request, Material $material): RedirectResponse
    {
        $this->requirePermission('content.create');
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $this->content->archiveMaterial($material, $request->user(), $request->input('reason'));

        return redirect()->route('admin.materials.index')->with('status', 'Materi diarsipkan.');
    }

    public function attachMaterialFile(FileUploadRequest $request, Material $material): RedirectResponse
    {
        $asset = $this->files->store(
            $request->file('file'),
            $request->user(),
            'private',
            FileService::DOCUMENT_EXTENSIONS,
            'materials',
        );

        $this->content->attachFile(
            $material,
            $asset->id,
            $request->input('label'),
            (int) ($material->attachments()->max('sort_order') ?? -1) + 1,
        );

        return redirect()->route('admin.materials.show', $material)->with('status', 'Lampiran ditambahkan.');
    }

    public function storeMaterialCategory(Request $request): RedirectResponse
    {
        $this->requirePermission('content.create');
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->content->createMaterialCategory($request->input('name'), $request->input('description'));

        return redirect()->route('admin.materials.index')->with('status', 'Kategori materi dibuat.');
    }

    // -----------------------------------------------------------------
    // Kegiatan
    // -----------------------------------------------------------------

    public function activities(Request $request): View
    {
        $this->requirePermission('activity.manage');

        $query = Activity::query()->with('category')->orderByDesc('starts_at');

        if ($request->query('status') !== null) {
            $query->where('status', $request->query('status'));
        }

        return view('admin.activities.index', [
            'activities' => $query->paginate(15),
            'statuses' => Activity::STATUSES,
            'filters' => $request->only(['status']),
        ]);
    }

    public function createActivity(): View
    {
        $this->requirePermission('activity.manage');

        return view('admin.activities.create', [
            'categories' => ActivityCategory::query()->orderBy('name')->get(),
        ]);
    }

    public function storeActivity(ActivityRequest $request): RedirectResponse
    {
        $activity = $this->content->createActivity($request->validated(), $request->user());

        return redirect()->route('admin.activities.show', $activity)->with('status', 'Kegiatan dibuat sebagai draft.');
    }

    public function showActivity(Activity $activity): View
    {
        $this->requirePermission('activity.manage');

        return view('admin.activities.show', [
            'activity' => $activity->load('category'),
            'registrations' => $activity->registrations()->with(['member.level', 'member.account'])->orderByDesc('registered_at')->paginate(15),
        ]);
    }

    public function editActivity(Activity $activity): View
    {
        $this->requirePermission('activity.manage');

        return view('admin.activities.edit', [
            'activity' => $activity,
            'categories' => ActivityCategory::query()->orderBy('name')->get(),
        ]);
    }

    public function updateActivity(ActivityRequest $request, Activity $activity): RedirectResponse
    {
        $this->content->updateActivity($activity, $request->validated(), $request->user());

        return redirect()->route('admin.activities.show', $activity)->with('status', 'Kegiatan diperbarui.');
    }

    public function publishActivity(Request $request, Activity $activity): RedirectResponse
    {
        $this->requirePermission('activity.manage');

        $this->content->publishActivity($activity, $request->user());

        return redirect()->route('admin.activities.show', $activity)->with('status', 'Kegiatan diterbitkan.');
    }

    public function archiveActivity(Request $request, Activity $activity): RedirectResponse
    {
        $this->requirePermission('activity.manage');
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $this->content->archiveActivity($activity, $request->user(), $request->input('reason'));

        return redirect()->route('admin.activities.index')->with('status', 'Kegiatan diarsipkan.');
    }

    public function recordActivityAttendance(Request $request, Activity $activity): RedirectResponse
    {
        $this->requirePermission('activity.manage');

        $request->validate([
            'records' => ['required', 'array', 'min:1', 'max:200'],
            'records.*.member_id' => ['required', 'integer', 'exists:members,id'],
            'records.*.attendance_status' => ['required', 'string', 'in:present,absent,excused,late'],
        ]);

        $this->content->recordActivityAttendance($activity, $request->input('records'), $request->user());

        return redirect()->route('admin.activities.show', $activity)->with('status', 'Kehadiran kegiatan tercatat.');
    }

    public function storeActivityCategory(Request $request): RedirectResponse
    {
        $this->requirePermission('activity.manage');
        $request->validate(['name' => ['required', 'string', 'max:255']]);

        $this->content->createActivityCategory($request->input('name'));

        return redirect()->route('admin.activities.index')->with('status', 'Kategori kegiatan dibuat.');
    }

    // -----------------------------------------------------------------
    // Pengumuman
    // -----------------------------------------------------------------

    public function announcements(Request $request): View
    {
        $this->requirePermission('announcement.manage');

        $query = Announcement::query()->orderByDesc('published_at')->orderByDesc('id');

        if ($request->query('status') !== null) {
            $query->where('status', $request->query('status'));
        }

        return view('admin.announcements.index', [
            'announcements' => $query->paginate(15),
            'statuses' => Announcement::STATUSES,
            'filters' => $request->only(['status']),
        ]);
    }

    public function createAnnouncement(): View
    {
        $this->requirePermission('announcement.manage');

        return view('admin.announcements.create');
    }

    public function storeAnnouncement(AnnouncementRequest $request): RedirectResponse
    {
        $this->content->createAnnouncement($request->validated(), $request->user());

        return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman dibuat sebagai draft.');
    }

    public function editAnnouncement(Announcement $announcement): View
    {
        $this->requirePermission('announcement.manage');

        return view('admin.announcements.edit', ['announcement' => $announcement]);
    }

    public function updateAnnouncement(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $this->content->updateAnnouncement($announcement, $request->validated(), $request->user());

        return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman diperbarui.');
    }

    public function publishAnnouncement(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->requirePermission('announcement.manage');

        $this->content->publishAnnouncement($announcement, $request->user());

        return redirect()->route('admin.announcements.index')->with('status', 'Pengumuman diterbitkan.');
    }

    // -----------------------------------------------------------------
    // Galeri
    // -----------------------------------------------------------------

    public function gallery(Request $request): View
    {
        $this->requirePermission('gallery.manage');

        $query = GalleryAlbum::query()->with('activity')->orderByDesc('published_at')->orderByDesc('id');

        if ($request->query('status') !== null) {
            $query->where('status', $request->query('status'));
        }

        return view('admin.gallery.index', [
            'albums' => $query->paginate(15),
            'statuses' => GalleryAlbum::STATUSES,
            'filters' => $request->only(['status']),
        ]);
    }

    public function createGalleryAlbum(): View
    {
        $this->requirePermission('gallery.manage');

        return view('admin.gallery.create', [
            'activities' => Activity::query()->orderByDesc('starts_at')->limit(50)->get(),
        ]);
    }

    public function storeGalleryAlbum(GalleryAlbumRequest $request): RedirectResponse
    {
        $album = $this->content->createGalleryAlbum($request->validated(), $request->user());

        return redirect()->route('admin.gallery.show', $album)->with('status', 'Album dibuat sebagai draft.');
    }

    public function showGalleryAlbum(GalleryAlbum $album): View
    {
        $this->requirePermission('gallery.manage');

        return view('admin.gallery.show', ['album' => $album->load(['activity', 'items.fileAsset'])]);
    }

    public function publishGalleryAlbum(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $this->requirePermission('gallery.manage');

        $this->content->publishGalleryAlbum($album, $request->user());

        return redirect()->route('admin.gallery.show', $album)->with('status', 'Album diterbitkan.');
    }

    public function addGalleryItem(FileUploadRequest $request, GalleryAlbum $album): RedirectResponse
    {
        $request->validate(['alt_text' => ['required', 'string', 'max:255']]);

        $asset = $this->files->store(
            $request->file('file'),
            $request->user(),
            'public',
            array_merge(FileService::IMAGE_EXTENSIONS, FileService::VIDEO_EXTENSIONS),
            'gallery',
        );

        $this->content->addGalleryItem($album, $asset->id, $request->input('title'), $request->input('alt_text'));

        return redirect()->route('admin.gallery.show', $album)->with('status', 'Item media ditambahkan.');
    }

    public function deleteGalleryItem(Request $request, GalleryItem $item): RedirectResponse
    {
        $this->requirePermission('gallery.manage');
        $request->validate(['reason' => ['required', 'string', 'max:500']]);

        $album = $item->album;
        $asset = $item->fileAsset;
        $item->delete();

        if ($asset !== null) {
            $this->files->delete($asset, $request->user(), $request->input('reason'));
        }

        return redirect()->route('admin.gallery.show', $album)->with('status', 'Item media dihapus.');
    }
}
