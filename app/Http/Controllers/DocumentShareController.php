<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Document;
use App\Models\DocumentShare;
use Illuminate\Support\Facades\Auth;

class DocumentShareController extends Controller
{
    /**
     * Enregistrer un nouveau partage pour un document.
     */
    public function store(Request $request, Document $document)
    {
        // 1. Validation des données reçues depuis le formulaire
        $request->validate([
            'share_type' => 'required|in:department,user',
            'department_id' => 'required_if:share_type,department|nullable|exists:departments,id',
            'user_id' => 'required_if:share_type,user|nullable|exists:users,id',
            'permission' => 'required|in:read,edit',
        ]);

        // 2. Récupérer l'utilisateur connecté via la façade Auth
        $user = Auth::user();

        // 3. VÉRIFICATION DE SÉCURITÉ BLINDÉE
        // Liste des rôles autorisés à tout faire
        $superRoles = ['Administrateur système', 'Directeur général', 'Président / Ministre'];

        // Vérification de base : est-ce le créateur du document ?
        $isOwner = ($document->user_id === $user->id);

        // Vérification du rôle : on teste d'abord si l'utilisateur possède une propriété "role" textuelle,
        // ou s'il a une relation de rôles (Spatie), mais convertie en tableau pour éviter l'erreur d'éditeur.
        $userRoleName = isset($user->role) ? $user->role : '';

        if (empty($userRoleName) && isset($user->roles)) {
            // Si tu utilises un package comme Spatie, on récupère les noms des rôles sans appeler la méthode qui plante
            $userRoleName = $user->roles->pluck('name')->toArray();
        }

        // Est-ce un super-utilisateur ?
        $isSuperUser = is_array($userRoleName)
            ? count(array_intersect($userRoleName, $superRoles)) > 0
            : in_array($userRoleName, $superRoles);

        // Si l'utilisateur n'est ni le propriétaire, ni un super-utilisateur, on bloque !
        if (!$isOwner && !$isSuperUser) {
            return back()->withErrors("Vous n'avez pas l'autorisation de partager ce document.");
        }

        // 4. Préparation des données de partage selon le type choisi
        $shareData = [
            'permission' => $request->permission,
            'shared_by' => $user->id,
        ];

        if ($request->share_type === 'department') {
            $shareData['shared_with_department_id'] = $request->department_id;
            $exists = $document->shares()->where('shared_with_department_id', $request->department_id)->exists();
        } else {
            $shareData['shared_with_user_id'] = $request->user_id;
            $exists = $document->shares()->where('shared_with_user_id', $request->user_id)->exists();
        }

        if ($exists) {
            return back()->withErrors("Ce document est déjà partagé avec cette cible.");
        }

        // 5. Création du partage
        $document->shares()->create($shareData);

        return back()->with('success', 'Le document a été partagé avec succès !');
    }

    /**
     * Supprimer un partage (Annuler l'accès).
     */
    public function destroy(DocumentShare $share)
{
    // 1. Récupérer l'utilisateur connecté via la façade Auth
    $user = Auth::user();

    // 2. Définir les super-rôles autorisés
    $superRoles = ['Administrateur système', 'Directeur général', 'Président / Ministre'];

    // 3. Extraction textuelle ou en tableau du rôle pour éviter "hasAnyRole"
    $userRoleName = isset($user->role) ? $user->role : '';

    if (empty($userRoleName) && isset($user->roles)) {
        // Extraction des noms de rôles sous forme de tableau PHP classique
        $userRoleName = $user->roles->pluck('name')->toArray();
    }

    // Est-ce un super-utilisateur ?
    $isSuperUser = is_array($userRoleName)
        ? count(array_intersect($userRoleName, $superRoles)) > 0
        : in_array($userRoleName, $superRoles);

    // Vérification : L'utilisateur doit être soit le propriétaire du document, soit un super-utilisateur
    $isOwner = ($share->document->user_id === $user->id);

    if (!$isOwner && !$isSuperUser) {
        abort(403, "Vous n'êtes pas autorisé à révoquer ce partage.");
    }

    // 4. Suppression du partage
    $share->delete();

    return back()->with('success', 'Le partage a été révoqué avec succès.');
}
}
