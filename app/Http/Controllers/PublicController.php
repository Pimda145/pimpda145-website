<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Branch;
use App\Models\GalleryAlbum;
use App\Services\ContentService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman publik — beranda, cabang, kegiatan, galeri, pengumuman (Tahap 06). */
class PublicController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
    ) {}

    public function home(): View
    {
        return view('home', [
            'announcements' => $this->content->publicAnnouncements(5),
            'activities' => $this->content->publicActivities(['upcoming' => true], 5),
            'branches' => Branch::query()->visiblePublic()->orderBy('name')->limit(6)->get(),
            'albums' => $this->content->publicAlbums(4),
        ]);
    }

    public function branches(): View
    {
        return view('public.branches', [
            'branches' => Branch::query()->visiblePublic()->orderBy('name')->paginate(15),
        ]);
    }

    public function activities(Request $request): View
    {
        return view('public.activities', [
            'activities' => $this->content->publicActivities([
                'q' => $request->query('q'),
                'upcoming' => true,
            ], 15),
        ]);
    }

    public function activity(Activity $activity): View
    {
        if (! $activity->isPublishedNow()) {
            abort(404);
        }

        return view('public.activity', ['activity' => $activity]);
    }

    public function gallery(): View
    {
        return view('public.gallery', [
            'albums' => $this->content->publicAlbums(12),
        ]);
    }

    public function album(GalleryAlbum $album): View
    {
        if (! $album->isPublishedNow()) {
            abort(404);
        }

        return view('public.gallery-album', ['album' => $album->load('items.fileAsset')]);
    }

    public function announcements(): View
    {
        return view('public.announcements', [
            'announcements' => $this->content->publicAnnouncements(15),
        ]);
    }
}
