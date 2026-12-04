<?php

namespace App\Http\Controllers;

use App\Models\LandSurvey;
use App\Models\SurveyLot;
use App\Models\SurveyAttachment;
use Illuminate\Http\Request;

class LandSurveyController extends Controller
{
    // ── Main page ────────────────────────────────────────────────
    /** The list of land records: pick one to open its own page. */
    public function index(Request $request)
    {
        $q    = trim((string) $request->input('q', ''));
        $muni = trim((string) $request->input('municipality', ''));
        $all  = LandSurvey::withCount(['lots', 'attachments'])->with('lots:id,land_survey_id,owner_name,area,is_divided,parent_lot_id')->orderBy('lsn')->get();
        $surveys = $all->filter(function ($s) use ($q, $muni) {
            if ($muni !== '' && strcasecmp((string) $s->municipality, $muni) !== 0) return false;
            if ($q === '') return true;
            $hay = mb_strtolower($s->lsn . ' ' . $s->original_owner . ' ' . $s->municipality . ' ' . $s->lots->pluck('owner_name')->implode(' '));
            return str_contains($hay, mb_strtolower($q));
        })->values();
        // A divided lot keeps the remaining piece of its land (Plot 1 of the division), so every lot counts
        $active = fn($s) => $s->lots;
        $stats = [
            'records' => $all->count(),
            'lots'    => $all->sum(fn($s) => $active($s)->count()),
            'area'    => $all->sum(fn($s) => $active($s)->sum('area')),
            'munis'   => $all->pluck('municipality')->filter()->unique()->count(),
        ];
        $municipalities = $all->pluck('municipality')->filter()->unique()->sort()->values();
        return view('land-records.list', compact('surveys', 'stats', 'municipalities', 'q', 'muni', 'active'));
    }

    /** The map workspace for adding a new land record. */
    public function create()
    {
        return view('land-records.index', ['surveys' => collect(), 'mode' => 'workspace', 'record' => null]);
    }

    /** One land record's own page: its details, plots and files (the map is on its own page). */
    public function record(LandSurvey $survey)
    {
        $lots = \App\Models\SurveyLot::where('land_survey_id', $survey->id)->withCount('attachments')->orderBy('lot_number')->get();
        $files = \App\Models\SurveyAttachment::select(\App\Models\SurveyAttachment::META)
            ->where('land_survey_id', $survey->id)->whereNull('survey_lot_id')->with('uploader:id,name')->orderByDesc('created_at')->get();
        $postedBy = $survey->created_by ? \App\Models\User::whereKey($survey->created_by)->value('name') : null;
        return view('land-records.show', [
            'survey'   => $survey,
            'lots'     => $lots,
            'files'    => $files,
            'postedBy' => $postedBy,
            'canEdit'  => !in_array(auth()->user()->role, ['monitoring', 'fms']),
        ]);
    }

    /** The record's plotting map: its lots on the map, editing, reshaping and dividing. */
    public function recordMap(LandSurvey $survey)
    {
        return view('land-records.index', ['surveys' => collect(), 'mode' => 'record', 'record' => $survey]);
    }

    /** One plot's own page: its details, where it sits in the record, and its files. */
    public function plot(LandSurvey $survey, \App\Models\SurveyLot $lot)
    {
        abort_unless((int) $lot->land_survey_id === (int) $survey->id, 404);

        $lots = \App\Models\SurveyLot::where('land_survey_id', $survey->id)
            ->withCount('attachments')->orderBy('lot_number')->get();
        $lot = $lots->firstWhere('id', $lot->id);

        $files = \App\Models\SurveyAttachment::select(\App\Models\SurveyAttachment::META)
            ->where('survey_lot_id', $lot->id)->with('uploader:id,name')->orderByDesc('created_at')->get();
        $recordFiles = \App\Models\SurveyAttachment::select(\App\Models\SurveyAttachment::META)
            ->where('land_survey_id', $survey->id)->whereNull('survey_lot_id')->with('uploader:id,name')->orderByDesc('created_at')->get();

        $people = \App\Models\User::whereIn('id', array_filter([$survey->created_by, $lot->divided_by]))->pluck('name', 'id');

        return view('land-records.plot', [
            'survey'      => $survey,
            'lot'         => $lot,
            'lots'        => $lots,
            'parent'      => $lot->parent_lot_id ? $lots->firstWhere('id', $lot->parent_lot_id) : null,
            'children'    => $lots->where('parent_lot_id', $lot->id)->values(),
            'files'       => $files,
            'recordFiles' => $recordFiles,
            'postedBy'    => $people[$survey->created_by] ?? null,
            'dividedBy'   => $people[$lot->divided_by] ?? null,
            'canEdit'     => !in_array(auth()->user()->role, ['monitoring', 'fms']),
        ]);
    }

