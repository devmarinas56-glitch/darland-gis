@php $active='file-management'; $pageTitle='File Management Monitoring'; $pageSubtitle='E-BAR reports, documents and file activity across DAR Pangasinan.' @endphp
@extends('monitoring._layout')
@section('content')

@if($fmStats)

{{-- ── Stat Cards ── --}}
<div class="stat-row" style="margin-bottom:24px">
    <div class="stat-card blue">
        <div class="sc-label">Total E-BAR Reports</div>
        <div class="sc-val">{{ $fmStats['total_reports'] }}</div>
        <div style="font-size:11px;color:#aaa;margin-top:3px">All submitted reports</div>
    </div>
    <div class="stat-card green">
        <div class="sc-label">Approved</div>
        <div class="sc-val" style="color:#2e7d32">{{ $fmStats['approved'] }}</div>
        <div style="font-size:11px;color:#aaa;margin-top:3px">Cleared by admin</div>
    </div>
    <div class="stat-card amber">
        <div class="sc-label">Submitted</div>
        <div class="sc-val" style="color:#f59e0b">{{ $fmStats['submitted'] }}</div>
        <div style="font-size:11px;color:#aaa;margin-top:3px">Awaiting review</div>
    </div>
    <div class="stat-card red">
        <div class="sc-label">Returned</div>
        <div class="sc-val" style="color:#e53935">{{ $fmStats['returned'] }}</div>
        <div style="font-size:11px;color:#aaa;margin-top:3px">Needs correction</div>
    </div>
</div>

{{-- ── Summary strip ── --}}
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-bottom:20px">
    <div style="background:white;border-radius:10px;padding:14px 18px;box-shadow:0 2px 8px rgba(0,0,0,0.06);display:flex;align-items:center;gap:12px">
        <div style="width:38px;height:38px;border-radius:9px;background:#e3eeff;display:flex;align-items:center;justify-content:center;font-size:17px;color:#1565c0"><i class="fas fa-file"></i></div>
        <div><div style="font-size:11px;color:#aaa">Files Stored</div><div style="font-size:18px;font-weight:800;color:#111">{{ $fmStats['total_files'] }}</div></div>
    </div>
    <div style="background:white;border-radius:10px;padding:14px 18px;box-shadow:0 2px 8px rgba(0,0,0,0.06);display:flex;align-items:center;gap:12px">
        <div style="width:38px;height:38px;border-radius:9px;background:#e8f5e9;display:flex;align-items:center;justify-content:center;font-size:17px;color:#2e7d32"><i class="fas fa-file-alt"></i></div>
        <div><div style="font-size:11px;color:#aaa">Admin Documents</div><div style="font-size:18px;font-weight:800;color:#111">{{ $fmStats['total_docs'] }}</div></div>
    </div>
    <div style="background:white;border-radius:10px;padding:14px 18px;box-shadow:0 2px 8px rgba(0,0,0,0.06);display:flex;align-items:center;gap:12px">
        <div style="width:38px;height:38px;border-radius:9px;background:#fff3e0;display:flex;align-items:center;justify-content:center;font-size:17px;color:#e65100"><i class="fas fa-percentage"></i></div>
        <div><div style="font-size:11px;color:#aaa">Approval Rate</div><div style="font-size:18px;font-weight:800;color:#111">{{ $fmStats['total_reports'] > 0 ? round($fmStats['approved'] / $fmStats['total_reports'] * 100, 1) : 0 }}%</div></div>
    </div>
</div>

{{-- ── Status breakdown card ── --}}
<div class="card" style="margin-bottom:20px">
    <div class="card-hdr">
        <div class="card-hdr-title"><i class="fas fa-chart-pie" style="color:#1565c0;margin-right:7px"></i>Report Status Breakdown</div>
        <div class="card-hdr-sub">{{ $fmStats['total_reports'] }} total E-BAR reports on record</div>
    </div>
    <div style="padding:20px 24px">
        @php
            $total = $fmStats['total_reports'];
            $approvedPct  = $total > 0 ? round($fmStats['approved']  / $total * 100) : 0;
            $submittedPct = $total > 0 ? round($fmStats['submitted'] / $total * 100) : 0;
            $returnedPct  = $total > 0 ? round($fmStats['returned']  / $total * 100) : 0;
        @endphp
        <div class="prog-row">
            <div class="prog-label" style="color:#2e7d32;font-weight:700">Approved</div>
            <div class="prog-track"><div class="prog-fill green" style="width:{{ $approvedPct }}%"></div></div>
            <div class="prog-pct">{{ $approvedPct }}%</div>
            <div style="font-size:12px;color:#555;width:30px;text-align:right">{{ $fmStats['approved'] }}</div>
        </div>
        <div class="prog-row">
            <div class="prog-label" style="color:#f59e0b;font-weight:700">Submitted</div>
            <div class="prog-track"><div class="prog-fill amber" style="width:{{ $submittedPct }}%"></div></div>
            <div class="prog-pct">{{ $submittedPct }}%</div>
            <div style="font-size:12px;color:#555;width:30px;text-align:right">{{ $fmStats['submitted'] }}</div>
        </div>
        <div class="prog-row">
            <div class="prog-label" style="color:#e53935;font-weight:700">Returned</div>
            <div class="prog-track"><div class="prog-fill red" style="width:{{ $returnedPct }}%"></div></div>
            <div class="prog-pct">{{ $returnedPct }}%</div>
            <div style="font-size:12px;color:#555;width:30px;text-align:right">{{ $fmStats['returned'] }}</div>
        </div>
    </div>
</div>

{{-- ── Link to full FM monitoring ── --}}
<div class="card">
    <div style="padding:24px;text-align:center">
        <div style="font-size:14px;font-weight:700;color:#111;margin-bottom:6px">View Full File Management Monitoring</div>
        <div style="font-size:12.5px;color:#888;margin-bottom:16px">Activity history, reports, document management and more are in the FM system.</div>
        <a href="https://dar-file-management-system.onrender.com/monitoring" target="_blank"
           style="display:inline-flex;align-items:center;gap:8px;padding:10px 24px;background:#1565c0;color:white;border-radius:8px;font-size:13px;font-weight:700;text-decoration:none">
            <i class="fas fa-external-link-alt"></i> Open FM Monitoring
        </a>
    </div>
</div>

@else

{{-- ── FM system offline ── --}}
<div class="card">
    <div style="padding:48px;text-align:center">
        <i class="fas fa-plug" style="font-size:36px;color:#ddd;display:block;margin-bottom:14px"></i>
        <div style="font-size:15px;font-weight:700;color:#555;margin-bottom:6px">File Management system is not responding</div>
        <div style="font-size:12.5px;color:#aaa;margin-bottom:20px">The FM service may be starting up. Stats are cached for 60 seconds — try refreshing in a moment.</div>
        <a href="{{ route('monitoring.file-management') }}"
           style="display:inline-flex;align-items:center;gap:8px;padding:9px 20px;background:#f0f0f0;color:#555;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none">
            <i class="fas fa-sync"></i> Refresh
        </a>
    </div>
</div>

@endif

@endsection
