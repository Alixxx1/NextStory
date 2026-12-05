<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
    ];

    /**
     * Register any events for your application.
     *
     * @return void
     */
    public function boot()
    {
        // التحديث (migrate عند أول تشغيل لنسخة جديدة): إعدادات المحل تفضل زي ما هي
        foreach ([\Illuminate\Database\Events\MigrationsEnded::class, \Illuminate\Database\Events\NoPendingMigrations::class] as $e) {
            Event::listen($e, fn () => config('license.hq_enabled') || app()->runningUnitTests() ? null : rescue(fn () => \App\Support\SystemSettings::afterUpdate()));
        }
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     *
     * @return bool
     */
    public function shouldDiscoverEvents()
    {
        return false;
    }
}
