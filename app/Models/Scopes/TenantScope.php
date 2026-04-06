<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class TenantScope implements Scope
{
    /**
     * Applique le filtre automatique aux requêtes SQL.
     */
    public function apply(Builder $builder, Model $model)
    {
        // On ne filtre rien si on est en ligne de commande (Migrations/Seeders)
        // ou si personne n'est connecté.
        if (app()->runningInConsole() || !Auth::check()) {
            return;
        }

        $user = Auth::user();

        // L'ADMINISTRATEUR SYSTÈME voit absolument TOUT.
        if ($user->hasRole('Administrateur système')) {
            return;
        }

        // --- FILTRE 1 : PAR ENTREPRISE ---
        // On vérifie si la table du modèle possède la colonne 'company_id'
        if (Schema::hasColumn($model->getTable(), 'company_id')) {
            $builder->where($model->getTable() . '.company_id', $user->company_id);
        }

        // --- FILTRE 2 : PAR DÉPARTEMENT ---
        // On restreint par département pour les agents/secrétaires
        // Les Directeurs et DG gardent une vue sur TOUTE l'entreprise.
        if (!$user->hasRole(['Directeur Général', 'Directeur']) &&
            Schema::hasColumn($model->getTable(), 'department_id')) {

            $builder->where($model->getTable() . '.department_id', $user->department_id);
        }
    }
}