    // ── Create a new LSN with lots ───────────────────────────────
    public function store(Request $request)
    {
        $validated = $request->validate([
            'lsn'            => ['required', 'string', 'unique:land_surveys,lsn'],
            'original_owner' => ['required', 'string'],
            'municipality'   => ['nullable', 'string'],
            'date_registered'=> ['nullable', 'date'],
            'total_area'     => ['nullable', 'numeric', 'min:1'],
            'center_lat'     => ['nullable', 'numeric'],
            'center_lng'     => ['nullable', 'numeric'],
            'lot_count'      => ['required', 'integer', 'min:1', 'max:500'],
            'notes'          => ['nullable', 'string'],
            'mode'           => ['nullable', 'in:draw,grid'],
            'lots'           => ['required', 'array'],
            'lots.*.lot_number'  => ['required', 'integer', 'min:1'],
            'lots.*.owner_name'  => ['required', 'string'],
            'lots.*.polygon'     => ['nullable', 'array'],   // draw mode: [[lat,lng],...]
            'lots.*.area'        => ['nullable', 'numeric'],  // draw mode: pre-computed area
        ]);

        $mode = $validated['mode'] ?? 'grid';
        $isDrawMode = $mode === 'draw';

        // For draw mode, derive total_area from sum of lot areas
        if ($isDrawMode) {
            $totalArea = collect($validated['lots'])->sum(fn($l) => floatval($l['area'] ?? 0));
            $centerLat = $validated['center_lat'] ?? 0;
            $centerLng = $validated['center_lng'] ?? 0;
        } else {
            $totalArea = $validated['total_area'];
            $centerLat = $validated['center_lat'];
            $centerLng = $validated['center_lng'];
        }

        // Server-side overlap check for draw mode lots
        if ($isDrawMode) {
            $existingLots = SurveyLot::with('survey')->get();
            foreach ($validated['lots'] as $lotData) {
                if (!empty($lotData['polygon'])) {
                    foreach ($existingLots as $existing) {
                        foreach ($existing->parsed_polygons as $existingPoly) {
                            if ($this->polygonsOverlap($lotData['polygon'], $existingPoly)) {
                                return response()->json([
                                    'success' => false,
                                    'message' => "Overlap detected! Lot {$lotData['lot_number']} overlaps with existing Lot {$existing->lot_number} ({$existing->survey->lsn}). Cannot save overlapping plots.",
                                ], 422);
                            }
                        }
                    }
                }
            }
        }

        $survey = LandSurvey::create([
            'lsn'            => $validated['lsn'],
            'original_owner' => $validated['original_owner'],
            'municipality'   => $validated['municipality'] ?? null,
            'date_registered'=> $validated['date_registered'] ?? null,
            'total_area'     => round($totalArea, 2),
            'center_lat'     => $centerLat,
            'center_lng'     => $centerLng,
            'lot_count'      => $validated['lot_count'],
            'notes'          => $validated['notes'] ?? null,
            'created_by'     => auth()->id(),
        ]);

        if ($isDrawMode) {
            // Use the polygons drawn by the user directly
            foreach ($validated['lots'] as $lotData) {
                SurveyLot::create([
                    'land_survey_id' => $survey->id,
                    'lot_number'     => $lotData['lot_number'],
                    'owner_name'     => $lotData['owner_name'],
                    'land_type'      => $lotData['land_type'] ?? 'agricultural',
                    'area'           => round(floatval($lotData['area'] ?? 0), 2),
                    'polygons'       => json_encode([$lotData['polygon']]),
                    'notes'          => $lotData['notes'] ?? null,
                ]);
            }
        } else {
            // Grid mode: auto-generate rectangles
            $areaPerLot = round($totalArea / $validated['lot_count'], 2);
            $polygons   = $this->generateRectangles(
                (float) $centerLat,
                (float) $centerLng,
                (float) $totalArea,
                (int)   $validated['lot_count']
            );

            foreach ($validated['lots'] as $i => $lotData) {
                SurveyLot::create([
                    'land_survey_id' => $survey->id,
                    'lot_number'     => $lotData['lot_number'],
                    'owner_name'     => $lotData['owner_name'],
                    'land_type'      => $lotData['land_type'] ?? 'agricultural',
                    'area'           => $areaPerLot,
                    'polygons'       => json_encode([$polygons[$i] ?? $polygons[0]]),
                ]);
            }
        }

        return response()->json(['success' => true, 'survey' => $survey->load('lots')]);
    }

    // ── Get a single LSN with all lots ───────────────────────────
    public function show(LandSurvey $survey)
    {
        return response()->json($survey->load('lots'));
    }

    // ── Update LSN info ──────────────────────────────────────────
    public function update(Request $request, LandSurvey $survey)
    {
        $validated = $request->validate([
            'lsn'             => ['sometimes', 'string', 'max:100'],
            'original_owner'  => ['required', 'string'],
            'municipality'    => ['nullable', 'string', 'max:100'],
            'date_registered' => ['nullable', 'date'],
            'notes'           => ['nullable', 'string'],
        ]);
        $survey->update($validated);
        return response()->json(['success' => true, 'survey' => $survey->fresh()]);
    }

    // ── Delete LSN (cascades to lots) ────────────────────────────
    public function destroy(LandSurvey $survey)
    {
        $survey->delete();
        return response()->json(['success' => true]);
    }

