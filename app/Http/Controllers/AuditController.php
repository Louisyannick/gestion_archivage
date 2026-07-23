<?php

namespace App\Http\Controllers;

use App\Models\DocumentSignatureLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function signatureLogs(Request $request)
    {
        // Chargement des relations pour bloquer le problème N+1
        $query = DocumentSignatureLog::with(['document', 'user', 'department']);

        // --- 1. BARRE DE RECHERCHE ---
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('action_type', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")

                    // Recherche imbriquée dans le Document (titre)
                    ->orWhereHas('document', function ($docQ) use ($search) {
                        $docQ->where('title', 'like', "%{$search}%");
                    })

                    // Recherche imbriquée dans l'Utilisateur (nom)
                    ->orWhereHas('user', function ($userQ) use ($search) {
                        $userQ->where('name', 'like', "%{$search}%");
                    })

                    // Recherche imbriquée dans le Département (nom)
                    ->orWhereHas('department', function ($deptQ) use ($search) {
                        $deptQ->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // --- 2. FILTRE PAR PLAGE DE DATES (Sur 'signed_at') ---
        // Date de début incluse
        if ($request->filled('date_from')) {
            $query->whereDate('signed_at', '>=', $request->date_from);
        }

        // Date de fin incluse
        if ($request->filled('date_to')) {
            $query->whereDate('signed_at', '<=', $request->date_to);
        }

        // Pagination par 50 logs en triant par la date de signature la plus récente
        $logs = $query->latest('signed_at')->paginate(50)->withQueryString();

        return view('logs.signatures', compact('logs'));
    }
}
