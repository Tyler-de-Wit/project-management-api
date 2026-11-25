<?php

namespace App\Providers;

use App\Support\PolymorphicRelations;
use App\Support\WorkspaceContext;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(WorkspaceContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        PolymorphicRelations::enforceMorphMap();
        WorkspaceContext::registerQueueHandling();
    }
}
