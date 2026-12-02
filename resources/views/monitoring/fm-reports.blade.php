@php $active='fm-reports'; $pageTitle='FM Reports'; $pageSubtitle='Performance indicators and submission breakdown by program.' @endphp
@extends('monitoring._layout')
@section('content')

@if($fmStats)
<div class="stat-row">
    <div class="stat-card blue"><div class="sc-label">Total Reports</div><div class="sc-val">{{ $fmStats['total_reports'] }}</div></div>
    <div class="stat-card green"><div class="sc-label">Approved</div><div class="sc-val" style="color:#2e7d32">{{ $fmStats['approved'] }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Submitted</div><div class="sc-val" style="color:#f59e0b">{{ $fmStats['submitted'] }}</div></div>
    <div class="stat-card red"><div class="sc-label">Returned</div><div class="sc-val" style="color:#e53935">{{ $fmStats['returned'] }}</div></div>
</div>

@if(!empty($fmStats['by_program']))
<div class="card" style="margin-bottom:20px">
    <div class="card-hdr">
        <div class="card-hdr-title"><i class="fas fa-tachometer-alt" style="color:#1565c0;margin-right:7px"></i>Submissions by Program</div>
    </div>
    <div style="overflow-x:auto">
        <table class="mon-table">
            <thead><tr>
                <th>Program</th><th style="text-align:center">Total</th>
                <th style="text-align:center;color:#2e7d32">Approved</th>
                <th style="text-align:center;color:#f59e0b">Submitted</th>
                <th style="text-align:center;color:#e53935">Returned</th>
                <th>Progress</th>
            </tr></thead>
            <tbody>
            @foreach($fmStats['by_program'] as $p)
            @php $pct = $p->total > 0 ? round($p->approved / $p->total * 100) : 0; @endphp
            <tr>
                <td style="font-weight:700;text-transform:uppercase">{{ $p->program }}</td>
                <td style="text-align:center;font-weight:700">{{ $p->total }}</td>
                <td style="text-align:center;font-weight:700;color:#2e7d32">{{ $p->approved }}</td>
                <td style="text-align:center;font-weight:700;color:#f59e0b">{{ $p->submitted }}</td>
                <td style="text-align:center;font-weight:700;color:#e53935">{{ $p->returned }}</td>
                <td>
                    <div style="display:flex;align-items:center;gap:8px">
                        <div style="flex:1;height:8px;background:#f0f0f0;border-radius:4px;overflow:hidden">
                            <div style="height:100%;background:#2e7d32;border-radius:4px;width:{{ $pct }}%"></div>
                        </div>
                        <span style="font-size:11px;color:#888;width:32px">{{ $pct }}%</span>
                    </div>
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@if(!empty($fmStats['monthly']))
<div class="card">
    <div class="card-hdr">
        <div class="card-hdr-title"><i class="fas fa-chart-bar" style="color:#1565c0;margin-right:7px"></i>Monthly Trend (Last 5 Months)</div>
    </div>
    <div style="overflow-x:auto">
        <table class="mon-table">
            <thead><tr><th>Month</th><th style="text-align:center">Submissions</th></tr></thead>
            <tbody>
            @foreach($fmStats['monthly'] as $m)
            <tr>
                <td style="font-weight:600">{{ $m->label }}</td>
                <td style="text-align:center;font-weight:700">{{ $m->count }}</td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@else
<div class="card"><div style="padding:48px;text-align:center;color:#bbb"><i class="fas fa-plug" style="font-size:32px;display:block;margin-bottom:12px"></i>File Management system not responding. <a href="{{ route('monitoring.fm-reports') }}">Refresh</a></div></div>
@endif
@endsection
