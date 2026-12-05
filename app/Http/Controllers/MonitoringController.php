<?php

namespace App\Http\Controllers;

use App\Models\LandSurvey;
use App\Models\SurveyLot;
use App\Models\SurveyAttachment;
use App\Support\FmMonitor;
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

            // Status: validated once it has 2 or more attachments, pending until then
            $status = $attCount >= 2 ? 'validated' : 'pending';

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
        $pending = $total - $validated;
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
                 COUNT(CASE WHEN status IS NULL OR status <> 'validated' THEN 1 END) as pending"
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
                    'status' => $survey->status === 'validated' ? 'validated' : 'pending',
                    'updated_at' => $survey->updated_at,
                ];
            });

        // File Management summary is on its own page at /monitoring/file-management
        return view('monitoring.gis-overview', compact(
            'total','validated','pending','totalAreaHa',
            'municipalities','recentActivity','byMuni'
        ));
    }

    // ── File Management monitoring — read-only, straight from the FM database ──
    public function fileManagement()
    {
        return redirect()->route('monitoring.fm-overview');
    }

    /** Render an FM page; if the FM database cannot be reached, say so instead of failing. */
    private function fmPage(string $view, string $cacheKey, \Closure $build, array $extra = [])
    {
        $this->requireMonitoring();
        try {
            $data = cache()->remember('fmmon_' . $cacheKey, 60, $build);
            $fmError = null;
        } catch (\Throwable $e) {
            report($e);
            $data = [];
            $fmError = 'The File Management database could not be reached. Try again in a minute.';
        }
        return view($view, $data + $extra + ['fmError' => $fmError]);
    }

    public function fmOverview()
    {
        return $this->fmPage('monitoring.fm-overview', 'overview', function () {
            $subs  = FmMonitor::submissions();
            $board = FmMonitor::deadlineBoard($subs);
            $periods = FmMonitor::periodReports($board['year']);
            $recentEvents = $subs->flatMap(fn($s) => $s->history->map(fn($e) => (object) [
                'at' => $e->at, 'label' => $e->label, 'note' => $e->note, 'by' => $e->user_name, 'role' => $e->user_role,
                'office' => $s->office, 'period' => $s->period, 'action' => $e->action,
            ]))->sortByDesc(fn($e) => $e->at?->timestamp ?? 0)->take(8)->values();
            $kpi = FmMonitor::kpiLog(200);
            return [
                'board'    => $board,
                'periods'  => $periods,
                'totals'   => [
                    'all'        => $subs->count(),
                    'submitted'  => $subs->where('stage', 'submitted')->count(),
                    'returned'   => $subs->where('stage', 'returned')->count(),
                    'registered' => $subs->where('stage', 'registered')->count(),
                    'late'       => $subs->filter(fn($s) => $s->days_late > 0)->count(),
                    'evidence'   => $subs->sum('files'),
                ],
                'waiting'      => $subs->where('stage', 'submitted')->sortBy(fn($s) => $s->sent_at?->timestamp ?? 0)->take(6)->values(),
                'recentEvents' => $recentEvents,
                'kpiChanges30' => $kpi->filter(fn($l) => !$l->blocked && $l->at && $l->at->gt(now()->subDays(30)))->count(),
                'kpiBlocked30' => $kpi->filter(fn($l) => $l->blocked && $l->at && $l->at->gt(now()->subDays(30)))->count(),
                'kpiLatest'    => $kpi->first(),
            ];
        });
    }

    public function fmFiles()
    {
        return $this->fmPage('monitoring.fm-files', 'submissions', function () {
            $subs = FmMonitor::submissions();
            return [
                'subs'   => $subs,
                'years'  => $subs->pluck('year')->unique()->sortDesc()->values(),
                'totals' => [
                    'all'        => $subs->count(),
                    'submitted'  => $subs->where('stage', 'submitted')->count(),
                    'returned'   => $subs->where('stage', 'returned')->count(),
                    'registered' => $subs->where('stage', 'registered')->count(),
                    'late'       => $subs->filter(fn($s) => $s->days_late > 0)->count(),
                ],
            ];
        });
    }

    public function fmDocuments()
    {
        return $this->fmPage('monitoring.fm-documents', 'documents', function () {
            $db = FmMonitor::db();
            $evidence = collect();
            if (FmMonitor::has('ebar_attachments')) {
                $cols = ['a.id', 'a.submission_id', 'a.original_name', 'a.mime_type', 'a.file_size', 'a.created_at',
                         's.program', 's.quarter', 's.year', 'u.name as user_name'];
                if (\Illuminate\Support\Facades\Schema::connection(FmMonitor::CONN)->hasColumn('ebar_attachments', 'category')) {
                    array_push($cols, 'a.category', 'a.indicator_code', 'a.report_reference', 'a.description');
                    if (FmMonitor::has('ebar_entries')) {
                        $cols[] = $db->raw('(SELECT MAX(e.indicator_name) FROM ebar_entries e WHERE e.submission_id = a.submission_id AND e.indicator_code = a.indicator_code) as activity_name');
                    }
                }
                $evidence = $db->table('ebar_attachments as a')
                    ->leftJoin('ebar_submissions as s', 's.id', '=', 'a.submission_id')
                    ->leftJoin('users as u', 'u.id', '=', 's.user_id')
                    ->orderByDesc('a.created_at')->limit(500)->get($cols)
                    ->map(function ($a) {
                        $a->office = FmMonitor::office($a->program);
                        $a->period = $a->quarter ? "Q{$a->quarter} {$a->year}" : '—';
                        $a->at = FmMonitor::time($a->created_at);
                        return $a;
                    });
            }
            $templates = collect();
            if (FmMonitor::has('department_templates')) {
                $inUse = FmMonitor::has('ebar_template_rows')
                    ? $db->table('ebar_template_rows')->whereNotNull('template_id')->distinct()->pluck('template_id')->flip()
                    : collect();
                $templates = $db->table('department_templates')->orderBy('department')->orderByDesc('created_at')
                    ->get(['id', 'department', 'original_name', 'mime_type', 'created_at'])
                    ->map(function ($t) use ($inUse) {
                        $t->in_use = isset($inUse[$t->id]);
                        $t->at = FmMonitor::time($t->created_at);
                        return $t;
                    });
            }
            $kpiRows = FmMonitor::has('ebar_template_rows')
                ? $db->table('ebar_template_rows')->where('is_header', false)->selectRaw('program, COUNT(*) as n')->groupBy('program')->pluck('n', 'program')
                : collect();
            return compact('evidence', 'templates', 'kpiRows');
        });
    }

    public function fmActivity()
    {
        return $this->fmPage('monitoring.fm-activity', 'activity', function () {
            $subs = FmMonitor::submissions();
            $workflow = $subs->flatMap(fn($s) => $s->history->map(fn($e) => (object) [
                'at' => $e->at, 'area' => 'workflow', 'activity' => $e->label, 'subject' => "{$s->office} E-BAR {$s->period}",
                'detail' => $e->note, 'by' => $e->user_name, 'role' => $e->user_role, 'blocked' => false, 'action' => $e->action, 'changes' => [],
            ]));
            $kpi = FmMonitor::kpiLog(300)->map(fn($l) => (object) [
                'at' => $l->at, 'area' => 'kpi', 'activity' => FmMonitor::kpiActionLabel($l->action),
                'subject' => trim(($l->program ? FmMonitor::office($l->program) . ' ' : '') . ($l->subject ?? '')),
                'detail' => $l->summary, 'by' => $l->user_name, 'role' => $l->user_role, 'blocked' => $l->blocked,
                'action' => $l->action, 'changes' => $l->changes,
            ]);
            $log = $workflow->concat($kpi)->sortByDesc(fn($e) => $e->at?->timestamp ?? 0)->take(400)->values();
            return [
                'log'      => $log,
                'counts'   => [
                    'workflow' => $workflow->count(),
                    'kpi'      => $kpi->where('blocked', false)->count(),
                    'blocked'  => $kpi->where('blocked', true)->count(),
                    'evidence' => $subs->sum('files'),
                ],
            ];
        });
    }

    public function fmReports(Request $request)
    {
        $year = (int) $request->query('year', now()->year);
        if ($year < 2000 || $year > 2100) $year = (int) now()->year;
        return $this->fmPage('monitoring.fm-reports', 'reports_' . $year, function () use ($year) {
            $all = FmMonitor::submissions();
            $subs = $all->where('year', $year);
            $periods = FmMonitor::periodReports($year);
            $quarters = [];
            foreach ([1, 2, 3, 4] as $q) {
                $qs = $subs->where('quarter', $q);
                $quarters[$q] = [
                    'submitted'  => $qs->pluck('program')->unique()->count(),
                    'registered' => $qs->where('stage', 'registered')->pluck('program')->unique()->count(),
                    'returned'   => $qs->where('stage', 'returned')->count(),
                    'late'       => $qs->filter(fn($s) => $s->days_late > 0)->count(),
                    'report'     => $periods[$year . '-' . $q] ?? null,
                ];
            }
            $offices = [];
            foreach (FmMonitor::OFFICES as $program => $short) {
                $os = $subs->where('program', $program);
                $sent = $os->filter(fn($s) => $s->days_late !== null);
                $offices[$program] = [
                    'office' => $short, 'name' => FmMonitor::OFFICE_NAMES[$program],
                    'reports'    => $os->count(),
                    'on_time'    => $sent->where('days_late', 0)->count(),
                    'late'       => $sent->filter(fn($s) => $s->days_late > 0)->count(),
                    'avg_late'   => round((float) $sent->filter(fn($s) => $s->days_late > 0)->avg('days_late'), 1),
                    'returned'   => $os->sum('times_returned'),
                    'registered' => $os->where('stage', 'registered')->count(),
                    'evidence'   => $os->sum('files'),
                    'on_time_rate' => $sent->count() ? round($sent->where('days_late', 0)->count() / $sent->count() * 100) : null,
                ];
            }
            $targets = FmMonitor::has('ebar_targets')
                ? FmMonitor::db()->table('ebar_targets')->where('year', $year)->selectRaw('program, COUNT(*) as n')->groupBy('program')->pluck('n', 'program')
                : collect();
            $kpis = FmMonitor::has('ebar_template_rows')
                ? FmMonitor::db()->table('ebar_template_rows')->where('is_header', false)->selectRaw('program, COUNT(*) as n')->groupBy('program')->pluck('n', 'program')
                : collect();
            $years = $all->pluck('year')->push($year)->push((int) now()->year)->unique()->sortDesc()->values();
            return compact('quarters', 'offices', 'targets', 'kpis', 'years');
        }, ['year' => $year]);
    }

    public function fmAnalytics()
    {
        return $this->fmPage('monitoring.fm-analytics', 'analytics', function () {
            $subs = FmMonitor::submissions();
            $offices = FmMonitor::OFFICES;

            // Last 12 months: reports sent, split on time / late
            $months = collect(range(11, 0))->map(fn($i) => now()->timezone(FmMonitor::TZ)->startOfMonth()->subMonths($i));
            $monthKey = fn($d) => $d->format('Y-m');
            $sent = $subs->filter(fn($s) => $s->sent_at);
            $monthly = [
                'labels'  => $months->map(fn($m) => $m->format('M Y'))->values(),
                'on_time' => $months->map(fn($m) => $sent->filter(fn($s) => $monthKey($s->sent_at) === $monthKey($m) && $s->days_late === 0)->count())->values(),
                'late'    => $months->map(fn($m) => $sent->filter(fn($s) => $monthKey($s->sent_at) === $monthKey($m) && $s->days_late > 0)->count())->values(),
            ];

            // How long the Planning Office takes to register or return a report (days, from each submission)
            $turnaround = collect();
            foreach ($subs as $s) {
                $open = null;
                foreach ($s->history as $e) {
                    if (in_array($e->action, ['submitted', 'resubmitted'], true)) $open = $e->at;
                    elseif ($open && in_array($e->action, ['registered', 'returned'], true)) {
                        $turnaround->push(['program' => $s->program, 'action' => $e->action, 'days' => round($open->diffInMinutes($e->at) / 1440, 1)]);
                        $open = null;
                    }
                }
            }

            $perOffice = [];
            foreach ($offices as $program => $short) {
                $os = $subs->where('program', $program);
                $timed = $os->filter(fn($s) => $s->days_late !== null);
                $t = $turnaround->where('program', $program);
                $perOffice[$program] = [
                    'office'       => $short,
                    'reports'      => $os->count(),
                    'on_time_rate' => $timed->count() ? round($timed->where('days_late', 0)->count() / $timed->count() * 100) : 0,
                    'avg_late'     => round((float) $timed->filter(fn($s) => $s->days_late > 0)->avg('days_late'), 1),
                    'returned'     => $os->sum('times_returned'),
                    'review_days'  => $t->count() ? round($t->avg('days'), 1) : null,
                    'evidence'     => $os->sum('files'),
                ];
            }

            $stages = collect(FmMonitor::STAGES)->map(fn($label, $k) => $subs->where('stage', $k)->count());

            $evidenceByCategory = collect();
            if (FmMonitor::has('ebar_attachments') && \Illuminate\Support\Facades\Schema::connection(FmMonitor::CONN)->hasColumn('ebar_attachments', 'category')) {
                $evidenceByCategory = FmMonitor::db()->table('ebar_attachments')
                    ->selectRaw("COALESCE(NULLIF(category, ''), 'Uncategorised') as category, COUNT(*) as n")
                    ->groupByRaw("COALESCE(NULLIF(category, ''), 'Uncategorised')")->orderByDesc('n')->limit(10)->pluck('n', 'category');
            }

            // KPI and target changes per month, with blocked attempts
            $kpi = FmMonitor::kpiLog(2000);
            $kpiMonthly = [
                'changes' => $months->map(fn($m) => $kpi->filter(fn($l) => !$l->blocked && $l->at && $monthKey($l->at) === $monthKey($m))->count())->values(),
                'blocked' => $months->map(fn($m) => $kpi->filter(fn($l) => $l->blocked && $l->at && $monthKey($l->at) === $monthKey($m))->count())->values(),
            ];

            // Offices registered per quarter, this year and last year
            $year = (int) now()->year;
            $quarterly = [];
            foreach ([$year - 1, $year] as $y) {
                $quarterly[$y] = collect([1, 2, 3, 4])->map(fn($q) => $subs->where('year', $y)->where('quarter', $q)->where('stage', 'registered')->pluck('program')->unique()->count())->values();
            }

            $timed = $subs->filter(fn($s) => $s->days_late !== null);
            $totals = [
                'reports'      => $subs->count(),
                'on_time_rate' => $timed->count() ? round($timed->where('days_late', 0)->count() / $timed->count() * 100) : null,
                'review_days'  => $turnaround->count() ? round($turnaround->avg('days'), 1) : null,
                'return_rate'  => $turnaround->count() ? round($turnaround->where('action', 'returned')->count() / $turnaround->count() * 100) : null,
                'evidence'     => $subs->sum('files'),
            ];

            return compact('monthly', 'perOffice', 'stages', 'evidenceByCategory', 'kpiMonthly', 'quarterly', 'totals', 'year');
        });
    }

    public function fmSystem()
    {
        return $this->fmPage('monitoring.fm-system', 'system', function () {
            $users = FmMonitor::db()->table('users')->where('role', '!=', 'monitoring')->orderBy('role')->orderBy('name')
                ->get(['id', 'name', 'role', 'email', 'last_activity'])
                ->map(function ($u) { $u->last_activity = FmMonitor::time($u->last_activity); $u->role_label = FmMonitor::role($u->role); return $u; });
            return [
                'users' => $users,
                'stats' => [
                    'submissions' => FmMonitor::count('ebar_submissions'),
                    'evidence'    => FmMonitor::count('ebar_attachments'),
                    'templates'   => FmMonitor::count('department_templates'),
                    'kpis'        => FmMonitor::count('ebar_template_rows', fn($q) => $q->where('is_header', false)),
                    'changes'     => FmMonitor::count('kpi_audit_logs'),
                ],
            ];
        });
    }

    // ── Land Parcel Monitoring ────────────────────────────────────
    public function parcels()
    {
        $this->requireMonitoring();
        $surveys     = $this->getSurveys();
        $total       = $surveys->count();
        $validated   = $surveys->where('status','validated')->count();
        $pending     = $surveys->where('status','pending')->count();

        $municipalities = $surveys->pluck('municipality')->unique()->sort()->values();
        $barangays      = $surveys->pluck('barangay')->filter()->unique()->sort()->values();
        $landTypes      = $surveys->flatMap(fn($s) => $s->land_types)->unique()->sort()->values();

        return view('monitoring.gis-parcels', compact(
            'surveys','total','validated','pending',
            'municipalities','barangays','landTypes'
        ));
    }

    // ── GIS Activity History (view only) ──────────────────────────
    public function activity(Request $request)
    {
        $this->requireMonitoring();
        $f = $request->validate([
            'q'            => 'nullable|string|max:100',
            'kind'         => 'nullable|in:' . implode(',', array_keys(\App\Support\GisActivityLog::KINDS)),
            'user'         => 'nullable|integer',
            'municipality' => 'nullable|string|max:100',
            'from'         => 'nullable|date_format:Y-m-d',
            'to'           => 'nullable|date_format:Y-m-d',
            'page'         => 'nullable|integer|min:1',
        ]);
        $page    = (int) ($f['page'] ?? 1);
        $perPage = 50;
        $log     = \App\Support\GisActivityLog::page($f, $page, $perPage);

        $users = \App\Models\User::where('role', '!=', 'monitoring')->orderBy('name')->get(['id', 'name']);
        $municipalities = LandSurvey::whereNotNull('municipality')->distinct()->orderBy('municipality')->pluck('municipality');

        return view('monitoring.gis-activity', $log + compact('f', 'page', 'perPage', 'users', 'municipalities'));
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
            'surveys','total','validated','pending',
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
            'validated','pending','byMuni','allMunis',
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
