@php $active='fm-overview'; $pageTitle='File Management Overview'; $pageSubtitle='Dashboard summary of file and document operations.' @endphp
@extends('monitoring._layout')
@section('content')

<div class="stat-row">
    <div class="stat-card blue"><div class="sc-label">Total Files</div><div class="sc-val">{{ number_format($stats['totalReports']) }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Pending Files</div><div class="sc-val" style="color:#f59e0b">{{ number_format($stats['submitted']) }}</div></div>
    <div class="stat-card" style="border-left-color:#6a1b9a"><div class="sc-label">In Process</div><div class="sc-val" style="color:#6a1b9a">{{ number_format($byStatus['reviewed']->count ?? 0) }}</div></div>
    <div class="stat-card green"><div class="sc-label">Completed</div><div class="sc-val" style="color:#2e7d32">{{ number_format($stats['approved']) }}</div></div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-hdr"><div class="card-hdr-title">File Processing Status</div><div class="card-hdr-sub" style="color:#2e7d32">Current distribution of monitored file records</div></div>
        <div class="card-body">
            @php
                $total      = max($stats['totalReports'], 1);
                $reviewed   = $byStatus['reviewed']->count ?? 0;
                $pReviewed  = round(($reviewed / $total) * 100);
                $pSubmitted = round(($stats['submitted'] / $total) * 100);
                $pApproved  = round(($stats['approved'] / $total) * 100);
            @endphp
            <div class="prog-row"><div class="prog-label">In Process</div><div class="prog-track"><div class="prog-fill" style="height:100%;background:#1565c0;border-radius:4px;width:{{ $pReviewed }}%"></div></div><div class="prog-pct">{{ $pReviewed }}%</div></div>
            <div class="prog-row"><div class="prog-label">Pending</div><div class="prog-track"><div class="prog-fill amber" style="width:{{ $pSubmitted }}%"></div></div><div class="prog-pct">{{ $pSubmitted }}%</div></div>
            <div class="prog-row"><div class="prog-label">Completed</div><div class="prog-track"><div class="prog-fill green" style="width:{{ $pApproved }}%"></div></div><div class="prog-pct">{{ $pApproved }}%</div></div>
        </div>
    </div>
    <div class="card">
        <div class="card-hdr"><div class="card-hdr-title">Needs Attention</div><div class="card-hdr-sub" style="color:#2e7d32">Items requiring DAR heads monitoring</div></div>
        <div class="card-body" style="padding:0">
            <table class="mon-table">
                <tr><td>Pending files</td><td style="text-align:right;font-weight:700;color:#f59e0b">{{ $stats['submitted'] }}</td></tr>
                <tr><td>Returned files</td><td style="text-align:right;font-weight:700;color:#e53935">{{ $stats['returned'] }}</td></tr>
                <tr><td>Documents under review</td><td style="text-align:right;font-weight:700;color:#6a1b9a">{{ $stats['totalDocs'] }}</td></tr>
                <tr><td>Total attachments</td><td style="text-align:right;font-weight:700;color:#333">{{ $stats['totalFiles'] }}</td></tr>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-hdr"><div class="card-hdr-title">Recent File Activities</div><div class="card-hdr-sub" style="color:#2e7d32">Latest actions recorded in the File Management System</div></div>
    @if($recentReports->isEmpty())
    <div class="card-body"><div style="text-align:center;color:#bbb;padding:20px;font-size:13px">No reports submitted yet.</div></div>
    @else
    <table class="mon-table">
        <thead><tr><th>Reference</th><th>Program</th><th>Submitted By</th><th>Date</th><th>Status</th></tr></thead>
        <tbody>
            @foreach($recentReports as $r)
            <tr>
                <td style="font-weight:700;color:#1a3d1a">RPT-{{ str_pad($r->id,3,'0',STR_PAD_LEFT) }}</td>
                <td style="font-size:12px">{{ $r->program_label }}</td>
                <td>{{ $r->user?->name ?? '—' }}</td>
                <td style="font-size:12px;color:#888">{{ $r->created_at->format('M j, Y') }}</td>
                <td><span class="badge badge-{{ $r->status }}">{{ ucfirst($r->status) }}</span></td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</div>

<div class="two-col">
    <div class="card">
        <div class="card-hdr"><div class="card-hdr-title">Reports by Program</div></div>
        <div class="card-body" style="padding:0">
            <table class="mon-table">
                <tr><td>Land Tenure (LTSP)</td><td style="text-align:right;font-weight:700">{{ $byProgram['land_tenure']->count ?? 0 }}</td></tr>
                <tr><td>Agrarian Justice (AJDP)</td><td style="text-align:right;font-weight:700">{{ $byProgram['agrarian_justice']->count ?? 0 }}</td></tr>
                <tr><td>ARB Development (ARBDSP)</td><td style="text-align:right;font-weight:700">{{ $byProgram['arb_development']->count ?? 0 }}</td></tr>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-hdr"><div class="card-hdr-title">Document Verification Status</div></div>
        <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;text-align:center">
                <div style="padding:12px;background:#e8f5e9;border-radius:8px"><div style="font-size:9px;font-weight:700;color:#aaa;text-transform:uppercase;margin-bottom:4px">Approved</div><div style="font-size:22px;font-weight:800;color:#2e7d32">{{ $stats['approved'] }}</div></div>
                <div style="padding:12px;background:#f3e5f5;border-radius:8px"><div style="font-size:9px;font-weight:700;color:#aaa;text-transform:uppercase;margin-bottom:4px">In Review</div><div style="font-size:22px;font-weight:800;color:#6a1b9a">{{ $byStatus['reviewed']->count ?? 0 }}</div></div>
                <div style="padding:12px;background:#e3f2fd;border-radius:8px"><div style="font-size:9px;font-weight:700;color:#aaa;text-transform:uppercase;margin-bottom:4px">Pending</div><div style="font-size:22px;font-weight:800;color:#1565c0">{{ $stats['submitted'] }}</div></div>
            </div>
        </div>
    </div>
</div>
@endsection
