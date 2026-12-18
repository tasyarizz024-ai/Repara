<?php

namespace App\Providers;

use App\Services\Ai\Contracts\AiClientInterface;
use App\Services\Ai\FakeAiClient;
use App\Session\ExpiringDatabaseSessionHandler;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AiClientInterface::class, FakeAiClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        $this->app->make('session')->extend('database', function ($app): ExpiringDatabaseSessionHandler {
            return new ExpiringDatabaseSessionHandler(
                $app->make('db')->connection($app['config']['session.connection']),
                $app['config']['session.table'],
                $app['config']['session.lifetime'],
                $app
            );
        });
    }
}
