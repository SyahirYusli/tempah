<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\User;
use App\Observers\BookingObserver;
use App\Support\CurrentFaculty;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CurrentFaculty::class);
    }

    public function boot(): void
    {
        Booking::observe(BookingObserver::class);

        Gate::define('admin', fn (User $user) => $user->isAdmin());

        View::share('faculty', $this->app->make(CurrentFaculty::class));
    }
}
