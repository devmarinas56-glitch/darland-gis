<?php

namespace App\Http\Controllers;

use App\Models\LandSurvey;
use App\Models\SurveyAttachment;
use App\Models\SurveyLot;

class DashboardController extends Controller
{
    public function dashboard()
    {
        $surveys = LandSurvey::with('lots')->orderBy('lsn')->get();
        $totalLots = SurveyLot::count();
        $totalSurveys = $surveys->count();
        $totalAreaSqm = SurveyLot::sum('area');
        $totalAreaHa = round($totalAreaSqm / 10000, 4);

        $byMunicipality = LandSurvey::selectRaw(
            "COALESCE(NULLIF(municipality, ''), 'Unknown') as municipality, count(*) as count"
        )->groupByRaw("COALESCE(NULLIF(municipality, ''), 'Unknown')")
         ->orderByDesc('count')->limit(10)->get();

        $plotOwners = SurveyLot::selectRaw(
            'owner_name, count(*) as lot_count, sum(area) as total_area'
        )->groupBy('owner_name')
         ->orderByDesc('lot_count')
         ->limit(50)
         ->get();

        $allSurveys = $surveys;

        $lotsPerMonth = SurveyLot::selectRaw(
            "TO_CHAR(created_at, 'Mon YYYY') as month_label,
             DATE_TRUNC('month', created_at) as month_start,
             count(*) as lot_count"
        )->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
         ->groupByRaw("TO_CHAR(created_at, 'Mon YYYY'), DATE_TRUNC('month', created_at)")
         ->orderBy('month_start')
         ->get();

        $surveysByMonth = LandSurvey::selectRaw(
            "TO_CHAR(created_at, 'Mon YYYY') as month_label,
             DATE_TRUNC('month', created_at) as month_start,
             count(*) as survey_count"
        )->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
         ->groupByRaw("TO_CHAR(created_at, 'Mon YYYY'), DATE_TRUNC('month', created_at)")
         ->orderBy('month_start')
         ->get();

        $totalAttachments = SurveyAttachment::count();
        $recentSurveys = $surveys->take(10);

        return view('dashboard.index', compact(
            'totalLots', 'totalSurveys', 'totalAreaSqm', 'totalAreaHa',
            'byMunicipality', 'plotOwners', 'allSurveys', 'recentSurveys',
            'lotsPerMonth', 'surveysByMonth', 'totalAttachments'
        ));
    }
}
