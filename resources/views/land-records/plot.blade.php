@php
    $areaHa   = (float) $lot->area / 10000;
    $landType = $lot->land_type ? ucwords(str_replace('_', ' ', $lot->land_type)) : '—';
    $date     = fn($d) => $d ? \Carbon\Carbon::parse($d)->timezone('Asia/Manila')->format('M j, Y') : '—';
    $dateTime = fn($d) => $d ? \Carbon\Carbon::parse($d)->timezone('Asia/Manila')->format('M j, Y g:i A') : '—';
    // A divided lot keeps the remaining piece of its land (Plot 1), so every lot counts
    $active   = $lots;
    $others   = $active->where('id', '!=', $lot->id)->values();
    $editUrl  = route('land-records.map', $survey) . '?lot=' . $lot->id;
    $mapLots  = $lots->map(fn($l) => ['id' => $l->id, 'n' => $l->lot_number, 'owner' => $l->owner_name, 'polygons' => json_decode($l->polygons ?: '[]', true) ?: [],
                                      'divided' => (bool) ($l->is_divided || $lots->contains('parent_lot_id', $l->id))])->values();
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
<title>{{ $survey->lsn }} · Lot {{ $lot->lot_number }} — DarLand GIS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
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
.crumbs a:hover { text-decoration: underline; }
.user-avatar { width: 34px; height: 34px; border-radius: 50%; background: #1a2744; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
.content { padding: 20px 24px 40px; max-width: 1280px; width: 100%; }
.head { background: white; border-radius: 12px; padding: 18px 20px; box-shadow: 0 2px 10px rgba(0,0,0,.05); display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 16px; }
.head h1 { font-size: 22px; font-weight: 800; color: #1a2744; }
.head .who { font-size: 13.5px; color: #666; margin-top: 3px; }
.chips { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 9px; }
.chip { font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 10px; background: #eef2fb; color: #1a2744; }
.chip.orange { background: #fff3e0; color: #e65100; } .chip.purple { background: #f3e5f5; color: #7b1fa2; } .chip.green { background: #e8f5e9; color: #2e7d32; }
.actions { display: flex; gap: 8px; flex-wrap: wrap; }
.btn { display: inline-flex; align-items: center; gap: 7px; padding: 9px 15px; border-radius: 8px; border: none; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; font-family: inherit; }
.btn-navy { background: #1a2744; color: white; } .btn-navy:hover { background: #26386a; }
.btn-ghost { background: white; color: #1a2744; border: 1px solid #d6dbe8; } .btn-ghost:hover { background: #f5f7fc; }
.grid { display: grid; grid-template-columns: 1fr 1.15fr; gap: 16px; align-items: start; }
.card { background: white; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,.05); margin-bottom: 16px; overflow: hidden; }
.card h2 { font-size: 13px; font-weight: 800; color: #1a2744; padding: 13px 16px; border-bottom: 1px solid #f0f1f5; display: flex; align-items: center; gap: 8px; }
.card h2 .count { margin-left: auto; font-size: 11.5px; color: #999; font-weight: 600; }
.kv { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 16px; padding: 14px 16px; }
.kv div small { display: block; font-size: 10.5px; color: #999; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; margin-bottom: 2px; }
.kv div { font-size: 13.5px; font-weight: 600; color: #222; word-break: break-word; }
.kv .wide { grid-column: 1 / -1; }
.notes { margin: 0 16px 14px; background: #f8f9fb; border-radius: 8px; padding: 10px 12px; font-size: 13px; color: #444; white-space: pre-wrap; }
#plotMap { height: 380px; }
.map-note { font-size: 11.5px; color: #888; padding: 8px 16px; border-top: 1px solid #f0f1f5; }
.files { padding: 10px 12px; }
.file { display: flex; gap: 11px; align-items: center; padding: 9px; border: 1px solid #eef0f4; border-radius: 10px; margin-bottom: 7px; text-decoration: none; color: inherit; }
.file:hover { border-color: #c5cde3; background: #f8f9fc; }
.thumb { width: 52px; height: 52px; border-radius: 8px; background: #eef2fb; display: flex; align-items: center; justify-content: center; color: #1a2744; font-size: 20px; flex-shrink: 0; overflow: hidden; }
.thumb img { width: 100%; height: 100%; object-fit: cover; }
.fname { font-size: 13px; font-weight: 700; color: #1a2744; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.fmeta { font-size: 11.5px; color: #999; margin-top: 1px; }
.frem { font-size: 12px; color: #555; margin-top: 3px; }
.flag { font-size: 10px; font-weight: 800; color: #c62828; background: #ffebee; border-radius: 8px; padding: 1px 6px; margin-left: 5px; }
.empty { font-size: 13px; color: #aaa; padding: 14px 16px; }
.plots a { display: flex; justify-content: space-between; gap: 10px; padding: 9px 16px; border-top: 1px solid #f4f5f8; text-decoration: none; color: #333; font-size: 13px; }
.plots a:first-child { border-top: none; }
.plots a:hover { background: #f5f7fc; }
.plots b { color: #1a2744; } .plots span { color: #999; white-space: nowrap; }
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
        @if(!in_array(auth()->user()->role, ['monitoring', 'fms']))<a href="{{ route('land-records.create') }}" class="nav-item"><i class="fas fa-draw-polygon"></i><span>Plotting Map</span></a>@endif
    </nav>
    <div class="logout-section"><a href="/logout" class="logout-btn"><i class="fas fa-sign-out-alt"></i><span>Log Out</span></a></div>
</aside>

<div class="main-content">
    <div class="top-bar">
        <div class="crumbs">
            <a href="{{ route('land-records.index') }}">Land Records</a> ›
            <a href="{{ route('land-records.show', $survey) }}">{{ $survey->lsn }}</a> ›
            <span>Lot {{ $lot->lot_number }}</span>
        </div>
        <a href="/profile" style="display:flex;align-items:center;gap:8px;text-decoration:none">
            <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
            <div><div style="font-size:13px;font-weight:600;color:#333">{{ auth()->user()->name }}</div><div style="font-size:11px;color:#999">{{ strtoupper(auth()->user()->role) }}</div></div>
        </a>
    </div>

    <div class="content">
        <div class="head">
            <div>
                <h1>{{ $survey->lsn }} · Lot {{ $lot->lot_number }}</h1>
                <div class="who"><i class="fas fa-user" style="color:#9aa3b8;margin-right:5px"></i>{{ $lot->owner_name ?: 'No owner yet' }}@if($survey->municipality) · {{ $survey->municipality }}@endif</div>
                <div class="chips">
                    <span class="chip">{{ $landType }}</span>
                    <span class="chip green">{{ number_format($areaHa, 4) }} ha</span>
                    @if($children->isNotEmpty())<span class="chip orange">Divided into {{ $children->count() }} lots</span>@endif
                    @if($parent)<span class="chip purple">Part of Lot {{ $parent->lot_number }}</span>@endif
                    <span class="chip"><i class="fas fa-paperclip"></i> {{ $files->count() }} file{{ $files->count() == 1 ? '' : 's' }}</span>
                </div>
            </div>
            <div class="actions">
                <a class="btn btn-ghost" href="/map-viewer?lot={{ $lot->id }}"><i class="fas fa-map"></i> Show on Map Viewer</a>
                @if($canEdit)<a class="btn btn-navy" href="{{ $editUrl }}"><i class="fas fa-pen"></i> Edit on Plotting Map</a>@endif
            </div>
        </div>

        <div class="grid">
            <div>
                <div class="card">
                    <h2><i class="fas fa-draw-polygon"></i> Plot details</h2>
                    <div class="kv">
                        <div><small>Lot number</small>{{ $lot->lot_number }}</div>
                        <div><small>Lot owner</small>{{ $lot->owner_name ?: '—' }}</div>
                        <div><small>Area</small>{{ number_format((float) $lot->area, 2) }} sqm</div>
                        <div><small>Hectares</small>{{ number_format($areaHa, 4) }} ha</div>
                        <div><small>Land type</small>{{ $landType }}</div>
                        <div><small>Added</small>{{ $date($lot->created_at) }}</div>
                        @if($parent)<div><small>Divided from</small><a href="{{ route('land-records.plot', [$survey, $parent]) }}" style="color:#1a2744">Lot {{ $parent->lot_number }}</a></div>@endif
                        @if($lot->divided_at)<div><small>Divided</small>{{ $dateTime($lot->divided_at) }}{{ $dividedBy ? ' by ' . $dividedBy : '' }}</div>@endif
                        <div><small>Last updated</small>{{ $dateTime($lot->updated_at) }}</div>
                    </div>
                    @if($lot->notes)<div class="notes">{{ $lot->notes }}</div>@endif
                </div>

                <div class="card">
                    <h2><i class="fas fa-file-alt"></i> Land record</h2>
                    <div class="kv">
                        <div><small>LSN</small><a href="{{ route('land-records.show', $survey) }}" style="color:#1a2744">{{ $survey->lsn }}</a></div>
                        <div><small>Original owner</small>{{ $survey->original_owner ?: '—' }}</div>
                        <div><small>Municipality</small>{{ $survey->municipality ?: '—' }}</div>
                        <div><small>Date registered</small>{{ $survey->date_registered ? \Carbon\Carbon::parse($survey->date_registered)->format('M j, Y') : '—' }}</div>
                        <div><small>Lots in record</small>{{ $active->count() }}</div>
                        <div><small>Record area</small>{{ number_format((float) $active->sum('area'), 2) }} sqm</div>
                        <div><small>Posted by</small>{{ $postedBy ?? 'Not recorded' }}</div>
                        <div><small>Posted on</small>{{ $date($survey->created_at) }}</div>
                    </div>
                    @if($survey->notes)<div class="notes">{{ $survey->notes }}</div>@endif
                </div>

                @if($children->isNotEmpty())
                <div class="card">
                    <h2><i class="fas fa-object-ungroup"></i> Lots made from this plot <span class="count">{{ $children->count() }}</span></h2>
                    <div class="plots">
                        @foreach($children as $c)
                        <a href="{{ route('land-records.plot', [$survey, $c]) }}"><b>Lot {{ $c->lot_number }}</b><div style="flex:1">{{ $c->owner_name }}</div><span>{{ number_format((float) $c->area) }} sqm</span></a>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="card">
                    <h2><i class="fas fa-th-large"></i> Other plots in {{ $survey->lsn }} <span class="count">{{ $others->count() }}</span></h2>
                    <div class="plots">
                        @forelse($others as $o)
                        <a href="{{ route('land-records.plot', [$survey, $o]) }}"><b>Lot {{ $o->lot_number }}</b><div style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $o->owner_name }}</div><span>{{ number_format((float) $o->area) }} sqm</span></a>
                        @empty
                        <div class="empty">This is the only plot in the record.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div>
                <div class="card">
                    <h2><i class="fas fa-map-marked-alt"></i> Location</h2>
                    <div id="plotMap"></div>
                    <div class="map-note"><span style="display:inline-block;width:10px;height:10px;background:#ff6d00;border-radius:2px;margin-right:5px"></span>This plot
                        <span style="display:inline-block;width:10px;height:10px;background:#2979ff;border-radius:2px;margin:0 5px 0 14px"></span>Other plots in the record (click one to open it)</div>
                </div>

                <div class="card">
                    <h2><i class="fas fa-paperclip"></i> Plot files <span class="count">{{ $files->count() }}</span></h2>
                    <div class="files">
                        @forelse($files as $f)
                        @php $url = '/api/attachments/' . $f->id . '/download'; @endphp
                        <a class="file" href="{{ $url }}" target="_blank" rel="noopener">
                            <div class="thumb">@if(str_starts_with((string) $f->mime_type, 'image/'))<img src="{{ $url }}" alt="" loading="lazy">@else<i class="fas {{ $icon($f->mime_type) }}"></i>@endif</div>
                            <div style="min-width:0;flex:1">
                                <div class="fname">{{ $f->original_name }}@if($f->needs_correction)<span class="flag">Needs correction</span>@endif</div>
                                <div class="fmeta">{{ $f->file_size_label }} · {{ $dateTime($f->created_at) }}{{ $f->uploader ? ' · ' . $f->uploader->name : '' }}</div>
                                @if($f->remarks)<div class="frem">{{ $f->remarks }}</div>@endif
                            </div>
                        </a>
                        @empty
                        <div class="empty" style="padding:6px 4px">No files attached to this plot.</div>
                        @endforelse
                    </div>
                </div>

                @if($recordFiles->isNotEmpty())
                <div class="card">
                    <h2><i class="fas fa-folder-open"></i> Files for the whole record <span class="count">{{ $recordFiles->count() }}</span></h2>
                    <div class="files">
                        @foreach($recordFiles as $f)
                        @php $url = '/api/attachments/' . $f->id . '/download'; @endphp
                        <a class="file" href="{{ $url }}" target="_blank" rel="noopener">
                            <div class="thumb"><i class="fas {{ $icon($f->mime_type) }}"></i></div>
                            <div style="min-width:0;flex:1">
                                <div class="fname">{{ $f->original_name }}</div>
                                <div class="fmeta">{{ $f->file_size_label }} · {{ $date($f->created_at) }}{{ $f->uploader ? ' · ' . $f->uploader->name : '' }}</div>
                            </div>
                        </a>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    const LOTS = @json($mapLots);
    const CURRENT = {{ $lot->id }};
    const BASE = @json(url('/land-records/' . $survey->id . '/plots'));
    const map = L.map('plotMap', { zoomControl: true }).setView([15.9754, 120.5701], 13);   // a view must exist before shapes are added
    L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', { attribution: 'Tiles &copy; Esri', maxZoom: 20 }).addTo(map);
    let mine = null; const all = [];
    LOTS.forEach(l => {
        (l.polygons || []).forEach(poly => {
            if (!poly || poly.length < 3) return;
            const pts = poly.map(p => Array.isArray(p) ? [p[0], p[1]] : [p.lat, p.lng]);
            const isMine = l.id === CURRENT;
            const layer = L.polygon(pts, isMine ? { color: '#ff6d00', fillColor: '#ff6d00', fillOpacity: 0.35, weight: 3 }
                                                : { color: '#2979ff', fillColor: '#2979ff', fillOpacity: 0.12, weight: 1.5 }).addTo(map);
            layer.bindTooltip('Lot ' + l.n + (l.owner ? ' · ' + l.owner : ''), { sticky: true });
            if (!isMine) layer.on('click', () => { location.href = BASE + '/' + l.id; });
            all.push(layer);
            if (isMine) mine = mine ? mine.concat([layer]) : [layer];
        });
    });
    if (mine) { mine.forEach(m => m.bringToFront()); map.fitBounds(L.featureGroup(mine).getBounds(), { padding: [50, 50], maxZoom: 18 }); }
    else if (all.length) map.fitBounds(L.featureGroup(all).getBounds(), { padding: [30, 30] });
})();
</script>
</body>
</html>
