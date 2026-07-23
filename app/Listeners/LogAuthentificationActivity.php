<?php
namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Failed;

class LogAuthenticationActivity
{
    public function handle(object $event): void
    {
        $ip = request()->ip();
        $userAgent = request()->userAgent();

        // 1. CONNEXION RÉUSSIE
        if ($event instanceof Login) {
            /** @var \App\Models\User $user */
            $user = $event->user;

            activity('authentification')
                ->causedBy($user)
                ->performedOn($user)
                ->withProperties([
                    'ip' => $ip,
                    'user_agent' => $userAgent,
                ])
                ->event('login')
                ->log("Connexion réussie de l'utilisateur {$user->email}");
        }

        // 2. DÉCONNEXION
        elseif ($event instanceof Logout) {
            /** @var \App\Models\User|null $user */
            $user = $event->user;

            if ($user) {
                activity('authentification')
                    ->causedBy($user)
                    ->performedOn($user)
                    ->withProperties([
                        'ip' => $ip,
                        'user_agent' => $userAgent,
                    ])
                    ->event('logout')
                    ->log("Déconnexion de l'utilisateur {$user->email}");
            }
        }

        // 3. ÉCHEC DE CONNEXION
        elseif ($event instanceof Failed) {
            $email = $event->credentials['email'] ?? 'Inconnu';

            $activity = activity('authentification')
                ->withProperties([
                    'ip' => $ip,
                    'user_agent' => $userAgent,
                    'email_tente' => $email,
                ])
                ->event('failed');

            /** @var \App\Models\User|null $user */
            $user = $event->user;

            if ($user) {
                $activity->causedBy($user)->performedOn($user);
            }

            $activity->log("Tentative de connexion échouée avec l'identifiant : {$email}");
        }
    }
}
