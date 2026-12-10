<?php

namespace App\Providers;

use App\View\Composers\SidebarComposer;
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
        // Menu & gauge untuk sidebar dan header (resources/views/layouts/partials)
        View::composer(['layouts.partials.sidebar', 'layouts.partials.header', 'dashboard._agenda'], SidebarComposer::class);
    }
}