    // ── Update a single lot ──────────────────────────────────────
    public function updateLot(Request $request, SurveyLot $lot)
    {
        $validated = $request->validate([
            'lot_number' => ['required', 'integer', 'min:1'],
            'owner_name' => ['required', 'string'],
            'land_type'  => ['nullable', 'string', 'max:50'],
            'notes'      => ['nullable', 'string'],
            'polygon'    => ['nullable', 'array'],
            'area'       => ['nullable', 'numeric'],
        ]);

        $update = [
            'lot_number' => $validated['lot_number'],
            'owner_name' => $validated['owner_name'],
            'land_type'  => $validated['land_type'] ?? $lot->land_type ?? 'agricultural',
            'notes'      => $validated['notes'] ?? null,
        ];

        // Update geometry if provided
        if (!empty($validated['polygon'])) {
            $update['polygons'] = json_encode([$validated['polygon']]);
            if (!empty($validated['area'])) {
                $update['area'] = round(floatval($validated['area']), 2);
            }
        }

        $lot->update($update);

        // Recalculate survey total_area from all lots
        $survey = $lot->survey;
        $survey->total_area = round($survey->lots()->sum('area'), 2);
        $survey->lot_count  = $survey->lots()->count();
        $survey->save();

        return response()->json(['success' => true, 'lot' => $lot]);
    }

    // ── Add a new lot to existing survey ─────────────────────────
    public function addLotToSurvey(Request $request, LandSurvey $survey)
    {
        $validated = $request->validate([
            'owner_name' => ['required', 'string'],
            'land_type'  => ['nullable', 'string', 'max:50'],
            'polygon'    => ['required', 'array'],
            'area'       => ['required', 'numeric', 'min:0'],
            'notes'      => ['nullable', 'string'],
        ]);

        // Server-side overlap check
        $newPoly = $validated['polygon'];
        $lots = SurveyLot::with('survey')->get();
        foreach ($lots as $lot) {
            foreach ($lot->parsed_polygons as $existingPoly) {
                if ($this->polygonsOverlap($newPoly, $existingPoly)) {
                    return response()->json([
                        'success' => false,
                        'message' => "Overlap detected! This lot overlaps with Lot {$lot->lot_number} ({$lot->survey->lsn}). Cannot add overlapping lot.",
                    ], 422);
                }
            }
        }

        $nextLotNumber = ($survey->lots()->max('lot_number') ?? 0) + 1;

        $lot = SurveyLot::create([
            'land_survey_id' => $survey->id,
            'lot_number'     => $nextLotNumber,
            'owner_name'     => $validated['owner_name'],
            'land_type'      => $validated['land_type'] ?? 'agricultural',
            'area'           => round(floatval($validated['area']), 2),
            'polygons'       => json_encode([$validated['polygon']]),
            'notes'          => $validated['notes'] ?? null,
        ]);

        // Recalculate survey totals
        $survey->total_area = round($survey->lots()->sum('area'), 2);
        $survey->lot_count  = $survey->lots()->count();
        $survey->save();

        return response()->json(['success' => true, 'lot' => $lot, 'survey' => $survey->load('lots')]);
    }

