<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\CustomerNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $seenAt = (int) $request->session()->get('customer_notif_seen_at', 0);

        return response()->json(
            CustomerNotificationService::summary($request->user(), $seenAt)
        );
    }

    public function markRead(Request $request): JsonResponse
    {
        $request->session()->put('customer_notif_seen_at', now()->timestamp);

        return response()->json(['ok' => true]);
    }
}
