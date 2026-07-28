<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
   public function index(Request $request)
{
    /** @var User $user */
    $user = Auth::user() ?? User::find(1);


    $query = Document::query();

    if ($user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {


    } elseif ($user->hasAnyRole(['Directeur de direction', 'Secrétaire'])) {

        $query->where(function ($q) use ($user) {
            if ($user->department_id) {
                $q->where('department_id', $user->department_id);
            }

            $q->orWhere('user_id', $user->id);
        });

    } elseif ($user->hasRole('Chef de service')) {

        $query->where(function ($q) use ($user) {
            if ($user->service_id) {
                $q->where('service_id', $user->service_id);
            }
            $q->orWhere('user_id', $user->id);
        });

    } elseif ($user->hasRole('Agent administratif')) {

            $query->where(function ($q) use ($user) {
            if ($user->department_id) {
                $q->orWhere('department_id', $user->department_id);
            }
            if ($user->service_id) {
                $q->orWhere('service_id', $user->service_id);
            }
            $q->orWhere('user_id', $user->id);

            if (Schema::hasColumn('documents', 'validated_by')) {
                $q->orWhere('validated_by', $user->id);
            }
        });

    } else {
        $query->where('user_id', $user->id);
    }


    $period = $request->get('period', 'month');


    $lineChartLabels = [];
    $lineChartData = [];

    if ($period === 'week') {
        $start = Carbon::now()->startOfWeek();
        $end   = Carbon::now()->endOfWeek();

        $docs = (clone $query)->whereBetween('created_at', [$start, $end])
            ->select(DB::raw('DAYOFWEEK(created_at) as label_key'), DB::raw('COUNT(*) as total'))
            ->groupBy('label_key')
            ->pluck('total', 'label_key')->toArray();

        $daysMap = [2 => 'Lun', 3 => 'Mar', 4 => 'Mer', 5 => 'Jeu', 6 => 'Ven', 7 => 'Sam', 1 => 'Dim'];
        foreach ($daysMap as $key => $name) {
            $lineChartLabels[] = $name;
            $lineChartData[]   = $docs[$key] ?? 0;
        }

    } elseif ($period === 'year') {
        $startYear = Carbon::now()->subYears(4)->year;

        $docs = (clone $query)->whereYear('created_at', '>=', $startYear)
            ->select(DB::raw('YEAR(created_at) as label_key'), DB::raw('COUNT(*) as total'))
            ->groupBy('label_key')
            ->orderBy('label_key')
            ->pluck('total', 'label_key')->toArray();

        for ($y = $startYear; $y <= Carbon::now()->year; $y++) {
            $lineChartLabels[] = (string) $y;
            $lineChartData[]   = $docs[$y] ?? 0;
        }

    } else {
        $year = Carbon::now()->year;

        $docs = (clone $query)->whereYear('created_at', $year)
            ->select(DB::raw('MONTH(created_at) as label_key'), DB::raw('COUNT(*) as total'))
            ->groupBy('label_key')
            ->pluck('total', 'label_key')->toArray();

        $monthsMap = [
            1 => 'Jan', 2 => 'Fév', 3 => 'Mar', 4 => 'Avr', 5 => 'Mai', 6 => 'Juin',
            7 => 'Juil', 8 => 'Août', 9 => 'Sept', 10 => 'Oct', 11 => 'Nov', 12 => 'Déc'
        ];

        foreach ($monthsMap as $key => $name) {
            $lineChartLabels[] = $name;
            $lineChartData[]   = $docs[$key] ?? 0;
        }
    }


    $departmentsQuery = Department::query();
    if (!$user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre'])) {
        $departmentsQuery->where('id', $user->department_id);
    }

    $departments = $departmentsQuery->withCount(['documents' => function ($q) use ($user, $period) {
        if ($user->hasRole('Chef de service')) {
            $q->where('service_id', $user->service_id);
        } elseif ($user->hasRole('Agent administratif')) {
            $q->where(function ($subQ) use ($user) {
                if ($user->department_id) $subQ->orWhere('department_id', $user->department_id);
                if ($user->service_id) $subQ->orWhere('service_id', $user->service_id);
                $subQ->orWhere('user_id', $user->id);
            });
        } elseif (!$user->hasAnyRole(['Administrateur système', 'Directeur général', 'Président / Ministre', 'Directeur de direction', 'Secrétaire'])) {
            $q->where('user_id', $user->id);
        }


        if ($period === 'week') {
            $q->whereBetween('created_at', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
        } elseif ($period === 'month') {
            $q->whereYear('created_at', Carbon::now()->year);
        }
    }])->get();

    $barChartLabels = $departments->pluck('name')->toArray();
    $barChartData   = $departments->pluck('documents_count')->toArray();


    $archivedCount = (clone $query)->where('status', 'validated')->count();
    $rejectedCount = (clone $query)->where('status', 'rejected')->count();
    $pendingCount  = (clone $query)->where('status', 'pending')->count();

    $documentsValides = (clone $query)->where('status', 'validated')->latest()->take(10)->get();

    $usersCount = User::count();

    return view('dashboard', compact(
        'pendingCount', 'rejectedCount', 'archivedCount', 'usersCount', 'documentsValides',
        'lineChartLabels', 'lineChartData', 'barChartLabels', 'barChartData', 'period'
    ));
}
}