    // ── Divide a lot into N parts ────────────────────────────────
    public function divideLot(Request $request, SurveyLot $lot)
    {
        $validated = $request->validate([
            'parts'           => ['required', 'array', 'min:2'],
            'parts.*.owner'   => ['required', 'string'],
            'parts.*.polygon' => ['required', 'array'],
            'parts.*.area'    => ['nullable', 'numeric', 'min:0'],
        ]);

        $survey = $lot->survey;
        $parts  = $validated['parts'];
        $userId = auth()->id();

        // ── Re-fetch lot from DB inside transaction to avoid stale reads ──
        return \DB::transaction(function () use ($lot, $survey, $parts, $userId) {

            // Lock the row to prevent concurrent modifications
            $freshLot = SurveyLot::lockForUpdate()->findOrFail($lot->id);

            // ── 1. Get the CURRENT active polygon of this lot from DB ──
            $currentPolygon = json_decode($freshLot->polygons ?? '[]', true);
            if (empty($currentPolygon) || empty($currentPolygon[0]) || count($currentPolygon[0]) < 3) {
                return response()->json(['success' => false, 'message' => 'This lot has no drawable polygon.'], 422);
            }
            $parentPoly = $currentPolygon[0]; // [[lat,lng], ...]

            // ── 2. Get all existing active children of this lot ──
            // These are IMMUTABLE — their land must not be touched.
            $existingChildren = SurveyLot::where('parent_lot_id', $freshLot->id)
                ->where('is_divided', false)
                ->get();

            // ── 3. Compute available geometry = parent minus all existing children ──
            // Any new part must fit entirely within this available geometry.
            $existingChildPolygons = $existingChildren->map(function($c) {
                $p = json_decode($c->polygons ?? '[]', true);
                return !empty($p[0]) ? $p[0] : null;
            })->filter()->values()->toArray();

            // ── 4. Validate every part ──
            // Part 1 (parts[0]) stays on this lot as its new shape; parts[1..] become new sub-lots.
            // Overlap and containment are measured by area (sampling), so parts that only share an
            // edge, as the cut lines produce, are fine.
            $parentArea = $this->polygonAreaSqm($parentPoly);
            $sum = 0.0;
            foreach ($parts as $k => $part) {
                $poly = $part['polygon'];
                $label = 'Plot ' . ($k + 1);
                if (count($poly) < 3 || $this->polygonAreaSqm($poly) < 0.5) {
                    return response()->json(['success' => false, 'message' => "{$label} is too small or has fewer than 3 corners."], 422);
                }
                if ($this->shareOutside($poly, $parentPoly) > 0.03) {
                    return response()->json(['success' => false, 'message' => "{$label} goes outside the plot being divided."], 422);
                }
                foreach ($existingChildPolygons as $existingPoly) {
                    if ($this->overlapShare($poly, $existingPoly) > 0.03) {
                        return response()->json(['success' => false, 'message' => "{$label} overlaps a sub-lot that was already divided off. Land already allocated to another plot cannot be claimed."], 422);
                    }
                }
                for ($m = 0; $m < $k; $m++) {
                    if ($this->overlapShare($poly, $parts[$m]['polygon']) > 0.03 || $this->overlapShare($parts[$m]['polygon'], $poly) > 0.03) {
                        return response()->json(['success' => false, 'message' => "Plot " . ($m + 1) . " and {$label} overlap."], 422);
                    }
                }
                $sum += $this->polygonAreaSqm($poly);
            }
            if ($parentArea > 0 && $sum > $parentArea * 1.03) {
                return response()->json(['success' => false, 'message' => 'The plots add up to more than the land being divided.'], 422);
            }
            $newParts = array_slice($parts, 1);

            // ── 5. Part 1 keeps this lot: its shape is the first part as drawn ──
            $remainderPoly = $parts[0]['polygon'];
            $remainderArea = $this->polygonAreaSqm($remainderPoly);
            $remainderOwner = $parts[0]['owner'] ?? $freshLot->owner_name;

            // ── 6. Determine root lot id ──
            $rootId = $freshLot->root_lot_id ?? $freshLot->id;

            // ── 7. Snapshot original polygon on FIRST division only ──
            if (!$freshLot->original_polygons) {
                $freshLot->original_polygons = $freshLot->polygons;
            }

            // ── 8. Update parent lot with the computed remainder polygon ──
            $freshLot->update([
                'polygons'          => json_encode([$remainderPoly]),
                'area'              => max(round($remainderArea, 2), 0.01),
                'owner_name'        => $remainderOwner,
                'is_divided'        => true,
                'divided_at'        => now(),
                'divided_by'        => $userId,
                'root_lot_id'       => $rootId,
                'original_polygons' => $freshLot->original_polygons,
            ]);

            // ── 9. Create new child lots for parts[1..N] ──
            $nextNum = ($survey->lots()->max('lot_number') ?? 0) + 1;

            foreach ($newParts as $part) {
                $area = isset($part['area']) && $part['area'] > 0
                    ? round(floatval($part['area']), 2)
                    : max(round($this->polygonAreaSqm($part['polygon']), 2), 0.01);

                SurveyLot::create([
                    'land_survey_id'    => $survey->id,
                    'lot_number'        => $nextNum++,
                    'owner_name'        => $part['owner'],
                    'land_type'         => $freshLot->land_type ?? 'agricultural',
                    'area'              => $area,
                    'polygons'          => json_encode([$part['polygon']]),
                    'parent_lot_id'     => $freshLot->id,
                    'root_lot_id'       => $rootId,
                    'is_divided'        => false,
                ]);
            }

            // ── 10. Recalculate survey totals (every lot holds its current piece of land) ──
            $activeLots = $survey->lots()->get();
            $survey->total_area = round($activeLots->sum('area'), 2);
            $survey->lot_count  = $activeLots->count();
            $survey->save();

            return response()->json([
                'success' => true,
                'survey'  => $survey->load('lots'),
            ]);
        });
    }

    // ── Compute remainder polygon: subject minus all clip polygons ──
    // Uses Sutherland-Hodgman per clip edge (reliable for convex clips, stable for concave).
    private function computePolygonRemainder(array $subject, array $clips): array
    {
        $result = $subject;
        foreach ($clips as $clip) {
            if (count($clip) < 3 || count($result) < 3) continue;
            $r = $this->phpPolyDiff($result, $clip);
            if (count($r) >= 3) $result = $r;
        }
        return count($result) >= 3 ? $result : $subject;
    }

