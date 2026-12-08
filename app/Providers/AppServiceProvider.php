<?php

namespace App\Providers;

use App\Services\NotificationService;
use App\Support\Tenancy;
use Illuminate\Pagination\Paginator;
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

        View::composer('layouts.app', function ($view) {
            $user = auth()->user();
            if (! $user) {
                return;
            }
            $view->with([
                'activeCollege' => Tenancy::activeCollege(),
                'switchableColleges' => Tenancy::accessibleCollegeIds() === null || count(Tenancy::accessibleCollegeIds()) > 1
                    ? \App\Models\College::orderBy('name')->get(['id', 'name', 'code']) : collect(),
                'unreadNotifications' => app(NotificationService::class)->unreadCount($user),
            ]);
        });
    }
}
