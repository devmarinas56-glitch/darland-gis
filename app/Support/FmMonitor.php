<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only access to the File Management database for the monitoring portal.
 *
 * Mirrors the File Management rules it reports on:
 *   - stage of an office E-BAR: registered (Planning Office accepted it), returned (sent back for
 *     revision) or submitted (waiting for the Planning Office's review)
 *   - deadline: the 25th of the month it was submitted, or the quarter's last 25th when it came in
 *     after the quarter ended (App\Services\SubmissionDeadline in File Management)
 * Tables that File Management has not created yet are treated as empty.
 */
class FmMonitor
{
    public const CONN = 'fm_pgsql';
    public const DAY  = 25;   // default
    /** Each office's E-BAR deadline day of the month (same as File Management). */
    public const DAYS = ['land_tenure' => 10, 'agrarian_justice' => 12, 'arb_development' => 25];

    public static function dayFor(?string $program): int { return self::DAYS[$program] ?? self::DAY; }

    public static function dayLabel(?string $program): string
    {
        $d = self::dayFor($program);
        return $d . (in_array($d % 100, [11, 12, 13], true) ? 'th' : (['th', 'st', 'nd', 'rd'][$d % 10] ?? 'th'));
    }
    public const TZ   = 'Asia/Manila';

    public const OFFICES = ['land_tenure' => 'LTSP', 'agrarian_justice' => 'AJDP', 'arb_development' => 'ARBDSP'];
    public const OFFICE_NAMES = [
        'land_tenure'      => 'Land Tenure Security Program',
        'agrarian_justice' => 'Agrarian Justice Delivery Program',
        'arb_development'  => 'ARB Development and Sustainability Program',
    ];
    public const STAGES = ['submitted' => 'Submitted', 'returned' => 'Returned for revision', 'registered' => 'Registered'];
    public const EVENTS = [
        'submitted'   => 'E-BAR submitted',
        'resubmitted' => 'Resubmitted after revision',
        'returned'    => 'Returned for revision',
        'registered'  => 'Registered by the Planning Office',
        'reopened'    => 'Reopened for changes',
        'finalized'   => 'Included in the final consolidated report',
    ];
    public const ROLES = [
        'admin' => 'Administrator', 'planning_officer' => 'Planning Officer', 'program_officer' => 'Program Officer',
        'ltsp' => 'LTSP Staff', 'ajdp' => 'AJDP Staff', 'arbdsp' => 'ARBDSP Staff', 'monitoring' => 'Monitoring',
    ];

    private static ?array $tables = null;

    public static function db()
    {
        return DB::connection(self::CONN);
    }

    /** Whether File Management has created this table (one listing query, cached for 10 minutes). */
    public static function has(string $table): bool
    {
        if (self::$tables === null) {
            self::$tables = cache()->remember('fm_tables', 600, function () {
                try {
                    return collect(Schema::connection(self::CONN)->getTableListing(null, false))
                        ->map(fn($t) => strtolower((string) $t))->all();
                } catch (\Throwable $e) {
                    return [];
                }
            });
        }
        return in_array($table, self::$tables, true);
    }

    public static function office(?string $program): string
    {
        return self::OFFICES[$program] ?? strtoupper((string) $program);
    }

    public static function role(?string $role): string
    {
        return self::ROLES[$role] ?? ucwords(str_replace('_', ' ', (string) $role));
    }

    public static function time($v): ?Carbon
    {
        return $v ? Carbon::parse($v, 'UTC')->timezone(self::TZ) : null;
    }

    public static function stage(object $s): string
    {
        if (!empty($s->registered_at)) return 'registered';
        return ($s->status ?? null) === 'returned' ? 'returned' : 'submitted';
    }

    /** The deadline a submission was measured against (in UTC, like the stored times). */
    public static function dueFor(object $s): ?Carbon
    {
        $at = self::submittedAt($s);
        if (!$at) return null;
        $day        = self::dayFor($s->program ?? null);
        $quarterEnd = Carbon::create((int) $s->year, (int) $s->quarter * 3, $day)->endOfDay();
        $monthDue   = $at->copy()->setDay($day)->endOfDay();
        return $monthDue->lessThan($quarterEnd) ? $monthDue : $quarterEnd;
    }

    public static function submittedAt(object $s): ?Carbon
    {
        $v = $s->submitted_at ?? $s->created_at ?? null;
        return $v ? Carbon::parse($v, 'UTC') : null;
    }

    /** Days late (0 = on time), or null when the report has no submission time. */
    public static function daysLate(object $s): ?int
    {
        $at = self::submittedAt($s);
        $due = self::dueFor($s);
        if (!$at || !$due) return null;
        if ($at->lessThanOrEqualTo($due)) return 0;
        return max(1, (int) $due->copy()->startOfDay()->diffInDays($at->copy()->startOfDay()));
    }

    /**
     * All E-BAR submissions with office, people, stage, lateness, evidence and history counts.
     * Four queries no matter how many submissions there are.
     */
    public static function submissions(?int $year = null): Collection
    {
        if (!self::has('ebar_submissions')) return collect();
        $db = self::db();

        $rows = $db->table('ebar_submissions as s')
            ->leftJoin('users as u', 'u.id', '=', 's.user_id')
            ->leftJoin('users as r', 'r.id', '=', 's.registered_by')
            ->leftJoin('users as v', 'v.id', '=', 's.reviewed_by')
            ->when($year, fn($q) => $q->where('s.year', $year))
            ->select('s.id', 's.program', 's.quarter', 's.year', 's.status', 's.admin_feedback',
                     's.submitted_at', 's.created_at', 's.updated_at', 's.reviewed_at', 's.registered_at', 's.registered_note',
                     'u.name as user_name', 'u.role as user_role', 'r.name as registered_by_name', 'v.name as reviewed_by_name')
            ->orderByDesc('s.year')->orderByDesc('s.quarter')->orderBy('s.program')
            ->get();
        if ($rows->isEmpty()) return $rows;

        $ids = $rows->pluck('id')->all();
        $files = self::has('ebar_attachments')
            ? $db->table('ebar_attachments')->whereIn('submission_id', $ids)->selectRaw('submission_id, COUNT(*) as n')->groupBy('submission_id')->pluck('n', 'submission_id')
            : collect();
        $entries = self::has('ebar_entries')
            ? $db->table('ebar_entries')->whereIn('submission_id', $ids)->where('is_header', false)
                 ->where(fn($q) => $q->whereNotNull('actual_total')->orWhereNotNull('month1')->orWhereNotNull('month2')->orWhereNotNull('month3'))
                 ->selectRaw('submission_id, COUNT(*) as n')->groupBy('submission_id')->pluck('n', 'submission_id')
            : collect();
        $events = self::has('ebar_submission_events')
            ? $db->table('ebar_submission_events')->whereIn('submission_id', $ids)->orderBy('created_at')
                 ->get(['submission_id', 'user_name', 'user_role', 'action', 'note', 'created_at'])->groupBy('submission_id')
            : collect();

        return $rows->map(function ($s) use ($files, $entries, $events) {
            $s->office      = self::office($s->program);
            $s->period      = "Q{$s->quarter} {$s->year}";
            $s->stage       = self::stage($s);
            $s->stage_label = self::STAGES[$s->stage];
            $s->sent_at     = self::time($s->submitted_at ?? $s->created_at);
            $s->days_late   = self::daysLate($s);
            $s->due         = self::dueFor($s);   // the 25th itself, not shifted to the next day by the time zone
            $s->files       = (int) ($files[$s->id] ?? 0);
            $s->filled      = (int) ($entries[$s->id] ?? 0);
            $s->history     = collect($events[$s->id] ?? [])->map(function ($e) {
                $e->at = self::time($e->created_at);
                $e->label = self::EVENTS[$e->action] ?? ucfirst($e->action);
                return $e;
            });
            $s->times_returned = $s->history->where('action', 'returned')->count();
            $s->registered_at  = self::time($s->registered_at);
            $s->updated        = self::time($s->updated_at);
            return $s;
        });
    }

    /** This month's deadline and where each office stands for the current quarter. */
    public static function deadlineBoard(Collection $subs, ?Carbon $now = null): array
    {
        $now = ($now ?? now())->copy()->timezone(self::TZ);
        $quarter = (int) ceil($now->month / 3);

        $offices = [];
        foreach (self::OFFICES as $program => $short) {
            $sub = $subs->where('program', $program)->where('year', $now->year)->where('quarter', $quarter)
                ->sortByDesc(fn($s) => $s->sent_at?->timestamp ?? 0)->first();
            $due = $now->copy()->setDay(self::dayFor($program))->endOfDay();
            $daysLeft = (int) $now->copy()->startOfDay()->diffInDays($due->copy()->startOfDay(), false);
            $returned = $sub && $sub->stage === 'returned';
            $thisMonth = $sub && $sub->sent_at && $sub->sent_at->isSameMonth($now) && !$returned;
            $state = match (true) {
                $thisMonth            => 'submitted',
                $now->day > self::dayFor($program) => 'overdue',
                $daysLeft <= 3        => 'soon',
                default               => 'ok',
            };
            $offices[$program] = ['office' => $short, 'name' => self::OFFICE_NAMES[$program], 'submission' => $sub,
                                  'state' => $state, 'returned' => $returned, 'this_month' => $thisMonth,
                                  'due' => $due, 'days_left' => $daysLeft, 'day_label' => self::dayLabel($program)];
        }
        return ['now' => $now, 'quarter' => $quarter, 'year' => (int) $now->year, 'offices' => $offices];
    }

    /** Consolidated (institutional) report status per quarter, keyed "YYYY-Q". */
    public static function periodReports(?int $year = null): Collection
    {
        if (!self::has('ebar_period_reports')) return collect();
        return self::db()->table('ebar_period_reports as p')
            ->leftJoin('users as u', 'u.id', '=', 'p.finalized_by')
            ->when($year, fn($q) => $q->where('p.year', $year))
            ->get(['p.year', 'p.quarter', 'p.status', 'p.finalized_at', 'p.note', 'p.updated_at', 'u.name as finalized_by_name'])
            ->map(function ($p) { $p->finalized_at = self::time($p->finalized_at); $p->updated_at = self::time($p->updated_at); return $p; })
            ->keyBy(fn($p) => $p->year . '-' . $p->quarter);
    }

    /** KPI, target, template and report changes (and blocked attempts), newest first. */
    public static function kpiLog(int $limit = 200): Collection
    {
        if (!self::has('kpi_audit_logs')) return collect();
        return self::db()->table('kpi_audit_logs')->orderByDesc('created_at')->limit($limit)
            ->get(['id', 'user_name', 'user_role', 'program', 'action', 'subject', 'summary', 'details', 'blocked', 'created_at'])
            ->map(function ($l) {
                $l->at = self::time($l->created_at);
                $l->blocked = (bool) $l->blocked;
                $l->changes = [];
                if ($l->details && is_array($d = json_decode($l->details, true))) $l->changes = $d['changes'] ?? [];
                return $l;
            });
    }

    public static function kpiActionLabel(string $action): string
    {
        if ($action === 'blocked') return 'Blocked change attempt';
        [$what, $verb] = array_pad(explode('.', $action, 2), 2, '');
        $what = ['kpi' => 'KPI', 'subactivity' => 'Sub-activity', 'activity' => 'Activity', 'targets' => 'Targets',
                 'target' => 'Target', 'template' => 'Template', 'report' => 'Consolidated report', 'field' => 'Report field',
                 'fields' => 'Report fields', 'budget' => 'Budget', 'goal' => 'Goal', 'corrective' => 'Corrective action', 'admin' => 'Admin account'][$what] ?? ucfirst(str_replace('_', ' ', $what));
        return trim($what . ' ' . str_replace('_', ' ', $verb));
    }

    /** Total rows in a table (0 when it does not exist yet). */
    public static function count(string $table, ?callable $where = null): int
    {
        if (!self::has($table)) return 0;
        $q = self::db()->table($table);
        if ($where) $where($q);
        return (int) $q->count();
    }
}