    // ── Sutherland-Hodgman polygon difference: subject MINUS clip ──
    // Returns the part of subject that lies OUTSIDE clip.
    private function phpPolyDiff(array $subject, array $clip): array
    {
        if (empty($subject) || count($clip) < 3) return $subject;

        $m      = count($clip);
        $output = $subject;

        // Centroid of clip for inside/outside determination
        $cLat = array_sum(array_column($clip, 0)) / $m;
        $cLng = array_sum(array_column($clip, 1)) / $m;

        for ($j = 0; $j < $m; $j++) {
            if (count($output) < 3) break;
            $input  = $output;
            $output = [];
            $edgeA  = $clip[$j];
            $edgeB  = $clip[($j + 1) % $m];

            $n = count($input);
            for ($i = 0; $i < $n; $i++) {
                $curr = $input[$i];
                $prev = $input[($i + $n - 1) % $n];

                $currOut = $this->isOutsideEdge($curr, $edgeA, $edgeB, $cLat, $cLng);
                $prevOut = $this->isOutsideEdge($prev, $edgeA, $edgeB, $cLat, $cLng);

                if ($currOut) {
                    if (!$prevOut) {
                        $ix = $this->segIntersect($prev, $curr, $edgeA, $edgeB);
                        if ($ix) $output[] = $ix;
                    }
                    $output[] = $curr;
                } elseif ($prevOut) {
                    $ix = $this->segIntersect($prev, $curr, $edgeA, $edgeB);
                    if ($ix) $output[] = $ix;
                }
            }
        }

        return count($output) >= 3 ? $output : $subject;
    }

    private function isOutsideEdge(array $p, array $a, array $b, float $cLat, float $cLng): bool
    {
        $cross     = ($b[0] - $a[0]) * ($p[1]  - $a[1]) - ($b[1] - $a[1]) * ($p[0]  - $a[0]);
        $centCross = ($b[0] - $a[0]) * ($cLng  - $a[1]) - ($b[1] - $a[1]) * ($cLat  - $a[0]);
        return ($cross >= 0) !== ($centCross >= 0);
    }

    private function segIntersect(array $p1, array $p2, array $p3, array $p4): ?array
    {
        $d1lat = $p2[0] - $p1[0]; $d1lng = $p2[1] - $p1[1];
        $d2lat = $p4[0] - $p3[0]; $d2lng = $p4[1] - $p3[1];
        $denom = $d1lat * $d2lng - $d1lng * $d2lat;
        if (abs($denom) < 1e-12) return null;
        $t = (($p3[0] - $p1[0]) * $d2lng - ($p3[1] - $p1[1]) * $d2lat) / $denom;
        $u = (($p3[0] - $p1[0]) * $d1lng - ($p3[1] - $p1[1]) * $d1lat) / $denom;
        if ($t >= -1e-9 && $t <= 1 + 1e-9 && $u >= -1e-9 && $u <= 1 + 1e-9) {
            return [$p1[0] + $t * $d1lat, $p1[1] + $t * $d1lng];
        }
        return null;
    }

