<?php

namespace App\Providers;

use App\Models\Notification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('*', function ($view) {
            if (Auth::check()) {
                $user = Auth::user();
                $notifications = collect();
                $unreadCount = 0;

                try {
                    if (Schema::hasTable('notifications')) {
                        $notifications = Notification::where('user_id', $user->id)
                            ->latest()
                            ->take(8)
                            ->get();

                        $unreadCount = Notification::where('user_id', $user->id)
                            ->unread()
                            ->count();
                    }
                } catch (\Throwable) {
                    // Penanganan aman bila tabel belum termigrasi
                }

                $view->with('currentUserNotifications', $notifications);
                $view->with('currentUnreadNotificationsCount', $unreadCount);
            }
        });
    }
}
