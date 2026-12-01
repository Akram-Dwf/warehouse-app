<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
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
        if (app()->environment('production')) {
            URL::forceScheme('https');

            if (!app()->runningInConsole()) {
                $flagFile = storage_path('framework/.migrated_v2');
                if (!file_exists($flagFile)) {
                    try {
                        if (!Schema::hasTable('sessions') || !Schema::hasTable('users')) {
                            Artisan::call('migrate', ['--force' => true]);
                        }
                        if (!\App\Models\Category::exists() || !\App\Models\User::exists()) {
                            Artisan::call('db:seed', ['--force' => true]);
                        }
                        @file_put_contents($flagFile, now()->toIso8601String());
                    } catch (\Throwable $e) {
                        // Let Laravel report the underlying DB error if migration fails
                    }
                }
            }
        }
    }
}
