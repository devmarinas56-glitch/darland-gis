<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Land Records — DarLand GIS</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #e8e8e8; display: flex; min-height: 100vh; }
.sidebar { width: 200px; background: #1a2744; display: flex; flex-direction: column; position: fixed; height: 100vh; left: 0; top: 0; z-index: 1000; overflow: hidden; }
.logo-section { padding: 20px 15px; display: flex; align-items: center; justify-content: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
.logo-section img { width: 50px; height: 50px; }
.nav-menu { flex: 1; padding: 15px 0; }
.nav-item { display: flex; align-items: center; padding: 14px 20px; color: rgba(255,255,255,0.7); text-decoration: none; gap: 12px; font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; transition: all .15s; }
.nav-item i { font-size: 16px; width: 18px; }
.nav-item:hover { background: rgba(255,255,255,0.1); color: white; }
.nav-item.active { background: rgba(255,255,255,0.15); color: white; }
.logout-section { padding: 15px; border-top: 1px solid rgba(255,255,255,0.1); }
.logout-btn { width: 100%; padding: 11px; background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.7); border-radius: 6px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 13px; text-transform: uppercase; text-decoration: none; }
.logout-btn:hover { background: rgba(255,255,255,0.2); color: white; }
.main-content { flex: 1; margin-left: 200px; display: flex; flex-direction: column; min-height: 100vh; }
.top-bar { background: white; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 4px rgba(0,0,0,0.08); }
.page-title { font-size: 16px; font-weight: 700; color: #1a2744; }
.user-avatar { width: 34px; height: 34px; border-radius: 50%; background: #1a2744; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
.user-name { font-size: 13px; font-weight: 600; color: #333; }
.user-role-label { font-size: 11px; color: #999; }
.content { padding: 20px 24px 40px; }
.stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 16px; }
.stat { background: white; border-radius: 10px; padding: 14px 16px; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
.stat .n { font-size: 24px; font-weight: 800; color: #1a2744; }
.stat .l { font-size: 12px; color: #888; font-weight: 600; }
.card { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
.bar { display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; padding: 14px 16px; border-bottom: 1px solid #f0f0f0; }
.in, .sel { padding: 8px 11px; border: 1.5px solid #e0e0e0; border-radius: 7px; font-size: 13px; font-family: inherit; background: white; }
.in:focus, .sel:focus { outline: none; border-color: #1a2744; }
.btn { display: inline-flex; align-items: center; gap: 7px; padding: 9px 16px; border-radius: 7px; border: none; font-size: 13px; font-weight: 700; cursor: pointer; text-decoration: none; font-family: inherit; }
.btn-navy { background: #1a2744; color: white; } .btn-navy:hover { background: #26386a; }
.btn-ghost { background: white; color: #444; border: 1px solid #ddd; }
table { width: 100%; border-collapse: collapse; font-size: 13px; }
th { text-align: left; padding: 10px 14px; font-size: 10.5px; text-transform: uppercase; letter-spacing: .4px; color: #888; background: #fafafa; border-bottom: 1px solid #eee; }
th.n, td.n { text-align: right; }
td { padding: 11px 14px; border-bottom: 1px solid #f3f3f3; vertical-align: middle; }
tr.row { cursor: pointer; transition: background .12s; }
tr.row:hover td { background: #f5f7fc; }
.lsn { font-weight: 800; color: #1a2744; }
.sub { font-size: 11.5px; color: #999; margin-top: 2px; }
.chip { display: inline-block; padding: 2px 8px; border-radius: 9px; font-size: 11px; font-weight: 700; background: #eef2fb; color: #1a2744; }
.open { color: #1a2744; font-weight: 700; text-decoration: none; white-space: nowrap; }
.empty { padding: 40px; text-align: center; color: #999; font-size: 13px; }
.alert { margin-bottom: 14px; padding: 11px 16px; border-radius: 8px; font-size: 13px; background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
.hint { font-size: 12px; color: #888; padding: 10px 16px; }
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
    <div class="logout-section">
        <a href="/logout" class="logout-btn"><i class="fas fa-sign-out-alt"></i><span>Log Out</span></a>
    </div>
</aside>

<div class="main-content">
    <div class="top-bar">
        <div class="page-title"><i class="fas fa-layer-group" style="margin-right:6px"></i>Land Records</div>
        <a href="/profile" style="display:flex;align-items:center;gap:8px;text-decoration:none">
            <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
            <div><div class="user-name">{{ auth()->user()->name }}</div><div class="user-role-label">{{ strtoupper(auth()->user()->role) }}</div></div>
        </a>
    </div>

    <div class="content">
        @if(request('deleted'))<div class="alert"><i class="fas fa-check-circle"></i> Land record "{{ request('deleted') }}" was deleted.</div>@endif

        <div class="stats">
            <div class="stat"><div class="n">{{ number_format($stats['records']) }}</div><div class="l">Land records</div></div>
            <div class="stat"><div class="n">{{ number_format($stats['lots']) }}</div><div class="l">Lots</div></div>
            <div class="stat"><div class="n">{{ number_format($stats['area'] / 10000, 2) }}</div><div class="l">Hectares ({{ number_format($stats['area']) }} sqm)</div></div>
            <div class="stat"><div class="n">{{ $stats['munis'] }}</div><div class="l">Municipalities</div></div>
        </div>

        <div class="card">
            <form class="bar" method="GET" action="{{ route('land-records.index') }}">
                <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                    <input class="in" type="search" name="q" value="{{ $q }}" placeholder="Search LSN, owner, lot owner, municipality…" style="min-width:300px">
                    <select class="sel" name="municipality" onchange="this.form.submit()">
                        <option value="">All municipalities</option>
                        @foreach($municipalities as $m)<option value="{{ $m }}" @selected($muni === $m)>{{ $m }}</option>@endforeach
                    </select>
                    <button class="btn btn-ghost"><i class="fas fa-search"></i> Search</button>
                    @if($q !== '' || $muni !== '')<a class="btn btn-ghost" href="{{ route('land-records.index') }}">Clear</a>@endif
                </div>
                @if(!in_array(auth()->user()->role, ['monitoring', 'fms']))
                <a class="btn btn-navy" href="{{ route('land-records.create') }}"><i class="fas fa-plus"></i> New land record</a>
                @endif
            </form>
            <div class="hint"><i class="fas fa-hand-pointer"></i> Select a land record to open its own page with its complete details, editing and its map.
                Showing {{ $surveys->count() }} of {{ $stats['records'] }}.</div>
            @if($surveys->isEmpty())
            <div class="empty"><i class="fas fa-folder-open" style="font-size:26px;display:block;margin-bottom:8px;color:#ccc"></i>
                {{ $stats['records'] ? 'No land records match your search.' : 'No land records yet.' }}</div>
            @else
            <table>
                <thead><tr><th>LSN</th><th>Original owner</th><th>Municipality</th><th class="n">Lots</th><th class="n">Area</th><th>Date registered</th><th class="n">Files</th><th></th></tr></thead>
                <tbody>
                @foreach($surveys as $s)
                @php $act = $active($s); $area = $act->sum('area'); $url = route('land-records.show', $s); @endphp
                <tr class="row" onclick="location.href='{{ $url }}'">
                    <td><a class="lsn" href="{{ $url }}" style="text-decoration:none">{{ $s->lsn }}</a></td>
                    <td>{{ $s->original_owner }}
                        @php $owners = $act->pluck('owner_name')->filter()->unique()->reject(fn($o) => $o === $s->original_owner); @endphp
                        @if($owners->isNotEmpty())<div class="sub">Lot owners: {{ \Illuminate\Support\Str::limit($owners->implode(', '), 70) }}</div>@endif
                    </td>
                    <td>{{ $s->municipality ?: '—' }}</td>
                    <td class="n"><span class="chip">{{ $act->count() }}</span></td>
                    <td class="n">{{ number_format($area) }} sqm<div class="sub">{{ number_format($area / 10000, 3) }} ha</div></td>
                    <td>{{ $s->date_registered ? \Carbon\Carbon::parse($s->date_registered)->format('M j, Y') : '—' }}</td>
                    <td class="n">{{ $s->attachments_count ?: '—' }}</td>
                    <td class="n"><a class="open" href="{{ $url }}">Open <i class="fas fa-arrow-right"></i></a></td>
                </tr>
                @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>
</div>
</body>
</html>
