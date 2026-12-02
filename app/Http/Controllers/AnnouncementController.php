<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Services\ContentService;
use Illuminate\View\View;

/** Halaman anggota — Pengumuman (Tahap 06). */
class AnnouncementController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
    ) {}

    public function index(): View
    {
        return view('announcements.index', [
            'announcements' => $this->content->publicAnnouncements(15),
        ]);
    }

    public function show(Announcement $announcement): View
    {
        if (! $announcement->isPublishedNow()) {
            $this->authorize('manageAnnouncement');
        }

        return view('announcements.show', ['announcement' => $announcement]);
    }
}
