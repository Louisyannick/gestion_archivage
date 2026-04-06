<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use App\Models\ActivityLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Request;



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
        Schema::defaultStringLength(191);
        
        Event::listen(Login::class, function ($event) {
            ActivityLog::create([
                'user_id'     => $event->user->id,
                'description' => 'Connexion réussie à la plateforme',
                'action'      => 'login',
                'ip_address'  => Request::ip(),
                'user_agent'  => Request::userAgent(),
            ]);
        });

        // 2. Écouter la Déconnexion
        Event::listen(Logout::class, function ($event) {
            if ($event->user) {
                ActivityLog::create([
                    'user_id'     => $event->user->id,
                    'description' => 'Déconnexion manuelle',
                    'action'      => 'logout',
                    'ip_address'  => Request::ip(),
                ]);
            }
        });
        Event::listen(Failed::class, function ($event) {
                ActivityLog::create([
                'user_id'     => null, // On ne sait pas qui c'est (échec)
                'description' => 'Tentative de connexion échouée pour : ' . ($event->credentials['email'] ?? 'Inconnu'),
                'action'      => 'failed_login',
                'ip_address'  => Request::ip(),
            ]);
        });
    }
}