    // ── Shoelace formula for polygon area in sqm ──────────────────
    private function polygonAreaSqm(array $pts): float
    {
        $R = 6371000.0;
        $n = count($pts);
        if ($n < 3) return 0.0;
        $area = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $j    = ($i + 1) % $n;
            $xi   = $pts[$i][1] * M_PI / 180 * $R * cos($pts[$i][0] * M_PI / 180);
            $yi   = $pts[$i][0] * M_PI / 180 * $R;
            $xj   = $pts[$j][1] * M_PI / 180 * $R * cos($pts[$j][0] * M_PI / 180);
            $yj   = $pts[$j][0] * M_PI / 180 * $R;
            $area += $xi * $yj - $xj * $yi;
        }
        return abs($area / 2.0);
    }

    // ── Get fresh lot polygon (used by divide to avoid stale cache) ──
    public function getLotPolygon(SurveyLot $lot)
    {
        $polygons = json_decode($lot->polygons ?? '[]', true) ?: [];
        return response()->json([
            'id'               => $lot->id,
            'lot_number'       => $lot->lot_number,
            'owner_name'       => $lot->owner_name,
            'area'             => $lot->area,
            'is_divided'       => $lot->is_divided,
            'parent_lot_id'    => $lot->parent_lot_id,
            'root_lot_id'      => $lot->root_lot_id,
            'polygons'         => $polygons,
            'original_polygons'=> $lot->original_polygons ? json_decode($lot->original_polygons, true) : null,
        ]);
    }

    // ── Check for overlapping polygons ────────────────────────────
    public function checkOverlap(Request $request)
    {
        $validated = $request->validate([
            'polygon'     => ['required', 'array'],
            'exclude_lot' => ['nullable', 'integer'],
        ]);

        $newPoly    = $validated['polygon'];
        $excludeLot = $validated['exclude_lot'] ?? null;

        $overlapping = [];
        $lots = SurveyLot::with('survey')
            ->when($excludeLot, fn($q) => $q->where('id', '!=', $excludeLot))
            ->get();

        foreach ($lots as $lot) {
            foreach ($lot->parsed_polygons as $existingPoly) {
                if ($this->polygonsOverlap($newPoly, $existingPoly)) {
                    $overlapping[] = [
                        'lot_id'     => $lot->id,
                        'lot_number' => $lot->lot_number,
                        'lsn'        => $lot->survey->lsn ?? '',
                        'owner'      => $lot->owner_name,
                    ];
                    break;
                }
            }
        }

        return response()->json(['overlaps' => $overlapping]);
    }

    // ── Simple AABB overlap test (fast pre-check) ─────────────────
    private function polygonsOverlap(array $polyA, array $polyB): bool
    {
        if (empty($polyA) || empty($polyB)) return false;

        $latsA = array_column($polyA, 0);
        $lngsA = array_column($polyA, 1);
        $latsB = array_column($polyB, 0);
        $lngsB = array_column($polyB, 1);

        $minLatA = min($latsA); $maxLatA = max($latsA);
        $minLngA = min($lngsA); $maxLngA = max($lngsA);
        $minLatB = min($latsB); $maxLatB = max($latsB);
        $minLngB = min($lngsB); $maxLngB = max($lngsB);

        // AABB no-overlap check
        if ($maxLatA < $minLatB || $minLatA > $maxLatB) return false;
        if ($maxLngA < $minLngB || $minLngA > $maxLngB) return false;

        // Point-in-polygon check (centroid of A inside B or vice versa)
        $centLat = ($minLatA + $maxLatA) / 2;
        $centLng = ($minLngA + $maxLngA) / 2;
        if ($this->pointInPolygon($centLat, $centLng, $polyB)) return true;

        $centLat = ($minLatB + $maxLatB) / 2;
        $centLng = ($minLngB + $maxLngB) / 2;
        if ($this->pointInPolygon($centLat, $centLng, $polyA)) return true;

        return false;
    }

    // ── Area-based geometry checks used by divide (tolerant of shared edges) ──
    /** Sample points spread over the polygon's bounding box that fall inside the polygon. */
    private function samplePoints(array $poly, int $grid = 28): array
    {
        $lats = array_column($poly, 0); $lngs = array_column($poly, 1);
        $minLat = min($lats); $maxLat = max($lats); $minLng = min($lngs); $maxLng = max($lngs);
        $pts = [];
        for ($a = 0; $a < $grid; $a++) {
            for ($b = 0; $b < $grid; $b++) {
                $lat = $minLat + ($a + 0.5) / $grid * ($maxLat - $minLat);
                $lng = $minLng + ($b + 0.5) / $grid * ($maxLng - $minLng);
                if ($this->pointInPolygon($lat, $lng, $poly)) $pts[] = [$lat, $lng];
            }
        }
        return $pts;
    }

    /** Share of polygon A's area that lies inside polygon B (0..1). */
    private function overlapShare(array $a, array $b): float
    {
        $pts = $this->samplePoints($a);
        if (!$pts) return 0.0;
        $in = 0;
        foreach ($pts as [$lat, $lng]) if ($this->pointInPolygon($lat, $lng, $b)) $in++;
        return $in / count($pts);
    }

    /** Share of polygon A's area that lies outside polygon B (0..1). */
    private function shareOutside(array $a, array $b): float
    {
        $pts = $this->samplePoints($a);
        if (!$pts) return 1.0;
        return 1 - $this->overlapShare($a, $b);
    }

    private function pointInPolygon(float $lat, float $lng, array $polygon): bool
    {
        $n = count($polygon);
        $inside = false;
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $polygon[$i][0]; $yi = $polygon[$i][1];
            $xj = $polygon[$j][0]; $yj = $polygon[$j][1];
            if ((($yi > $lng) !== ($yj > $lng)) &&
                ($lat < ($xj - $xi) * ($lng - $yi) / ($yj - $yi) + $xi)) {
                $inside = !$inside;
            }
        }
        return $inside;
    }

    // ── Delete a lot ─────────────────────────────────────────────
    public function destroyLot(SurveyLot $lot)
    {
        $survey = $lot->survey;

        // If this lot is a divided parent, also delete all its children recursively
        $lot->children()->each(function($child) {
            $child->children()->delete();
            $child->delete();
        });

        $lot->delete();

        // Recalculate from the lots that are left
        $remaining = $survey->lots()->count();

        if ($remaining === 0) {
            $survey->delete();
            return response()->json(['success' => true, 'survey_deleted' => true]);
        }

        $survey->total_area = round($survey->lots()->sum('area'), 2);
        $survey->lot_count  = $remaining;
        $survey->save();

        return response()->json(['success' => true, 'survey_deleted' => false]);
    }

    // ── API: all surveys for map ─────────────────────────────────
    public function apiSurveys()
    {
        // Lot file counts come with the lots in one query instead of one query per lot
        $surveys = LandSurvey::with(['lots' => fn($q) => $q->withCount('attachments'), 'attachments'])->get();
        return response()->json($surveys->map(function ($survey) {
            $data = $survey->toArray();
            $data['attachment_count'] = $survey->attachments->count();
            // Compute is_divided dynamically: a lot is divided if any other lot has parent_lot_id pointing to it
            $childParentIds = $survey->lots->pluck('parent_lot_id')->filter()->flip();
            $data['lots'] = $survey->lots->map(function ($lot) use ($childParentIds) {
                $lotData = $lot->toArray();
                $lotData['attachment_count'] = (int) $lot->attachments_count;
                $lotData['is_divided'] = $lot->is_divided || isset($childParentIds[$lot->id]);
                // Expose original polygon for reference
                $lotData['original_polygons'] = $lot->original_polygons;
                $lotData['root_lot_id']        = $lot->root_lot_id;
                return $lotData;
            });
            // Totals: every lot, since a divided lot keeps the remaining piece of its land
            $activeLots = $survey->lots;
            $data['total_area'] = round($activeLots->sum('area'), 2);
            $data['lot_count']  = $activeLots->count();
            return $data;
        }));
    }

    // ── Upload attachment (survey-level) ─────────────────────────
    public function uploadSurveyAttachment(Request $request, LandSurvey $survey)
    {
        return $this->storeAttachment($request, $survey->id, null);
    }

    // ── Upload attachment (lot-level) ────────────────────────────
    public function uploadLotAttachment(Request $request, SurveyLot $lot)
    {
        return $this->storeAttachment($request, $lot->land_survey_id, $lot->id);
    }

    private function storeAttachment(Request $request, int $surveyId, ?int $lotId)
    {
        $request->validate([
            'file' => ['required', 'file', 'max:20480',
                       'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,jpg,jpeg,png,gif,webp,bmp'],
        ]);

        $file     = $request->file('file');
        $fileData = base64_encode(file_get_contents($file->getRealPath()));

        $att = SurveyAttachment::create([
            'land_survey_id' => $surveyId,
            'survey_lot_id'  => $lotId,
            'original_name'  => $file->getClientOriginalName(),
            'mime_type'      => $file->getMimeType(),
            'file_size'      => $file->getSize(),
            'file_data'      => $fileData,
            'uploaded_by'    => auth()->id(),
        ]);

        return response()->json([
            'success'    => true,
            'attachment' => $this->formatAttachment($att),
        ]);
    }

    // ── List attachments for a survey (survey-level only) ────────
    public function listSurveyAttachments(LandSurvey $survey)
    {
        $atts = $survey->attachments()->get();
        return response()->json(['attachments' => $atts->map(fn($a) => $this->formatAttachment($a))]);
    }

    // ── List attachments for a lot ───────────────────────────────
    public function listLotAttachments(SurveyLot $lot)
    {
        $atts = $lot->attachments()->get();
        return response()->json(['attachments' => $atts->map(fn($a) => $this->formatAttachment($a))]);
    }

    // ── Download an attachment ───────────────────────────────────
    public function downloadAttachment(SurveyAttachment $attachment)
    {
        $binary = $attachment->readBinary();
        return response($binary, 200, [
            'Content-Type'        => $attachment->mime_type ?? 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="' . $attachment->original_name . '"',
            'Content-Length'      => strlen($binary),
        ]);
    }

    // ── Delete an attachment ─────────────────────────────────────
    public function deleteAttachment(SurveyAttachment $attachment)
    {
        $attachment->delete();
        return response()->json(['success' => true]);
    }

    // ── Format attachment for JSON response ──────────────────────
    private function formatAttachment(SurveyAttachment $att): array
    {
        return [
            'id'              => $att->id,
            'name'            => $att->original_name,
            'mime_type'       => $att->mime_type,
            'size_label'      => $att->file_size_label,
            'file_type'       => $att->file_type,
            'land_survey_id'  => $att->land_survey_id,
            'survey_lot_id'   => $att->survey_lot_id,
            'created_at'      => $att->created_at?->format('M j, Y'),
            'remarks'         => $att->remarks,
            'needs_correction'=> (bool) $att->needs_correction,
        ];
    }

    // ── Update attachment remarks ─────────────────────────────────
    public function updateAttachmentRemarks(Request $request, SurveyAttachment $attachment)
    {
        $request->validate([
            'remarks'          => ['nullable', 'string', 'max:1000'],
            'needs_correction' => ['boolean'],
        ]);
        $attachment->update([
            'remarks'          => $request->remarks,
            'needs_correction' => $request->boolean('needs_correction'),
        ]);
        return response()->json(['success' => true, 'attachment' => $this->formatAttachment($attachment)]);
    }

    // ── Geometry: auto-generate rectangle grid ───────────────────
    // Returns an array of polygons, each polygon = [[lat,lng], [lat,lng], [lat,lng], [lat,lng]]
    private function generateRectangles(float $centerLat, float $centerLng, float $totalAreaSqm, int $count): array
    {
        // sqm → degrees (approx at Philippines latitude ~15°N)
        // 1 degree lat ≈ 111,000 m   →   1 sqm = (1/111000)² degrees²
        // 1 degree lng ≈ 111,000 * cos(lat) m
        $latPerMeter = 1 / 111000;
        $lngPerMeter = 1 / (111000 * cos(deg2rad($centerLat)));

        $areaPerLot   = $totalAreaSqm / $count;
        // Make each lot a square
        $sideMeter    = sqrt($areaPerLot);
        $halfLat      = ($sideMeter * $latPerMeter) / 2;
        $halfLng      = ($sideMeter * $lngPerMeter) / 2;

        // Arrange in a grid: cols = ceil(sqrt(count))
        $cols = (int) ceil(sqrt($count));
        $rows = (int) ceil($count / $cols);

        // Total grid size
        $gridWidthLng  = $cols * $halfLng * 2;
        $gridHeightLat = $rows * $halfLat * 2;

        // Top-left corner of grid
        $startLat = $centerLat + ($gridHeightLat / 2);
        $startLng = $centerLng - ($gridWidthLng / 2);

        $polygons = [];
        for ($i = 0; $i < $count; $i++) {
            $col = $i % $cols;
            $row = (int) floor($i / $cols);

            $topLat    = $startLat - ($row * $halfLat * 2);
            $bottomLat = $topLat - ($halfLat * 2);
            $leftLng   = $startLng + ($col * $halfLng * 2);
            $rightLng  = $leftLng + ($halfLng * 2);

            $polygons[] = [
                [$topLat,    $leftLng],
                [$topLat,    $rightLng],
                [$bottomLat, $rightLng],
                [$bottomLat, $leftLng],
            ];
        }

        return $polygons;
    }

    // ── Location Pins (persistent) ────────────────────────────────
    public function listPins()
    {
        $pins = \App\Models\LocationPin::with('creator:id,name')
            ->orderByDesc('created_at')->get();
        return response()->json(['pins' => $pins]);
    }

    public function storePin(Request $request)
    {
        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:200'],
            'municipality' => ['required', 'string', 'max:100'],
            'province'     => ['nullable', 'string', 'max:100'],
            'pin_type'     => ['nullable', 'in:barangay,other'],
            'lat'          => ['required', 'numeric'],
            'lng'          => ['required', 'numeric'],
        ]);

        $pin = \App\Models\LocationPin::create([
            'name'         => $validated['name'],
            'municipality' => $validated['municipality'],
            'province'     => $validated['province'] ?? 'Pangasinan',
            'pin_type'     => $validated['pin_type'] ?? 'barangay',
            'lat'          => $validated['lat'],
            'lng'          => $validated['lng'],
            'created_by'   => auth()->id(),
        ]);

        // Also upsert into barangays table if pin_type = barangay
        if (($validated['pin_type'] ?? 'barangay') === 'barangay') {
            \App\Models\Barangay::firstOrCreate(
                ['name' => $validated['name'], 'municipality' => $validated['municipality']],
                [
                    'province'   => $validated['province'] ?? 'Pangasinan',
                    'lat'        => $validated['lat'],
                    'lng'        => $validated['lng'],
                    'created_by' => auth()->id(),
                ]
            );
        }

        return response()->json(['success' => true, 'pin' => $pin->load('creator:id,name')]);
    }

    public function deletePin(\App\Models\LocationPin $pin)
    {
        if (!auth()->user() || auth()->user()->role !== 'admin') abort(403);
        $pin->delete();
        return response()->json(['success' => true]);
    }

    // ── Barangays (shared location DB) ───────────────────────────
    public function listBarangays(Request $request)
    {
        $query = \App\Models\Barangay::query();
        if ($request->municipality) {
            $query->where('municipality', $request->municipality);
        }
        if ($request->search) {
            $query->where('name', 'ilike', '%' . $request->search . '%');
        }
        $barangays = $query->orderBy('municipality')->orderBy('name')->get();

        // Also include barangay-type location pins so pinned barangays appear in dropdowns
        $pinsQuery = \App\Models\LocationPin::where('pin_type', 'barangay');
        if ($request->municipality) {
            $pinsQuery->where('municipality', $request->municipality);
        }
        if ($request->search) {
            $pinsQuery->where('name', 'ilike', '%' . $request->search . '%');
        }
        $pins = $pinsQuery->orderBy('municipality')->orderBy('name')->get();

        // Merge, deduplicating by name+municipality
        $seen = $barangays->map(fn($b) => $b->municipality . '|' . $b->name)->flip();
        $extra = $pins->filter(fn($p) => !isset($seen[$p->municipality . '|' . $p->name]))
            ->map(fn($p) => [
                'id'           => 'pin_' . $p->id,
                'name'         => $p->name,
                'municipality' => $p->municipality,
                'province'     => $p->province ?? 'Pangasinan',
                'lat'          => $p->lat,
                'lng'          => $p->lng,
            ])->values();

        $combined = $barangays->toArray();
        foreach ($extra as $e) { $combined[] = $e; }

        return response()->json(['barangays' => $combined]);
    }

    public function storeBarangay(Request $request)
    {
        $validated = $request->validate([
            'name'         => ['required', 'string', 'max:200'],
            'municipality' => ['required', 'string', 'max:100'],
            'province'     => ['nullable', 'string', 'max:100'],
            'lat'          => ['nullable', 'numeric'],
            'lng'          => ['nullable', 'numeric'],
        ]);

        $brgy = \App\Models\Barangay::firstOrCreate(
            ['name' => $validated['name'], 'municipality' => $validated['municipality']],
            [
                'province'   => $validated['province'] ?? 'Pangasinan',
                'lat'        => $validated['lat'] ?? null,
                'lng'        => $validated['lng'] ?? null,
                'created_by' => auth()->id(),
            ]
        );

        return response()->json(['success' => true, 'barangay' => $brgy]);
    }
}
