<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\GalleryAlbum;
use App\Services\ContentService;
use Illuminate\View\View;

/** Halaman anggota — Galeri (Tahap 06). */
class GalleryController extends Controller
{
    public function __construct(
        private readonly ContentService $content,
    ) {}

    public function index(): View
    {
        return view('gallery.index', [
            'albums' => $this->content->publicAlbums(12),
        ]);
    }

    public function show(GalleryAlbum $album): View
    {
        $this->authorize('viewGalleryAlbum', $album);

        return view('gallery.show', ['album' => $album->load('items.fileAsset')]);
    }
}
