<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentApproval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DocumentApprovalController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }
    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, Document $document)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected',
            'comment' => 'nullable|string|max:500',
        ]);

        try {
            return DB::transaction(function () use ($request, $document) {


                $document->approvals()->create([
                    'user_id'   => Auth::id() ?? 1,
                    'status'    => $request->status,
                    'comment'   => $request->comment,
                    'signed_at' => now(),
                ]);

                
                $newStatus = ($request->status == 'approved') ? 'validated' : 'rejected';

                $document->update([
                    'status' => $newStatus
                ]);

                return redirect()->back()->with('success', 'La décision a été enregistrée : Document ' . ucfirst($newStatus));
            });
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Erreur lors de la validation : ' . $e->getMessage());
        }
    }
}
