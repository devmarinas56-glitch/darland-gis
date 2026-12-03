<?php

namespace App\Http\Controllers;

use App\Models\LandSurvey;
use App\Models\SurveyLot;
use App\Models\SurveyAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MonitoringController extends Controller
{
    // ── Guard ─────────────────────────────────────────────────────
    private function requireMonitoring()
    {
        if (!Auth::check() || Auth::user()->role !== 'monitoring') {
            Auth::logout();
            abort(redirect()->route('monitoring.login')
                ->with('error', 'Monitoring access required.'));
        }
    }

    // ── Shared survey data — real records from DB ────────────────
    private function getSurveys(): \Illuminate\Support\Collection
    {
        return LandSurvey::with(['lots.attachments', 'attachments'])->orderBy('lsn')->get()->map(function ($survey, $si) {
            $attCount  = $survey->attachments->count()
                       + $survey->lots->flatMap(fn($l) => $l->attachments)->count();
            $ageMonths = $survey->created_at->diffInMonths(now());

            // Status: validated if has ≥2 attachments, for_review if 1 or recent, pending otherwise
            if ($attCount >= 2) {
                $status = 'validated';
            } elseif ($attCount === 1 || $ageMonths < 1) {
                $status = 'for_review';
            } else {
                $status = 'pending';
            }

            $totalAreaSqm = $survey->lots->sum('area');
            $areaHa       = round($totalAreaSqm / 10000, 4);

            // Extract barangay from notes field
            $barangay = '';
            if ($survey->notes) {
                preg_match('/Brgy[.:]\s*([^|]+)/i', $survey->notes, $m);
                $barangay = isset($m[1]) ? trim($m[1]) : '';
            }

            // Land types from lots
            $landTypes = $survey->lots->pluck('land_type')->filter()->unique()->values()->toArray();

            return (object)[
                'id'            => $survey->id,
                'lsn'           => $survey->lsn,
                'original_owner'=> $survey->original_owner,
                'municipality'  => $survey->municipality ?: 'Unknown',
                'date_registered'=> $survey->date_registered,
                'barangay'      => $barangay ?: 'N/A',
                'area_ha'       => $areaHa,
                'area_sqm'      => $totalAreaSqm,
                'lot_count'     => $survey->lots->count(),
                'lot_owners'    => $survey->lots->pluck('owner_name')->filter()->unique()->values(),
                'land_types'    => $landTypes,
                'status'        => $status,
                'attachments'   => $attCount,
                'notes'         => $survey->notes,
                'updated_at'    => $survey->updated_at,
                'created_at'    => $survey->created_at,
            ];
        });
    }

    // ── Overview ──────────────────────────────────────────────────
    public function overview()
    {
        $this->requireMonitoring();
        
        // Fast direct queries using status column (after migration)
        $total = LandSurvey::count();
        $validated = LandSurvey::where('status', 'validated')->count();
        $forReview = LandSurvey::where('status', 'for_review')->count();
        $pending = LandSurvey::where('status', 'pending')->count();
        // Total area from lots table
        $totalAreaSqm = SurveyLot::sum('area');
        $totalAreaHa = round($totalAreaSqm / 10000, 2);
        
        // Unique municipalities
        $municipalities = LandSurvey::distinct('municipality')
            ->whereNotNull('municipality')
            ->pluck('municipality');
        
        // Status by municipality - cached for 60 seconds
        $byMuni = cache()->remember('mon_by_muni', 60, function() {
            return LandSurvey::selectRaw(
                "municipality,
                 COUNT(*) as total,
                 COUNT(CASE WHEN status = 'validated' THEN 1 END) as validated,
                 COUNT(CASE WHEN status = 'for_review' THEN 1 END) as for_review,
                 COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending"
            )
            ->whereNotNull('municipality')
            ->groupBy('municipality')
            ->orderByDesc('total')
            ->get()
            ->map(function($row) {
                return [
                    'municipality' => $row->municipality,
                    'total' => $row->total,
                    'validated' => $row->validated,
                    'for_review' => $row->for_review,
                    'pending' => $row->pending,
                ];
            });
        });
        
        // Recent activity - last 10 updated surveys with status
        $recentActivity = LandSurvey::with('lots')
            ->orderByDesc('updated_at')
            ->take(10)
            ->get()
            ->map(function($survey) {
                return (object)[
                    'lsn' => $survey->lsn,
                    'original_owner' => $survey->original_owner,
                    'municipality' => $survey->municipality ?: 'Unknown',
                    'lot_count' => $survey->lots->count(),
                    'area_ha' => round($survey->lots->sum('area') / 10000, 4),
                    'status' => $survey->status,
                    'updated_at' => $survey->updated_at,
                ];
            });

        // File Management summary is on its own page at /monitoring/file-management
        return view('monitoring.gis-overview', compact(
            'total','validated','forReview','pending','totalAreaHa',
            'municipalities','recentActivity','byMuni'
        ));
    }

    // ── File Management Monitoring page ──────────────────────────
    public function fileManagement()
    {
        $this->requireMonitoring();
        $fmStats = cache()->remember('fm_summary', 60, function () {
            try {
                $token = env('FM_SUMMARY_TOKEN', 'dar-monitoring-2024-xk92m');
                $url = 'https://dar-file-management-system.onrender.com/api/monitoring-summary?token=' . urlencode($token);
                $ctx = stream_context_create(['http' => ['timeout' => 6]]);
                $body = @file_get_contents($url, false, $ctx);
                if ($body === false) return null;
                $data = json_decode($body, true);
                return is_array($data) && isset($data['total_reports']) ? $data : null;
            } catch (\Throwable $e) {
                return null;
            }
        });
        return view('monitoring.fm-overview', compact('fmStats'));
    }

    // ── FM pages — read directly from FM database ────────────────
    private function fmDb() { return \DB::connection('fm_pgsql'); }

    public function fmOverview()
    {
        $this->requireMonitoring();
        $db = $this->fmDb();

        $stats = cache()->remember('fm_stats', 60, function() use ($db) {
            $counts = $db->select("SELECT COUNT(*) as total_reports,
                COUNT(CASE WHEN status='approved' THEN 1 END) as approved,
                COUNT(CASE WHEN status='submitted' THEN 1 END) as submitted,
                COUNT(CASE WHEN status='returned' THEN 1 END) as returned,
                COUNT(CASE WHEN status='reviewed' THEN 1 END) as reviewed
                FROM reports");
            $r = $counts[0];
            return [
                'totalReports' => (int)$r->total_reports,
                'approved'     => (int)$r->approved,
                'submitted'    => (int)$r->submitted,
                'returned'     => (int)$r->returned,
                'totalFiles'   => (int)$db->table('report_files')->count(),
                'totalDocs'    => (int)$db->table('admin_documents')->count(),
                'totalTemplates' => (int)$db->table('department_templates')->count(),
                'totalUsers'   => (int)$db->table('users')->whereNotIn('role',['admin','monitoring'])->count(),
                'completionRate' => 0,
            ];
        });

        $byProgram = cache()->remember('fm_by_program', 60, fn() =>
            collect($db->select("SELECT program, COUNT(*) as count FROM reports GROUP BY program"))
                ->keyBy('program'));

        $byStatus = cache()->remember('fm_by_status', 60, fn() =>
            collect($db->select("SELECT status, COUNT(*) as count FROM reports GROUP BY status"))
                ->keyBy('status'));

        $recentReports = cache()->remember('fm_recent', 60, fn() =>
            $db->table('reports')->join('users','users.id','=','reports.user_id')
                ->select('reports.id','reports.program','reports.status','reports.created_at',
                         'users.name as user_name','users.role as user_role')
                ->latest('reports.created_at')->limit(5)->get()
                ->map(function($r) {
                    $labels = ['land_tenure'=>'Land Tenure (LTSP)','agrarian_justice'=>'Agrarian Justice (AJDP)','arb_development'=>'ARB Development (ARBDSP)'];
                    $r->program_label = $labels[$r->program] ?? $r->program;
                    $r->created_at = \Carbon\Carbon::parse($r->created_at);
                    $r->user = (object)['name'=>$r->user_name,'role'=>$r->user_role];
                    return $r;
                }));

        return view('monitoring.fm-overview', compact('stats','byProgram','byStatus','recentReports'));
    }

    public function fmFiles()
    {
        $this->requireMonitoring();
        $db = $this->fmDb();

        $totalReports = $db->table('reports')->count();
        $approved     = $db->table('reports')->where('status','approved')->count();
        $submitted    = $db->table('reports')->where('status','submitted')->count();
        $returned     = $db->table('reports')->where('status','returned')->count();

        $reports = $db->table('reports')
            ->join('users','users.id','=','reports.user_id')
            ->select('reports.id','reports.program','reports.status',
                     'reports.activity_date','reports.updated_at',
                     'users.name as user_name','users.role as user_role')
            ->latest('reports.updated_at')->get()
            ->map(function($r) {
                $labels = ['land_tenure'=>'Land Tenure (LTSP)','agrarian_justice'=>'Agrarian Justice (AJDP)','arb_development'=>'ARB Development (ARBDSP)'];
                $r->program_label = $labels[$r->program] ?? $r->program;
                $r->activity_date = $r->activity_date ? \Carbon\Carbon::parse($r->activity_date) : null;
                $r->updated_at    = \Carbon\Carbon::parse($r->updated_at);
                $r->user = (object)['name'=>$r->user_name,'role'=>$r->user_role];
                return $r;
            });

        return view('monitoring.fm-files', compact('totalReports','approved','submitted','returned','reports'));
    }

    public function fmDocuments()
    {
        $this->requireMonitoring();
        $db = $this->fmDb();

        $totalDocs = $db->table('admin_documents')->count();
        $approved  = $db->table('admin_documents')->where('status','approved')->count();
        $reviewed  = $db->table('admin_documents')->where('status','reviewed')->count();
        $pending   = $db->table('admin_documents')->where('status','pending')->count();

        $documents = $db->table('admin_documents')->latest()->get()
            ->map(function($d) {
                $d->updated_at = \Carbon\Carbon::parse($d->updated_at);
                $d->created_at = \Carbon\Carbon::parse($d->created_at);
                return $d;
            });

        $templates = $db->table('department_templates')->latest()->get()
            ->map(function($t) {
                $t->created_at = \Carbon\Carbon::parse($t->created_at);
                return $t;
            });

        return view('monitoring.fm-documents', compact('totalDocs','approved','reviewed','pending','documents','templates'));
    }

    public function fmActivity()
    {
        $this->requireMonitoring();
        $db = $this->fmDb();

        $recentReports = $db->table('reports')
            ->join('users','users.id','=','reports.user_id')
            ->select('reports.id','reports.status','reports.created_at','users.name','users.role')
            ->latest('reports.created_at')->limit(30)->get();

        $recentFiles = $db->table('report_files')
            ->join('reports','reports.id','=','report_files.report_id')
            ->join('users','users.id','=','reports.user_id')
            ->select('report_files.id','report_files.created_at','users.name','users.role')
            ->latest('report_files.created_at')->limit(20)->get();

        $events = collect();
        foreach ($recentReports as $r) {
            $events->push(['time'=>\Carbon\Carbon::parse($r->created_at),'ref'=>'RPT-'.str_pad($r->id,3,'0',STR_PAD_LEFT),
                'activity'=>'Report submitted','by'=>$r->name,'role'=>strtoupper($r->role),
                'result'=>ucfirst($r->status),'status'=>$r->status]);
        }
        foreach ($recentFiles as $f) {
            $events->push(['time'=>\Carbon\Carbon::parse($f->created_at),'ref'=>'DOC-'.str_pad($f->id,3,'0',STR_PAD_LEFT),
                'activity'=>'Document uploaded','by'=>$f->name,'role'=>strtoupper($f->role),
                'result'=>'Recorded','status'=>'recorded']);
        }
        $activity = $events->sortByDesc('time')->take(50)->values();

        $recentEventsCount   = $activity->count();
        $fileUploadsCount    = $recentFiles->count();
        $documentEventsCount = $db->table('admin_documents')->count();
        $completedReviewCount = $db->table('reports')->where('status','approved')->count();

        return view('monitoring.fm-activity', compact('activity','recentEventsCount','fileUploadsCount','documentEventsCount','completedReviewCount'));
    }

    public function fmReports()
    {
        $this->requireMonitoring();
        $db = $this->fmDb();

        $totalReports   = $db->table('reports')->count();
        $approved       = $db->table('reports')->where('status','approved')->count();
        $submitted      = $db->table('reports')->where('status','submitted')->count();
        $returned       = $db->table('reports')->where('status','returned')->count();
        $reviewed       = $db->table('reports')->where('status','reviewed')->count();
        $completionRate = $totalReports > 0 ? round($approved/$totalReports*100,1) : 0;

        $programMap    = ['ltsp'=>'land_tenure','ajdp'=>'agrarian_justice','arbdsp'=>'arb_development'];
        $programLabels = ['land_tenure'=>'Land Tenure Security Program (LTSP)','agrarian_justice'=>'Agrarian Justice Delivery Program (AJDP)','arb_development'=>'ARB Development Services Program (ARBDSP)'];

        $monthsTracked = max(1, (int)$db->table('reports')->selectRaw("COUNT(DISTINCT TO_CHAR(activity_date,'YYYY-MM')) as cnt")->value('cnt'));

        $mpis = [];
        foreach ($programMap as $role => $program) {
            $staffCount = $db->table('users')->where('role',$role)->count();
            $target     = max($staffCount * $monthsTracked, 1);
            $actual     = $db->table('reports')->where('program',$program)->where('status','approved')->count();
            $pending    = $db->table('reports')->where('program',$program)->whereIn('status',['submitted','reviewed'])->count();
            $ret        = $db->table('reports')->where('program',$program)->where('status','returned')->count();
            $total      = $db->table('reports')->where('program',$program)->count();
            $rate       = $total > 0 ? round($actual/$total*100,1) : 0;
            $mpis[$role] = ['program'=>$programLabels[$program],'short'=>strtoupper($role),
                'target'=>$target,'target_manual'=>false,'target_notes'=>null,
                'actual'=>$actual,'total'=>$total,'pending'=>$pending,'returned'=>$ret,
                'rate'=>$rate,'staff'=>$staffCount,'months'=>$monthsTracked];
        }

        $monthly = collect($db->select("SELECT TO_CHAR(activity_date,'YYYY-MM') as ym,
            TO_CHAR(activity_date,'Mon YYYY') as period, DATE_TRUNC('month',activity_date) as month_start,
            count(*) as total,
            sum(case when status='approved' then 1 else 0 end) as completed,
            sum(case when status IN ('submitted','reviewed') then 1 else 0 end) as pending_count,
            sum(case when status='returned' then 1 else 0 end) as returned_count
            FROM reports GROUP BY TO_CHAR(activity_date,'YYYY-MM'), TO_CHAR(activity_date,'Mon YYYY'), DATE_TRUNC('month',activity_date)
            ORDER BY month_start DESC LIMIT 12"));

        $availableYears = $db->table('reports')->selectRaw("EXTRACT(YEAR FROM activity_date)::int as yr")
            ->groupByRaw("EXTRACT(YEAR FROM activity_date)")->orderByDesc('yr')->pluck('yr')->toArray();
        if (empty($availableYears)) $availableYears = [now()->year];

        $totalTarget = array_sum(array_column($mpis,'target'));
        $totalActual = array_sum(array_column($mpis,'actual'));
        $officeRate  = $totalTarget > 0 ? round($totalActual/$totalTarget*100,1) : 0;
        $totalDocs   = $db->table('admin_documents')->count();
        $totalDocsVf = $db->table('admin_documents')->where('status','approved')->count();

        return view('monitoring.fm-reports', compact('totalReports','approved','submitted','returned','reviewed',
            'completionRate','mpis','monthly','availableYears','officeRate','totalTarget','totalActual',
            'totalDocs','totalDocsVf','programLabels'));
    }

    public function fmSystem()
    {
        $this->requireMonitoring();
        $db = $this->fmDb();

        $counts = $db->select("SELECT COUNT(*) as total_reports,
            COUNT(CASE WHEN status='approved' THEN 1 END) as approved,
            COUNT(CASE WHEN status='submitted' THEN 1 END) as submitted,
            COUNT(CASE WHEN status='returned' THEN 1 END) as returned
            FROM reports");
        $r = $counts[0];
        $stats = [
            'totalReports' => (int)$r->total_reports, 'approved' => (int)$r->approved,
            'submitted'    => (int)$r->submitted,     'returned'  => (int)$r->returned,
            'totalFiles'   => (int)$db->table('report_files')->count(),
            'totalDocs'    => (int)$db->table('admin_documents')->count(),
            'totalTemplates' => (int)$db->table('department_templates')->count(),
            'totalUsers'   => (int)$db->table('users')->whereNotIn('role',['admin','monitoring'])->count(),
            'completionRate' => 0,
        ];

        $users = $db->table('users')->where('role','!=','monitoring')
            ->get(['id','name','role','email','last_activity'])
            ->map(function($u) {
                $u->last_activity = $u->last_activity ? \Carbon\Carbon::parse($u->last_activity) : null;
                $u->role = $u->role; // keep as-is
                return $u;
            });

        return view('monitoring.fm-system', compact('stats','users'));
    }

    // ── Land Parcel Monitoring ────────────────────────────────────
    public function parcels()
    {
        $this->requireMonitoring();
        $surveys     = $this->getSurveys();
        $total       = $surveys->count();
        $validated   = $surveys->where('status','validated')->count();
        $forReview   = $surveys->where('status','for_review')->count();
        $pending     = $surveys->where('status','pending')->count();

        $municipalities = $surveys->pluck('municipality')->unique()->sort()->values();
        $barangays      = $surveys->pluck('barangay')->filter()->unique()->sort()->values();
        $landTypes      = $surveys->flatMap(fn($s) => $s->land_types)->unique()->sort()->values();

        return view('monitoring.gis-parcels', compact(
            'surveys','total','validated','forReview','pending',
            'municipalities','barangays','landTypes'
        ));
    }

    // ── GIS Activity History ──────────────────────────────────────
    public function activity()
    {
        $this->requireMonitoring();
        $surveys = $this->getSurveys()->sortByDesc('updated_at');

        $gisEvents    = $surveys->count();
        $validEvents  = $surveys->where('status','validated')->count();
        $reviewEvents = $surveys->where('status','for_review')->count();
        $locChecks    = $surveys->where('status','pending')->count();

        // Build activity items from real survey data
        $activities = $surveys->map(function ($s) {
            $action = match($s->status) {
                'validated'  => 'Survey record validated — LSN ' . $s->lsn,
                'for_review' => 'Survey flagged for attachment review — LSN ' . $s->lsn,
                default      => 'Survey record pending verification — LSN ' . $s->lsn,
            };
            return [
                'lsn'          => $s->lsn,
                'municipality' => $s->municipality,
                'owner'        => $s->original_owner,
                'action'       => $action,
                'status'       => $s->status,
                'attachments'  => $s->attachments,
                'lot_count'    => $s->lot_count,
                'area_ha'      => $s->area_ha,
                'date'         => $s->updated_at,
                'registered'   => $s->date_registered,
            ];
        })->values();

        return view('monitoring.gis-activity', compact(
            'activities','gisEvents','validEvents','reviewEvents','locChecks'
        ));
    }

    // ── GIS Reports ───────────────────────────────────────────────
    public function reports()
    {
        $this->requireMonitoring();
        
        // Cache for 60 seconds - raw SQL counts
        $surveys = cache()->remember('mon_reports', 60, function() {
            return $this->getSurveys();
        });
        
        $total     = $surveys->count();
        $validated = $surveys->where('status','validated')->count();
        $forReview = $surveys->where('status','for_review')->count();
        $pending   = $surveys->where('status','pending')->count();
        $totalAreaHa = round($surveys->sum('area_ha'), 2);
        $totalLots   = $surveys->sum('lot_count');

        // Municipality breakdown
        $byMuni = $surveys->groupBy('municipality')->map(fn($g) => [
            'municipality' => $g->first()->municipality,
            'surveys'      => $g->count(),
            'lots'         => $g->sum('lot_count'),
            'area_ha'      => round($g->sum('area_ha'), 2),
            'validated'    => $g->where('status','validated')->count(),
            'for_review'   => $g->where('status','for_review')->count(),
            'pending'      => $g->where('status','pending')->count(),
        ])->sortByDesc('surveys')->values();

        // MPI
        $gisStaff    = max(\App\Models\User::whereIn('role',['admin','user'])->count(), 1);
        $mpiTarget   = $gisStaff * 10; // target: 10 validated surveys per staff
        $mpiRate     = $total > 0 ? round(($validated / $total) * 100, 1) : 0;

        // Monthly breakdown (last 12 months)
        $monthly = LandSurvey::selectRaw(
            "TO_CHAR(created_at,'YYYY-MM') as ym,
             TO_CHAR(created_at,'Mon YYYY') as period,
             DATE_TRUNC('month',created_at) as month_start,
             count(*) as surveys_added,
             sum(lot_count) as lots_added"
        )->groupByRaw("TO_CHAR(created_at,'YYYY-MM'), TO_CHAR(created_at,'Mon YYYY'), DATE_TRUNC('month',created_at)")
         ->orderByDesc('month_start')->take(12)->get();

        // Annual breakdown
        $annualYears = LandSurvey::selectRaw(
            "EXTRACT(YEAR FROM created_at)::int as yr,
             count(*) as surveys, sum(lot_count) as lots"
        )->groupByRaw("EXTRACT(YEAR FROM created_at)")
         ->orderByDesc('yr')->get();

        return view('monitoring.gis-reports', compact(
            'surveys','total','validated','forReview','pending',
            'totalAreaHa','totalLots','byMuni',
            'mpiTarget','mpiRate','gisStaff',
            'monthly','annualYears'
        ));
    }

    // ── Generate Land Report ─────────────────────────────────────
    public function generateReport(Request $request)
    {
        $this->requireMonitoring();

        $municipality = trim($request->input('municipality', ''));
        $barangay     = trim($request->input('barangay', ''));
        $landType     = trim($request->input('land_type', ''));
        $minAreaHa    = $request->input('min_area_ha', null);
        $maxAreaHa    = $request->input('max_area_ha', null);
        $dateFrom     = $request->input('date_from', null);
        $dateTo       = $request->input('date_to', null);
        $search       = trim($request->input('search', ''));

        $surveys = $this->getSurveys();

        // Apply filters
        if ($municipality) {
            $surveys = $surveys->filter(fn($s) =>
                strtolower($s->municipality) === strtolower($municipality));
        }
        if ($barangay) {
            $surveys = $surveys->filter(fn($s) =>
                str_contains(strtolower($s->barangay), strtolower($barangay)));
        }
        if ($landType) {
            $surveys = $surveys->filter(fn($s) =>
                in_array($landType, $s->land_types ?? []));
        }
        if ($minAreaHa !== null && $minAreaHa !== '') {
            $surveys = $surveys->filter(fn($s) => $s->area_ha >= floatval($minAreaHa));
        }
        if ($maxAreaHa !== null && $maxAreaHa !== '') {
            $surveys = $surveys->filter(fn($s) => $s->area_ha <= floatval($maxAreaHa));
        }
        if ($dateFrom) {
            $surveys = $surveys->filter(fn($s) => $s->date_registered >= $dateFrom);
        }
        if ($dateTo) {
            $surveys = $surveys->filter(fn($s) => $s->date_registered <= $dateTo);
        }
        if ($search) {
            $q = strtolower($search);
            $surveys = $surveys->filter(fn($s) =>
                str_contains(strtolower($s->lsn), $q) ||
                str_contains(strtolower($s->original_owner), $q) ||
                str_contains(strtolower($s->municipality), $q) ||
                str_contains(strtolower($s->barangay), $q) ||
                $s->lot_owners->contains(fn($o) => str_contains(strtolower($o), $q))
            );
        }

        $surveys = $surveys->values();

        // Summary stats for the filtered set
        $totalSurveys  = $surveys->count();
        $totalAreaHa   = round($surveys->sum('area_ha'), 4);
        $totalLots     = $surveys->sum('lot_count');
        $validated     = $surveys->where('status', 'validated')->count();
        $forReview     = $surveys->where('status', 'for_review')->count();
        $pending       = $surveys->where('status', 'pending')->count();

        // Municipality breakdown of filtered results
        $byMuni = $surveys->groupBy('municipality')->map(fn($g) => [
            'municipality' => $g->first()->municipality,
            'surveys'      => $g->count(),
            'lots'         => $g->sum('lot_count'),
            'area_ha'      => round($g->sum('area_ha'), 4),
        ])->sortByDesc('surveys')->values();

        // All available municipalities for filter dropdown
        $allMunis = $this->getSurveys()->pluck('municipality')->filter()->unique()->sort()->values();

        $filters = compact('municipality','barangay','landType','minAreaHa','maxAreaHa','dateFrom','dateTo','search');
        $generated = $request->hasAny(['municipality','barangay','land_type','min_area_ha','max_area_ha','date_from','date_to','search']);

        return view('monitoring.gis-land-report', compact(
            'surveys','totalSurveys','totalAreaHa','totalLots',
            'validated','forReview','pending','byMuni','allMunis',
            'filters','generated'
        ));
    }

    // ── Login ─────────────────────────────────────────────────────
    public function showLogin()
    {
        if (Auth::check() && Auth::user()->role === 'monitoring') {
            return redirect()->route('monitoring.overview');
        }
        return view('monitoring.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);
        if (Auth::attempt($credentials, false)) {
            $user = Auth::user();
            if ($user->role !== 'monitoring') {
                Auth::logout();
                return back()->withErrors(['email' => 'This account does not have monitoring access.'])->withInput($request->only('email'));
            }
            $request->session()->regenerate();
            return redirect()->route('monitoring.overview');
        }
        return back()->withErrors(['email' => 'Invalid email or password.'])->withInput($request->only('email'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('monitoring.login');
    }
    // -- GIS Analytics ---------------------------------------------
    public function analytics()
    {
        $this->requireMonitoring();

        $totalSurveys        = LandSurvey::count();
        $totalLots           = SurveyLot::count();
        $totalAreaSqm        = SurveyLot::sum('area');
        $totalAreaHa         = $totalAreaSqm / 10000;
        $totalOwners         = SurveyLot::whereNotNull('owner_name')->distinct('owner_name')->count('owner_name');
        $totalMunicipalities = LandSurvey::whereNotNull('municipality')->distinct('municipality')->count('municipality');

        // Top municipalities by survey count
        $byMunicipality = LandSurvey::selectRaw(
            "COALESCE(NULLIF(TRIM(municipality),''),'Unknown') as municipality, COUNT(*) as count"
        )->groupBy('municipality')->orderByDesc('count')->take(10)->get();

        // Municipality area � use correct FK: land_survey_id
        $muniArea = SurveyLot::selectRaw(
            "COALESCE(NULLIF(TRIM(land_surveys.municipality),''),'Unknown') as municipality,
             SUM(survey_lots.area) as total_area"
        )->join('land_surveys', 'land_surveys.id', '=', 'survey_lots.land_survey_id')
         ->groupBy('land_surveys.municipality')
         ->orderByDesc('total_area')->take(10)->get();

        $muniAreaMap    = $muniArea->keyBy('municipality');
        $byMunicipality = $byMunicipality->map(function ($row) use ($muniAreaMap) {
            $row->total_area = $muniAreaMap[$row->municipality]->total_area ?? 0;
            return $row;
        });

        // Municipality detailed breakdown: plots, owners, area, surveys
        $muniDetails = SurveyLot::selectRaw(
            "COALESCE(NULLIF(TRIM(land_surveys.municipality),''),'Unknown') as municipality,
             COUNT(survey_lots.id)                      as plot_count,
             COUNT(DISTINCT survey_lots.owner_name)     as owner_count,
             SUM(survey_lots.area)                      as total_area_sqm,
             COUNT(DISTINCT land_surveys.id)            as survey_count"
        )->join('land_surveys', 'land_surveys.id', '=', 'survey_lots.land_survey_id')
         ->groupBy('land_surveys.municipality')
         ->orderByDesc('plot_count')
         ->get();

        // Land type distribution
        $landTypes = SurveyLot::selectRaw(
            "COALESCE(NULLIF(TRIM(land_type),''),'agricultural') as land_type,
             COUNT(*) as count,
             SUM(area) as total_area"
        )->groupBy('land_type')->orderByDesc('count')->get();

        $typeConfig = [
            'agricultural' => ['label' => 'Agricultural',  'color' => '#2e7d32'],
            'residential'  => ['label' => 'Residential',   'color' => '#1565c0'],
            'commercial'   => ['label' => 'Commercial',    'color' => '#e65100'],
            'industrial'   => ['label' => 'Industrial',    'color' => '#6a1b9a'],
            'government'   => ['label' => 'Government',    'color' => '#00838f'],
            'other'        => ['label' => 'Other',         'color' => '#78909c'],
        ];

        // Top 20 owners
        $topOwners = SurveyLot::selectRaw(
            "owner_name, COUNT(*) as lot_count, SUM(area) as total_area"
        )->whereNotNull('owner_name')->where('owner_name', '<>', '')
         ->groupBy('owner_name')->orderByDesc('lot_count')->take(20)->get();

        // Monthly lots + surveys (last 12 months)
        $monthLabels = []; $lotCounts = []; $surveyCounts = [];
        $cumulMonths = []; $cumulAreas = []; $runningArea  = 0;
        // Two queries for the whole year, grouped by month here, instead of three queries per month
        $since   = now()->subMonths(11)->startOfMonth();
        $lotsYr  = SurveyLot::where('created_at', '>=', $since)->get(['created_at', 'area'])
            ->groupBy(fn($l) => $l->created_at->format('Y-m'));
        $survYr  = LandSurvey::where('created_at', '>=', $since)->get(['created_at'])
            ->groupBy(fn($s) => $s->created_at->format('Y-m'));
        for ($i = 11; $i >= 0; $i--) {
            $m = now()->subMonths($i);
            $monthLabels[]  = $m->format('M Y');
            $cumulMonths[]  = $m->format('M Y');
            $key = $m->format('Y-m');
            $lc = $lotsYr->get($key)?->count() ?? 0;
            $sc = $survYr->get($key)?->count() ?? 0;
            $ma = $lotsYr->get($key)?->sum('area') ?? 0;
            $lotCounts[]    = $lc;
            $surveyCounts[] = $sc;
            $runningArea   += round($ma / 10000, 2);
            $cumulAreas[]   = $runningArea;
        }

        // Lot size distribution buckets
        $surveys        = LandSurvey::withCount('lots')->get();
        $lotSizeBuckets = [
            $surveys->where('lots_count', 1)->count(),
            $surveys->whereBetween('lots_count', [2, 5])->count(),
            $surveys->whereBetween('lots_count', [6, 10])->count(),
            $surveys->where('lots_count', '>=', 11)->count(),
        ];

        return view('analytics.index', compact(
            'totalSurveys', 'totalLots', 'totalAreaSqm', 'totalAreaHa',
            'totalOwners', 'totalMunicipalities',
            'byMunicipality', 'muniDetails', 'landTypes', 'typeConfig',
            'topOwners', 'monthLabels', 'lotCounts', 'surveyCounts',
            'cumulMonths', 'cumulAreas', 'lotSizeBuckets'
        ));
    }
}
