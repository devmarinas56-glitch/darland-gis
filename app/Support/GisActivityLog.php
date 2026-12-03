<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Read-only activity log for the monitoring portal, built from what the GIS already stores:
 *   record  – a land survey record was posted        (land_surveys.created_by)
 *   upload  – a file was attached to a record or lot  (survey_attachments.uploaded_by)
 *   divide  – a lot was divided into new lots         (survey_lots.divided_by)
 *   pin     – a location pin was added to the map      (location_pins.created_by)
 *
 * All four sources are combined with UNION ALL so a page of the log is one query.
 */
class GisActivityLog
{
    public const KINDS = [
        'record' => 'Survey record posted',
        'upload' => 'File uploaded',
        'divide' => 'Lot divided',
        'pin'    => 'Location pin added',
    ];

    public const TZ = 'Asia/Manila';

    private static function union(): Builder
    {
        $int  = 'CAST(NULL AS INTEGER)';
        $str  = 'CAST(NULL AS VARCHAR(255))';
        $num  = 'CAST(NULL AS NUMERIC)';

        $records = DB::table('land_surveys as s')
            ->leftJoin('users as u', 'u.id', '=', 's.created_by')
            ->selectRaw("'record' as kind, s.created_at as at, s.created_by as user_id, u.name as user_name, u.role as user_role,
                s.id as survey_id, s.lsn, s.municipality, s.original_owner as owner, $int as lot_number,
                $str as item, $str as item_type, CAST(s.total_area AS NUMERIC) as amount,
                (SELECT COUNT(*) FROM survey_lots l WHERE l.land_survey_id = s.id) as lot_count,
                s.notes as note, 0 as flag, s.date_registered as registered");

        $uploads = DB::table('survey_attachments as a')
            ->join('land_surveys as s', 's.id', '=', 'a.land_survey_id')
            ->leftJoin('survey_lots as l', 'l.id', '=', 'a.survey_lot_id')
            ->leftJoin('users as u', 'u.id', '=', 'a.uploaded_by')
            ->selectRaw("'upload', a.created_at, a.uploaded_by, u.name, u.role,
                s.id, s.lsn, s.municipality, COALESCE(l.owner_name, s.original_owner), l.lot_number,
                a.original_name, a.mime_type, CAST(a.file_size AS NUMERIC),
                $int, a.remarks, CASE WHEN a.needs_correction THEN 1 ELSE 0 END, s.date_registered");

        $divisions = DB::table('survey_lots as l')
            ->join('land_surveys as s', 's.id', '=', 'l.land_survey_id')
            ->leftJoin('users as u', 'u.id', '=', 'l.divided_by')
            ->whereNotNull('l.divided_at')
            ->selectRaw("'divide', l.divided_at, l.divided_by, u.name, u.role,
                s.id, s.lsn, s.municipality, l.owner_name, l.lot_number,
                $str, l.land_type, CAST(l.area AS NUMERIC),
                (SELECT COUNT(*) FROM survey_lots c WHERE c.parent_lot_id = l.id), l.notes, 0, s.date_registered");

        $pins = DB::table('location_pins as p')
            ->leftJoin('users as u', 'u.id', '=', 'p.created_by')
            ->selectRaw("'pin', p.created_at, p.created_by, u.name, u.role,
                $int, $str, p.municipality, p.name, $int,
                $str, p.pin_type, $num,
                $int, $str, 0, CAST(NULL AS DATE)");

        return $records->unionAll($uploads)->unionAll($divisions)->unionAll($pins);
    }

    /** The combined log with the monitoring filters applied (everything except paging). */
    public static function query(array $f, bool $withKind = true): Builder
    {
        $q = DB::query()->fromSub(self::union(), 'ev');

        if ($withKind && !empty($f['kind']) && isset(self::KINDS[$f['kind']])) $q->where('kind', $f['kind']);
        if (!empty($f['user']))         $q->where('user_id', (int) $f['user']);
        if (!empty($f['municipality'])) $q->where('municipality', $f['municipality']);
        if (!empty($f['from'])) $q->where('at', '>=', Carbon::parse($f['from'], self::TZ)->startOfDay()->utc());
        if (!empty($f['to']))   $q->where('at', '<=', Carbon::parse($f['to'], self::TZ)->endOfDay()->utc());
        if (($s = trim((string) ($f['q'] ?? ''))) !== '') {
            $like = '%' . mb_strtolower(addcslashes($s, '%_\\')) . '%';
            $q->where(function ($w) use ($like) {
                foreach (['lsn', 'owner', 'item', 'user_name', 'municipality'] as $col) {
                    $w->orWhereRaw("LOWER(COALESCE($col, '')) LIKE ?", [$like]);
                }
            });
        }
        return $q;
    }

    /** One page of events, newest first, plus counts per kind for the same filters. */
    public static function page(array $f, int $page, int $perPage = 50): array
    {
        $total = (clone self::query($f))->count();
        $rows  = self::query($f)->orderByDesc('at')->offset(($page - 1) * $perPage)->limit($perPage)->get()
            ->map(function ($e) {
                $e->at         = $e->at ? Carbon::parse($e->at, 'UTC')->timezone(self::TZ) : null;
                $e->registered = $e->registered ? Carbon::parse($e->registered) : null;
                $e->label      = self::KINDS[$e->kind] ?? $e->kind;
                return $e;
            });

        $byKind = self::query($f, false)->selectRaw('kind, COUNT(*) as n, COUNT(DISTINCT user_id) as people')
            ->groupBy('kind')->get()->keyBy('kind');
        $people = (int) self::query($f, false)->distinct()->count('user_id');

        return compact('total', 'rows', 'byKind', 'people');
    }

    public static function fileSize(?float $bytes): string
    {
        if (!$bytes) return '—';
        if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
        if ($bytes >= 1024)    return round($bytes / 1024) . ' KB';
        return (int) $bytes . ' B';
    }
}
