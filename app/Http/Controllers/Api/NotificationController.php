<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notificationService)
    {}

    public function index(Request $request): JsonResponse
    {
        $user = auth('api')->user();

        $query = $user->notifications();

        if ($request->boolean('unread_only')) {
            $query = $user->unreadNotifications();
        }

        $notifications = $query->latest()->paginate($request->input('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $notifications->items(),
            'unread_count' => $user->unreadNotifications()->count(),
            'meta' => [
                'current_page' => $notifications->currentPage(),
                'last_page' => $notifications->lastPage(),
                'per_page' => $notifications->perPage(),
                'total' => $notifications->total(),
            ],
        ]);
    }

    public function markAsRead(string $id): JsonResponse
    {
        $notification = DatabaseNotification::where('id', $id)
            ->where('notifiable_id', auth('api')->id())
            ->firstOrFail();

        $this->notificationService->markAsRead($notification);

        return $this->success(null, 'Notification marked as read.');
    }

    public function markAllRead(): JsonResponse
    {
        $this->notificationService->markAllRead(auth('api')->user());

        return $this->success(null, 'All notifications marked as read.');
    }
}
