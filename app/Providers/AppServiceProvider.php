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

        View::composer('officer.partials.sidebar', function ($view) {
            try {
                if (Schema::hasTable('client_documents') && Schema::hasTable('orders')) {
                    $sidebarStats = \App\Http\Controllers\Officer\OfficerController::getSidebarStats();
                    $sidebarStats['pendingClientVerifications'] = \App\Models\User::whereIn('role', ['klien', 'klient', 'client'])
                        ->where('account_status', \App\Models\User::STATUS_PENDING_VERIFICATION)
                        ->count();
                    $sidebarStats['pendingPasswordResets'] = Schema::hasTable('password_reset_requests')
                        ? \App\Models\PasswordResetRequest::where('status', \App\Models\PasswordResetRequest::STATUS_PENDING)->count()
                        : 0;
                    $view->with('officerSidebarStats', $sidebarStats);
                }
            } catch (\Throwable) {
                $view->with('officerSidebarStats', []);
            }
        });
    }
}
