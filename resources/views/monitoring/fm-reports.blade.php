@php $active='fm-reports'; $pageTitle='Reporting Performance'; $pageSubtitle='Quarterly E-BAR compliance per office and the status of each consolidated report.' @endphp
@extends('monitoring._layout')
@section('content')
@include('monitoring._fm-styles')
@include('monitoring._fm-error')

<form method="GET" action="{{ route('monitoring.fm-reports') }}" style="display:flex;gap:8px;align-items:center;margin-bottom:16px">
    <label style="font-size:12px;font-weight:700;color:#666">Year</label>
    <select name="year" class="filter-select" onchange="this.form.submit()">
        @foreach(($years ?? collect([$year])) as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach
    </select>
</form>

@if(empty($fmError))
@php
    $officeCount = count(\App\Support\FmMonitor::OFFICES);
    $allReports = collect($offices)->sum('reports');
    $onTime = collect($offices)->sum('on_time');
    $late = collect($offices)->sum('late');
    $rate = ($onTime + $late) ? round($onTime / ($onTime + $late) * 100) : null;
    $finals = collect($quarters)->filter(fn($q) => $q['report'] && $q['report']->status === 'final')->count();
@endphp

<div class="stat-row">
    <div class="stat-card blue"><div class="sc-label">{{ $year }} E-BAR Reports</div><div class="sc-val">{{ $allReports }}</div></div>
    <div class="stat-card green"><div class="sc-label">On-time Rate</div><div class="sc-val" style="color:#2e7d32">{{ $rate === null ? '—' : $rate . '%' }}</div></div>
    <div class="stat-card red"><div class="sc-label">Late Submissions</div><div class="sc-val" style="color:#c62828">{{ $late }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Final Consolidated Reports</div><div class="sc-val" style="color:#e65100">{{ $finals }} / 4</div></div>
</div>

<div class="card">
    <div class="card-hdr"><div class="card-hdr-title"><i class="fas fa-layer-group" style="color:#1a3d1a;margin-right:7px"></i>Quarterly Consolidated Report — {{ $year }}</div><div class="card-hdr-sub">The Planning Office finalises a quarter's institutional report after the office reports are registered.</div></div>
    <table class="mon-table">
        <thead><tr><th>Quarter</th><th>Offices Submitted</th><th>Offices Registered</th><th>Returned (open)</th><th>Late</th><th>Consolidated Report</th><th>Finalised</th></tr></thead>
        <tbody>
        @foreach($quarters as $q => $r)
            <tr>
                <td style="font-weight:700;color:#1a3d1a">Q{{ $q }} {{ $year }}</td>
                <td>{{ $r['submitted'] }} / {{ $officeCount }}</td>
                <td><span style="font-weight:700;color:{{ $r['registered'] == $officeCount ? '#2e7d32' : '#333' }}">{{ $r['registered'] }} / {{ $officeCount }}</span></td>
                <td style="color:{{ $r['returned'] ? '#c62828' : '#999' }};font-weight:700">{{ $r['returned'] }}</td>
                <td style="color:{{ $r['late'] ? '#c62828' : '#999' }};font-weight:700">{{ $r['late'] }}</td>
                <td>@if($r['report'] && $r['report']->status === 'final')<span class="st st-final">Final</span>@elseif($r['submitted'])<span class="st st-draft">Draft</span>@else<span style="color:#bbb">No reports yet</span>@endif</td>
                <td style="font-size:12px">@if($r['report'] && $r['report']->status === 'final'){{ $r['report']->finalized_at?->format('M j, Y g:i A') }}<div class="fm-note">{{ $r['report']->finalized_by_name }}</div>@if($r['report']->note)<div class="fm-note">{{ \Illuminate\Support\Str::limit($r['report']->note, 60) }}</div>@endif @else — @endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-hdr"><div class="card-hdr-title"><i class="fas fa-building" style="color:#1a3d1a;margin-right:7px"></i>Office Submission Compliance — {{ $year }}</div><div class="card-hdr-sub">Deadline: the {{ \App\Support\FmMonitor::DAY }}th of the month (or the quarter's last {{ \App\Support\FmMonitor::DAY }}th for reports sent after the quarter ended).</div></div>
    <div style="overflow-x:auto">
    <table class="mon-table">
        <thead><tr><th>Office</th><th style="text-align:center">Reports</th><th style="text-align:center">On Time</th><th style="text-align:center">Late</th><th style="text-align:center">Avg. Days Late</th><th style="text-align:center">Times Returned</th><th style="text-align:center">Registered</th><th style="text-align:center">Evidence</th><th style="text-align:center">KPIs / Targets Set</th><th style="min-width:140px">On-time Rate</th></tr></thead>
        <tbody>
        @foreach($offices as $p => $o)
            @php $r = $o['on_time_rate']; $c = $r === null ? '#bbb' : ($r >= 75 ? '#2e7d32' : ($r >= 50 ? '#f59e0b' : '#e53935')); @endphp
            <tr>
                <td><span class="fm-office">{{ $o['office'] }}</span><div class="fm-note">{{ $o['name'] }}</div></td>
                <td style="text-align:center;font-weight:700">{{ $o['reports'] }}</td>
                <td style="text-align:center;font-weight:700;color:#2e7d32">{{ $o['on_time'] }}</td>
                <td style="text-align:center;font-weight:700;color:{{ $o['late'] ? '#c62828' : '#999' }}">{{ $o['late'] }}</td>
                <td style="text-align:center">{{ $o['late'] ? $o['avg_late'] : '—' }}</td>
                <td style="text-align:center;color:{{ $o['returned'] ? '#c62828' : '#999' }}">{{ $o['returned'] }}</td>
                <td style="text-align:center">{{ $o['registered'] }}</td>
                <td style="text-align:center">{{ $o['evidence'] }}</td>
                <td style="text-align:center;font-size:12px">{{ $kpis[$p] ?? 0 }} / {{ $targets[$p] ?? 0 }}</td>
                <td><div class="prog-row" style="margin:0"><div class="prog-track"><div class="prog-fill" style="background:{{ $c }};width:{{ $r ?? 0 }}%"></div></div><div class="prog-pct" style="width:40px">{{ $r === null ? '—' : $r . '%' }}</div></div></td>
            </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endif
@endsection
