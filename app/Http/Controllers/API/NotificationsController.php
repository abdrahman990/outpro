<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationsController extends Controller
{
    public function index()
    {
        $notifications = Notification::where('user_id', auth()->id())->get();
        return response()->json([
            'message' => 'تم استرجاع الإشعارات بنجاح',
            'data' => $notifications,
        ], 200);
    }

    public function markAsRead($id)
    {
        $notification = Notification::where('user_id', auth()->id())->findOrFail($id);
        $notification->update(['read' => true]);

        return response()->json([
            'message' => 'تم تعليم الإشعار كمقروء',
            'data' => $notification,
        ], 200);
    }
}
