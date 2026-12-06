<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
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
        Carbon::setLocale('id');

        View::composer(['layout.admin', 'admin.*'], function ($view): void {
            $view->with([
                'admin' => Auth::guard('web')->user(),
                'hariIni' => today(),
            ]);
        });

        View::composer(['layout.dosen', 'dosen.*'], function ($view): void {
            $view->with([
                'dosen' => Auth::guard('dosen')->user(),
                'hariIni' => today(),
            ]);
        });
    }
}
