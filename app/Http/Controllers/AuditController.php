<?php

namespace App\Http\Controllers;

use App\Models\DocumentSignatureLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function signatureLogs(Request $request)
    {

        $query = DocumentSignatureLog::with(['document', 'user', 'department']);


        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('action_type', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")


                    ->orWhereHas('document', function ($docQ) use ($search) {
                        $docQ->where('title', 'like', "%{$search}%");
                    })


                    ->orWhereHas('user', function ($userQ) use ($search) {
                        $userQ->where('name', 'like', "%{$search}%");
                    })


                    ->orWhereHas('department', function ($deptQ) use ($search) {
                        $deptQ->where('name', 'like', "%{$search}%");
                    });
            });
        }


        if ($request->filled('date_from')) {
            $query->whereDate('signed_at', '>=', $request->date_from);
        }


        if ($request->filled('date_to')) {
            $query->whereDate('signed_at', '<=', $request->date_to);
        }

        $logs = $query->latest('signed_at')->paginate(50)->withQueryString();

        return view('logs.signatures', compact('logs'));
    }
}
