<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if (! $request->expectsJson()) {
            $notifications = $request->user()->notifications()->paginate(20);
            $notifications->setCollection($notifications->getCollection()->map($this->present(...)));

            return view('pages.notifications', ['notifications' => $notifications]);
        }

        $query = $request->query('filter') === 'unread'
            ? $request->user()->unreadNotifications()
            : $request->user()->notifications();

        return response()->json([
            'unread' => $request->user()->unreadNotifications()->count(),
            'items' => $query->limit(6)->get()->map($this->present(...)),
        ]);
    }

    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('notifications.index'));
    }

    public function readAll(Request $request): RedirectResponse|JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $request->expectsJson() ? response()->json(['unread' => 0]) : back();
    }

    // One shape for the dropdown and the full page, taken only from the stored payload.
    private function present(DatabaseNotification $notification): array
    {
        return [
            'title' => __($notification->data['title'] ?? 'Update'),
            'body' => filled($notification->data['body'] ?? null) ? __($notification->data['body']) : '',
            'icon' => $notification->data['icon'] ?? 'bell',
            'read' => $notification->read_at !== null,
            'time' => $notification->created_at->locale(app()->getLocale())->diffForHumans(),
            'datetime' => $notification->created_at->toIso8601String(),
            'url' => route('notifications.open', $notification->id),
        ];
    }
}
