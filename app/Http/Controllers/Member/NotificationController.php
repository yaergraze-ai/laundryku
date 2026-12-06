<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $category = (string) $request->query('kategori', 'semua');
        $query = $request->user()->appNotifications()->latest('id');

        if (in_array($category, ['pesanan', 'promo', 'sistem'], true)) {
            $query->where('category', $category);
        }

        $notifications = $query->paginate(15)->withQueryString();

        return view('member.notifications', compact('notifications', 'category'));
    }

    public function markAllRead(Request $request)
    {
        $request->user()->appNotifications()->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function read(Request $request, AppNotification $notification)
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        if (! $notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        return $notification->link_url
            ? redirect($notification->link_url)
            : back();
    }
}
