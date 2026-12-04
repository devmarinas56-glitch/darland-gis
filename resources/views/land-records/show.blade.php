@php
    // A divided lot keeps the remaining piece of its land (Plot 1), so every lot counts
    $active   = $lots;
    $areaSqm  = (float) $active->sum('area');
    $date     = fn($d) => $d ? \Carbon\Carbon::parse($d)->timezone('Asia/Manila')->format('M j, Y') : '—';
    $dateTime = fn($d) => $d ? \Carbon\Carbon::parse($d)->timezone('Asia/Manila')->format('M j, Y g:i A') : '—';
    // Notes are saved as "free text | Brgy: … | Loc: … | Line: …"
    $noteParts = collect(explode('|', (string) $survey->notes))->map(fn($p) => trim($p))->filter();
    $details = []; $freeNotes = [];
    foreach ($noteParts as $p) {
        if (preg_match('/^(Brgy|Loc|Province|Line|Bearing|Distance|Lot ref|Claimant):\s*(.*)$/i', $p, $m)) $details[$m[1]] = $m[2];
        else $freeNotes[] = $p;
    }
    $labels = ['Brgy' => 'Barangay', 'Loc' => 'Location / address', 'Province' => 'Province', 'Line' => 'Boundary line', 'Bearing' => 'Bearing',
               'Distance' => 'Distance', 'Lot ref' => 'Lot reference no.', 'Claimant' => 'Tenant / claimant'];
    $mapUrl = route('land-records.map', $survey);
    $icon = function ($mime) {
        $m = (string) $mime;
        return str_starts_with($m, 'image/') ? 'fa-file-image' : (str_contains($m, 'pdf') ? 'fa-file-pdf'
            : (preg_match('/word|document/', $m) ? 'fa-file-word' : (preg_match('/sheet|excel/', $m) ? 'fa-file-excel' : 'fa-file')));
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $survey->lsn }} — Land Records</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #eef0f4; display: flex; min-height: 100vh; color: #222; }
.sidebar { width: 200px; background: #1a2744; display: flex; flex-direction: column; position: fixed; height: 100vh; left: 0; top: 0; z-index: 1000; }
.logo-section { padding: 20px 15px; display: flex; justify-content: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
.logo-section img { width: 50px; height: 50px; }
.nav-menu { flex: 1; padding: 15px 0; }
.nav-item { display: flex; align-items: center; padding: 14px 20px; color: rgba(255,255,255,0.7); text-decoration: none; gap: 12px; font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; }
.nav-item i { font-size: 16px; width: 18px; }
.nav-item:hover { background: rgba(255,255,255,0.1); color: white; }
.nav-item.active { background: rgba(255,255,255,0.15); color: white; }
.logout-section { padding: 15px; border-top: 1px solid rgba(255,255,255,0.1); }
.logout-btn { padding: 11px; background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.7); border-radius: 6px; display: flex; justify-content: center; gap: 8px; font-size: 13px; text-transform: uppercase; text-decoration: none; }
.main-content { flex: 1; margin-left: 200px; display: flex; flex-direction: column; min-width: 0; }
.top-bar { background: white; padding: 12px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
.crumbs { font-size: 12.5px; color: #888; }
.crumbs a { color: #1a2744; text-decoration: none; font-weight: 600; }
.user-avatar { width: 34px; height: 34px; border-radius: 50%; background: #1a2744; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
.content { padding: 20px 24px 40px; max-width: 1280px; width: 100%; }
.head { background: white; border-radius: 12px; padding: 18px 20px; box-shadow: 0 2px 10px rgba(0,0,0,.05); display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 16px; }
.head h1 { font-size: 22px; font-weight: 800; color: #1a2744; }
.head .who { font-size: 13.5px; color: #666; margin-top: 3px; }
.chips { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 9px; }
.chip { font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 10px; background: #eef2fb; color: #1a2744; }
.chip.green { background: #e8f5e9; color: #2e7d32; } .chip.orange { background: #fff3e0; color: #e65100; }
.actions { display: flex; gap: 8px; flex-wrap: wrap; }
.btn { display: inline-flex; align-items: center; gap: 7px; padding: 9px 15px; border-radius: 8px; border: none; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; font-family: inherit; }
.btn-navy { background: #1a2744; color: white; } .btn-navy:hover { background: #26386a; }
.btn-ghost { background: white; color: #1a2744; border: 1px solid #d6dbe8; } .btn-ghost:hover { background: #f5f7fc; }
.grid { display: grid; grid-template-columns: 1fr 1.4fr; gap: 16px; align-items: start; }
.card { background: white; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,.05); margin-bottom: 16px; overflow: hidden; }
.card h2 { font-size: 13px; font-weight: 800; color: #1a2744; padding: 13px 16px; border-bottom: 1px solid #f0f1f5; display: flex; align-items: center; gap: 8px; }
.card h2 .count { margin-left: auto; font-size: 11.5px; color: #999; font-weight: 600; }
.kv { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 16px; padding: 14px 16px; }
.kv div small { display: block; font-size: 10.5px; color: #999; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; margin-bottom: 2px; }
.kv div { font-size: 13.5px; font-weight: 600; color: #222; word-break: break-word; }
.kv .wide { grid-column: 1 / -1; }
.notes { margin: 0 16px 14px; background: #f8f9fb; border-radius: 8px; padding: 10px 12px; font-size: 13px; color: #444; white-space: pre-wrap; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
th { text-align: left; padding: 9px 14px; font-size: 10.5px; text-transform: uppercase; letter-spacing: .4px; color: #888; background: #fafafa; border-bottom: 1px solid #eee; }
th.n, td.n { text-align: right; }
td { padding: 10px 14px; border-bottom: 1px solid #f3f3f3; vertical-align: middle; }
tr.row { cursor: pointer; } tr.row:hover td { background: #f5f7fc; }
tr.sub td:first-child { padding-left: 30px; }
.lotno { font-weight: 800; color: #1a2744; text-decoration: none; }
.tag { font-size: 10.5px; font-weight: 700; padding: 2px 7px; border-radius: 8px; }
.files { padding: 10px 12px; }
.file { display: flex; gap: 11px; align-items: center; padding: 9px; border: 1px solid #eef0f4; border-radius: 10px; margin-bottom: 7px; text-decoration: none; color: inherit; }
.file:hover { border-color: #c5cde3; background: #f8f9fc; }
.thumb { width: 44px; height: 44px; border-radius: 8px; background: #eef2fb; display: flex; align-items: center; justify-content: center; color: #1a2744; font-size: 18px; flex-shrink: 0; }
.fname { font-size: 13px; font-weight: 700; color: #1a2744; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.fmeta { font-size: 11.5px; color: #999; margin-top: 1px; }
.empty { font-size: 13px; color: #aaa; padding: 14px 16px; }
.hint { font-size: 12px; color: #6b7592; background: #f5f7fc; border-radius: 8px; padding: 9px 12px; margin: 0 16px 14px; }
@media (max-width: 1000px) { .grid { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<aside class="sidebar">
    <div class="logo-section"><img src="{{ asset('images/Darlandicon.png') }}" alt="Logo"></div>
    <nav class="nav-menu">
        <a href="/dashboard"    class="nav-item"><i class="fas fa-home"></i><span>Dashboard</span></a>
        <a href="/map-viewer"   class="nav-item"><i class="fas fa-map"></i><span>Map Viewer</span></a>
        <a href="/land-records" class="nav-item active"><i class="fas fa-layer-group"></i><span>Land Records</span></a>
        @if($canEdit)<a href="{{ route('land-records.create') }}" class="nav-item"><i class="fas fa-draw-polygon"></i><span>Plotting Map</span></a>@endif
    </nav>
    <div class="logout-section"><a href="/logout" class="logout-btn"><i class="fas fa-sign-out-alt"></i><span>Log Out</span></a></div>
</aside>

<div class="main-content">
    <div class="top-bar">
        <div class="crumbs"><a href="{{ route('land-records.index') }}">Land Records</a> › <span>{{ $survey->lsn }}</span></div>
        <a href="/profile" style="display:flex;align-items:center;gap:8px;text-decoration:none">
            <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
            <div><div style="font-size:13px;font-weight:600;color:#333">{{ auth()->user()->name }}</div><div style="font-size:11px;color:#999">{{ strtoupper(auth()->user()->role) }}</div></div>
        </a>
    </div>

    <div class="content">
        @if(request('saved'))<div style="margin-bottom:14px;padding:11px 16px;border-radius:8px;font-size:13px;background:#e8f5e9;color:#2e7d32;border:1px solid #c8e6c9"><i class="fas fa-check-circle"></i> Land record saved.</div>@endif

        <div class="head">
            <div>
                <h1>{{ $survey->lsn }}</h1>
                <div class="who"><i class="fas fa-user" style="color:#9aa3b8;margin-right:5px"></i>{{ $survey->original_owner }}@if($survey->municipality) · {{ $survey->municipality }}@endif</div>
                <div class="chips">
                    <span class="chip">{{ $active->count() }} lot{{ $active->count() == 1 ? '' : 's' }}</span>
                    <span class="chip green">{{ number_format($areaSqm / 10000, 4) }} ha</span>
                    <span class="chip"><i class="fas fa-paperclip"></i> {{ $files->count() + $lots->sum('attachments_count') }} files</span>
                    @if($lots->contains('is_divided', true))<span class="chip orange"><i class="fas fa-cut"></i> Has divided lots</span>@endif
                </div>
            </div>
            <div class="actions">
                <a class="btn btn-ghost" href="/map-viewer{{ $active->first() ? '?lot=' . $active->first()->id : '' }}"><i class="fas fa-map"></i> Show on Map Viewer</a>
                <a class="btn btn-navy" href="{{ $mapUrl }}"><i class="fas fa-draw-polygon"></i> {{ $canEdit ? 'Open plotting map' : 'View plotting map' }}</a>
            </div>
        </div>

        <div class="grid">
            <div>
                <div class="card">
                    <h2><i class="fas fa-file-alt"></i> Record details</h2>
                    <div class="kv">
                        <div><small>LSN (survey number)</small>{{ $survey->lsn }}</div>
                        <div><small>Original owner</small>{{ $survey->original_owner ?: '—' }}</div>
                        <div><small>Municipality / city</small>{{ $survey->municipality ?: '—' }}</div>
                        <div><small>Date registered</small>{{ $survey->date_registered ? \Carbon\Carbon::parse($survey->date_registered)->format('M j, Y') : '—' }}</div>
                        @foreach($labels as $k => $label)
                            @if(!empty($details[$k]))<div class="{{ in_array($k, ['Loc', 'Claimant']) ? 'wide' : '' }}"><small>{{ $label }}</small>{{ $details[$k] }}</div>@endif
                        @endforeach
                        <div><small>Lots</small>{{ $active->count() }}</div>
                        <div><small>Total area</small>{{ number_format($areaSqm, 2) }} sqm</div>
                        <div><small>Posted by</small>{{ $postedBy ?? 'Not recorded' }}</div>
                        <div><small>Posted on</small>{{ $date($survey->created_at) }}</div>
                        <div class="wide"><small>Last updated</small>{{ $dateTime($survey->updated_at) }}</div>
                    </div>
                    @if($freeNotes)<div class="notes">{{ implode("\n", $freeNotes) }}</div>@endif
                    @if($canEdit)<div class="hint"><i class="fas fa-pen"></i> To change these details, draw or reshape lots, divide a lot or attach files, open the <a href="{{ $mapUrl }}" style="color:#1a2744;font-weight:700">plotting map</a>.</div>@endif
                </div>

                <div class="card">
                    <h2><i class="fas fa-folder-open"></i> Files for the whole record <span class="count">{{ $files->count() }}</span></h2>
                    <div class="files">
                        @forelse($files as $f)
                        <a class="file" href="/api/attachments/{{ $f->id }}/download" target="_blank" rel="noopener">
                            <div class="thumb"><i class="fas {{ $icon($f->mime_type) }}"></i></div>
                            <div style="min-width:0;flex:1">
                                <div class="fname">{{ $f->original_name }}</div>
                                <div class="fmeta">{{ $f->file_size_label }} · {{ $date($f->created_at) }}{{ $f->uploader ? ' · ' . $f->uploader->name : '' }}</div>
                            </div>
                        </a>
                        @empty
                        <div class="empty" style="padding:6px 4px">No files attached to the whole record. Files for a single plot are on that plot's page.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="card">
                <h2><i class="fas fa-th-large"></i> Plots <span class="count">{{ $lots->count() }}</span></h2>
                @if($lots->isEmpty())
                    <div class="empty">This record has no plots yet. Draw them on the plotting map.</div>
                @else
                <table>
                    <thead><tr><th>Lot</th><th>Owner</th><th class="n">Area</th><th>Land type</th><th class="n">Files</th><th></th></tr></thead>
                    <tbody>
                    @php
                        $children = $lots->groupBy('parent_lot_id');
                        $rows = function ($parentId, $depth) use (&$rows, $children) {
                            $out = [];
                            foreach ($children->get($parentId, collect()) as $l) { $out[] = [$l, $depth]; $out = array_merge($out, $rows($l->id, $depth + 1)); }
                            return $out;
                        };
                        $ordered = $rows(null, 0);
                        // lots whose parent is missing still get listed
                        $listed = collect($ordered)->map(fn($r) => $r[0]->id);
                        foreach ($lots as $l) if (!$listed->contains($l->id)) $ordered[] = [$l, 0];
                    @endphp
                    @foreach($ordered as [$l, $depth])
                    @php
                        $divided = $l->is_divided || $lots->contains('parent_lot_id', $l->id);
                        $url = route('land-records.plot', [$survey, $l]);
                    @endphp
                    <tr class="row {{ $depth ? 'sub' : '' }}" onclick="location.href='{{ $url }}'">
                        <td style="padding-left:{{ 14 + $depth * 18 }}px">
                            <a class="lotno" href="{{ $url }}">Lot {{ $l->lot_number }}</a>
                            @if($divided)<span class="tag" style="background:#fff3e0;color:#e65100">divided</span>@endif
                            @if($l->parent_lot_id)<span class="tag" style="background:#f3e5f5;color:#7b1fa2">sub-lot</span>@endif
                        </td>
                        <td>{{ $l->owner_name ?: '—' }}</td>
                        <td class="n">{{ number_format((float) $l->area) }} sqm<div style="font-size:11px;color:#999">{{ number_format((float) $l->area / 10000, 4) }} ha</div></td>
                        <td>{{ $l->land_type ? ucwords(str_replace('_', ' ', $l->land_type)) : '—' }}</td>
                        <td class="n">{{ $l->attachments_count ?: '—' }}</td>
                        <td class="n"><a href="{{ $url }}" style="color:#1a2744;font-weight:700;text-decoration:none;white-space:nowrap">Open <i class="fas fa-arrow-right"></i></a></td>
                    </tr>
                    @endforeach
                    </tbody>
                </table>
                @endif
            </div>
        </div>
    </div>
</div>
</body>
</html>
