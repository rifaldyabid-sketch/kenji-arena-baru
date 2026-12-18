<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\AdminNotificationService;
use App\Services\CustomerNotificationService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Semua view mendapat $site: isi pengaturan website yang bisa diedit admin (di-cache per request).
        $site = null;
        View::composer('*', function ($view) use (&$site) {
            if ($site === null) {
                $site = Schema::hasTable('settings') ? Setting::pluck('value', 'key') : collect();
            }
            $view->with('site', $site);
        });

        View::composer('layouts.panel', function ($view) {
            $summary = Auth::check() && Auth::user()->isPelanggan()
                ? CustomerNotificationService::summary(Auth::user(), (int) session('customer_notif_seen_at', 0))
                : [
                    'unread_count' => 0,
                    'unread_booking' => 0,
                    'chat_unread' => 0,
                    'items' => [],
                ];

            $view->with('customerNotifications', $summary)
                ->with('unreadChatCount', $summary['chat_unread']);
        });

        View::composer('layouts.admin', function ($view) {
            $summary = Auth::check() && Auth::user()->isAdmin()
                ? AdminNotificationService::summary(12, Auth::user())
                : [
                    'counts' => ['total' => 0, 'booking' => 0, 'pembayaran' => 0, 'event' => 0, 'chat' => 0],
                    'items' => [],
                    'latest_key' => '',
                ];

            $view->with('adminNotifications', $summary)
                ->with('unreadChatCount', $summary['counts']['chat']);
        });
    }
}
