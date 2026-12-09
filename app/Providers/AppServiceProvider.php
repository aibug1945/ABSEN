<?php

namespace App\Providers;

use App\Models\User;
use Carbon\Carbon;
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
        Carbon::setLocale('id');

        View::composer('layouts.admin', function ($view) {
            $pendingCount = 0;
            if (Schema::hasTable('users')) {
                $pendingCount = User::where('role', User::ROLE_USER)
                    ->where('status', User::STATUS_PENDING)
                    ->count();
            }
            $view->with('pendingUsersCount', $pendingCount);
        });
    }
}
