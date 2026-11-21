<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Buka notifikasi: tandai sebagai dibaca lalu arahkan ke halaman terkait.
     */
    public function go(int $id): RedirectResponse
    {
        $userId = Auth::id();
        $notification = Notification::where('user_id', $userId)->findOrFail($id);

        $notification->markAsRead();

        if (! empty($notification->action_url)) {
            return redirect($notification->action_url);
        }

        $fallbackRoute = Auth::user()?->getDashboardRoute() ?? 'landing';

        return redirect()->route($fallbackRoute);
    }

    /**
     * Tandai satu notifikasi sebagai telah dibaca.
     */
    public function markAsRead(int $id, Request $request): JsonResponse|RedirectResponse
    {
        $userId = Auth::id();
        $notification = Notification::where('user_id', $userId)->findOrFail($id);

        $notification->markAsRead();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Notifikasi telah ditandai sebagai dibaca.',
                'unread_count' => Notification::where('user_id', $userId)->unread()->count(),
            ]);
        }

        return back()->with('success', 'Notifikasi telah ditandai sebagai dibaca.');
    }

    /**
     * Tandai semua notifikasi milik pengguna saat ini sebagai telah dibaca.
     */
    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $userId = Auth::id();

        Notification::where('user_id', $userId)
            ->unread()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Semua notifikasi telah ditandai sebagai sudah dibaca.',
                'unread_count' => 0,
            ]);
        }

        return back()->with('success', 'Semua notifikasi telah ditandai sebagai sudah dibaca.');
    }

    /**
     * Ambil jumlah notifikasi belum dibaca (untuk polling / AJAX bila diperlukan).
     */
    public function unreadCount(): JsonResponse
    {
        $userId = Auth::id();
        $count = $userId ? Notification::where('user_id', $userId)->unread()->count() : 0;

        return response()->json([
            'success' => true,
            'unread_count' => $count,
        ]);
    }
}
