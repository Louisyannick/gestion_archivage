<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Document;
use App\Models\DocumentShare;
use Illuminate\Support\Facades\Auth;

class DocumentShareController extends Controller
{

    public function store(Request $request, Document $document)
    {

        $request->validate([
            'share_type' => 'required|in:department,user',
            'department_id' => 'required_if:share_type,department|nullable|exists:departments,id',
            'user_id' => 'required_if:share_type,user|nullable|exists:users,id',
            'permission' => 'required|in:read,edit',
        ]);

        $user = Auth::user();


        $superRoles = ['Administrateur système', 'Directeur général', 'Président / Ministre'];


        $isOwner = ($document->user_id === $user->id);

        $userRoleName = isset($user->role) ? $user->role : '';

        if (empty($userRoleName) && isset($user->roles)) {
        $userRoleName = $user->roles->pluck('name')->toArray();
        }


        $isSuperUser = is_array($userRoleName)
            ? count(array_intersect($userRoleName, $superRoles)) > 0
            : in_array($userRoleName, $superRoles);


        if (!$isOwner && !$isSuperUser) {
            return back()->withErrors("Vous n'avez pas l'autorisation de partager ce document.");
        }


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


        $document->shares()->create($shareData);

        return back()->with('success', 'Le document a été partagé avec succès !');
    }

    /**
     * Supprimer un partage (Annuler l'accès).
     */
    public function destroy(DocumentShare $share)
{

    $user = Auth::user();


    $superRoles = ['Administrateur système', 'Directeur général', 'Président / Ministre'];


    $userRoleName = isset($user->role) ? $user->role : '';

    if (empty($userRoleName) && isset($user->roles)) {

        $userRoleName = $user->roles->pluck('name')->toArray();
    }


    $isSuperUser = is_array($userRoleName)
        ? count(array_intersect($userRoleName, $superRoles)) > 0
        : in_array($userRoleName, $superRoles);


    $isOwner = ($share->document->user_id === $user->id);

    if (!$isOwner && !$isSuperUser) {
        abort(403, "Vous n'êtes pas autorisé à révoquer ce partage.");
    }

    $share->delete();

    return back()->with('success', 'Le partage a été révoqué avec succès.');
}
}
