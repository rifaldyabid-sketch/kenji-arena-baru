<?php

namespace App\Providers;

use App\Models\Setting;
use App\Services\ChatService;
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
        // Semua view mendapat $site: isi pengaturan website yang bisa diedit admin (di-cache per request).
        $site = null;
        View::composer('*', function ($view) use (&$site) {
            if ($site === null) {
                $site = Schema::hasTable('settings') ? Setting::pluck('value', 'key') : collect();
            }
            $view->with('site', $site);
        });

        View::composer(['layouts.panel', 'layouts.admin'], function ($view) {
            $unread = 0;
            if (Auth::check() && Schema::hasTable('chat_threads') && Schema::hasTable('chat_messages')) {
                $unread = ChatService::unreadCountForUser(Auth::user());
            }
            $view->with('unreadChatCount', $unread);
        });
    }
}
