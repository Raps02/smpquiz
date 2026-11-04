<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Mengambil daftar notifikasi terbaru milik pengguna yang terautentikasi.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $notifications = $user->notifications()
            ->latest()
            ->take(20)
            ->get()
            ->map(function ($notif) {
                return [
                    'id' => $notif->id,
                    'title' => $notif->data['title'] ?? 'Pemberitahuan',
                    'message' => $notif->data['message'] ?? '',
                    'url' => $notif->data['url'] ?? null,
                    'type' => $notif->data['type'] ?? 'info',
                    'icon' => $notif->data['icon'] ?? 'bell',
                    'read_at' => $notif->read_at ? $notif->read_at->toIso8601String() : null,
                    'is_read' => $notif->read(),
                    'created_at' => $notif->created_at->diffForHumans(),
                ];
            });

        return response()->json([
            'notifications' => $notifications,
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Menandai 1 notifikasi tertentu sebagai sudah dibaca.
     * Menggunakan relasi $request->user()->notifications() untuk mencegah IDOR vulnerability.
     */
    public function markAsRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->where('id', $id)->firstOrFail();
        $notification->markAsRead();

        return response()->json([
            'success' => true,
            'unread_count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /**
     * Menandai seluruh notifikasi yang belum dibaca milik pengguna saat ini sebagai sudah dibaca.
     */
    public function markAllRead(Request $request): JsonResponse
    {
        // Satu query UPDATE, tidak memuat seluruh notifikasi ke memori.
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json([
            'success' => true,
            'unread_count' => 0,
        ]);
    }
}
