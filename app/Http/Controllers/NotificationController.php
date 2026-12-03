<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Halaman web notifikasi anggota (in-app, Tahap 09, F-16).
 * Anggota hanya melihat notifikasi miliknya sendiri.
 */
class NotificationController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $page = $this->notifications->listFor(
            $request->user(),
            ['type' => $request->query('type')],
            15,
        );

        return view('notifications.index', [
            'notifications' => $page,
            'unreadCount' => $this->notifications->unreadCount($request->user()),
            'typeFilter' => $request->query('type'),
        ]);
    }

    public function read(Request $request, Notification $notification): RedirectResponse
    {
        $this->notifications->markRead($request->user(), $notification);

        return redirect()->route('notifications.index')->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $count = $this->notifications->markAllRead($request->user());

        return redirect()->route('notifications.index')->with('status', $count.' notifikasi ditandai sudah dibaca.');
    }
}
