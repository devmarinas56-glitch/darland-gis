@php $active='fm-reports'; $pageTitle='Reports'; $pageSubtitle='File processing statistics and monthly summaries.' @endphp
@extends('monitoring._layout')
@push('styles')
<style>
    .mpi-bar-wrap{display:flex;align-items:center;gap:8px}
    .mpi-bar{flex:1;height:8px;background:#e8f5e9;border-radius:4px;overflow:hidden}
    .mpi-bar-fill{height:100%;border-radius:4px;transition:width 0.6s}
    .mpi-bar-fill.good{background:#2e7d32}.mpi-bar-fill.mid{background:#f59e0b}.mpi-bar-fill.low{background:#e53935}
    .rate-pill{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11.5px;font-weight:700;white-space:nowrap}
    .rate-pill.good{background:#e8f5e9;color:#2e7d32}.rate-pill.mid{background:#fff8e1;color:#e65100}.rate-pill.low{background:#ffebee;color:#c62828}
    .office-score{text-align:center;padding:24px}
    .score-ring{display:inline-flex;flex-direction:column;align-items:center;justify-content:center;width:110px;height:110px;border-radius:50%;border:6px solid #2e7d32;margin-bottom:8px}
    .score-ring.mid{border-color:#f59e0b}.score-ring.low{border-color:#e53935}
    .score-num{font-size:26px;font-weight:900;color:#1a3d1a}
    .score-num.mid{color:#e65100}.score-num.low{color:#c62828}
    .score-lbl{font-size:10px;color:#aaa;text-transform:uppercase}
</style>
@endpush
@section('content')

<div class="stat-row">
    <div class="stat-card blue"><div class="sc-label">Files Tracked</div><div class="sc-val">{{ number_format($totalReports) }}</div></div>
    <div class="stat-card green"><div class="sc-label">Completed</div><div class="sc-val" style="color:#2e7d32">{{ number_format($approved) }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Pending</div><div class="sc-val" style="color:#f59e0b">{{ number_format($submitted + $reviewed) }}</div></div>
    <div class="stat-card" style="border-left-color:#888"><div class="sc-label">Completion Rate</div><div class="sc-val" style="color:#555">{{ $completionRate }}%</div></div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-hdr"><div class="card-hdr-title"><i class="fas fa-award" style="color:#1a3d1a;margin-right:7px"></i>Overall Office Performance</div><div class="card-hdr-sub">Completion rate against targets</div></div>
        <div class="office-score">
            @php $sc = $officeRate >= 75 ? '' : ($officeRate >= 50 ? 'mid' : 'low'); @endphp
            <div class="score-ring {{ $sc }}">
                <div class="score-num {{ $sc }}">{{ $officeRate }}%</div>
                <div class="score-lbl">Rate</div>
            </div>
            <div style="font-size:13px;font-weight:700;margin-bottom:4px">
                @if($officeRate >= 75)<span style="color:#2e7d32">On Track</span>
                @elseif($officeRate >= 50)<span style="color:#e65100">Needs Attention</span>
                @else<span style="color:#c62828">Below Target</span>@endif
            </div>
            <div style="font-size:12px;color:#888">{{ $totalActual }} of {{ $totalTarget }} target accomplishments</div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px;margin-top:16px;text-align:center">
                <div style="background:#e8f5e9;border-radius:8px;padding:10px"><div style="font-size:18px;font-weight:800;color:#2e7d32">{{ $totalActual }}</div><div style="font-size:10.5px;color:#888;text-transform:uppercase">Actual</div></div>
                <div style="background:#e3f2fd;border-radius:8px;padding:10px"><div style="font-size:18px;font-weight:800;color:#1565c0">{{ $totalTarget }}</div><div style="font-size:10.5px;color:#888;text-transform:uppercase">Target</div></div>
                <div style="background:#fff8e1;border-radius:8px;padding:10px"><div style="font-size:18px;font-weight:800;color:#f59e0b">{{ array_sum(array_column($mpis,'pending')) }}</div><div style="font-size:10.5px;color:#888;text-transform:uppercase">Pending</div></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-hdr"><div class="card-hdr-title"><i class="fas fa-chart-bar" style="color:#1a3d1a;margin-right:7px"></i>Report Snapshot</div><div class="card-hdr-sub">{{ now()->format('F Y') }} — Illustrative</div></div>
        <div class="card-body" style="padding:0">
            <table class="mon-table">
                <tr><td>Files Monitored</td><td style="text-align:right;font-weight:700;color:#1565c0">{{ $totalReports }}</td></tr>
                <tr><td>Pending Review</td><td style="text-align:right;font-weight:700;color:#f59e0b">{{ $submitted + $reviewed }}</td></tr>
                <tr><td>Documents Verified</td><td style="text-align:right;font-weight:700;color:#2e7d32">{{ $totalDocsVf }}</td></tr>
                <tr><td>System Status</td><td style="text-align:right;font-weight:700;color:#2e7d32">Operational</td></tr>
            </table>
        </div>
    </div>
</div>

{{-- Processing Breakdown --}}
<div class="card" style="margin-bottom:20px">
    <div class="card-hdr"><div class="card-hdr-title">Processing Breakdown</div><div class="card-hdr-sub">Status distribution across monitored files</div></div>
    <div class="card-body">
        @php $tot = max($totalReports,1); @endphp
        <div class="prog-row"><div class="prog-label" style="width:90px">In Process</div><div class="prog-track" style="height:12px"><div class="prog-fill" style="height:100%;background:#1565c0;border-radius:4px;width:{{ round($reviewed/$tot*100) }}%"></div></div><div class="prog-pct">{{ round($reviewed/$tot*100) }}%</div></div>
        <div class="prog-row"><div class="prog-label" style="width:90px">Pending</div><div class="prog-track" style="height:12px"><div class="prog-fill amber" style="width:{{ round($submitted/$tot*100) }}%"></div></div><div class="prog-pct">{{ round($submitted/$tot*100) }}%</div></div>
        <div class="prog-row"><div class="prog-label" style="width:90px">Completed</div><div class="prog-track" style="height:12px"><div class="prog-fill green" style="width:{{ round($approved/$tot*100) }}%"></div></div><div class="prog-pct">{{ round($approved/$tot*100) }}%</div></div>
    </div>
</div>

{{-- MPI Table --}}
<div class="card" style="margin-bottom:20px">
    <div class="card-hdr"><div class="card-hdr-title"><i class="fas fa-tachometer-alt" style="color:#1a3d1a;margin-right:7px"></i>Measurable Performance Indicators</div></div>
    <div style="overflow-x:auto">
        <table class="mon-table" style="width:100%">
            <thead><tr>
                <th>Program</th><th style="text-align:center">Staff</th><th style="text-align:center">Target</th>
                <th style="text-align:center">Actual</th><th style="text-align:center">Pending</th>
                <th style="text-align:center">Returned</th><th style="min-width:160px">Rate</th><th style="text-align:center">Performance</th>
            </tr></thead>
            <tbody>
                @foreach($mpis as $role => $mpi)
                @php $rc = $mpi['rate'] >= 75 ? 'good' : ($mpi['rate'] >= 50 ? 'mid' : 'low'); $colors=['ltsp'=>'#4285f4','ajdp'=>'#fbbc04','arbdsp'=>'#34a853']; @endphp
                <tr>
                    <td><div style="display:flex;align-items:center;gap:8px"><div style="width:4px;height:36px;border-radius:2px;background:{{ $colors[$role]??'#888' }};flex-shrink:0"></div><div><div style="font-weight:700;color:#1a3d1a">{{ $mpi['short'] }}</div><div style="font-size:11px;color:#aaa">{{ Str::limit($mpi['program'],38) }}</div></div></div></td>
                    <td style="text-align:center;font-weight:700">{{ $mpi['staff'] }}</td>
                    <td style="text-align:center;font-weight:700;color:#1565c0">{{ $mpi['target'] }}</td>
                    <td style="text-align:center;font-weight:800;color:#2e7d32;font-size:15px">{{ $mpi['actual'] }}</td>
                    <td style="text-align:center;font-weight:700;color:#f59e0b">{{ $mpi['pending'] }}</td>
                    <td style="text-align:center;font-weight:700;color:#e53935">{{ $mpi['returned'] }}</td>
                    <td><div class="mpi-bar-wrap"><div class="mpi-bar"><div class="mpi-bar-fill {{ $rc }}" style="width:{{ min($mpi['rate'],100) }}%"></div></div><span style="font-size:11.5px;font-weight:700;color:#333;width:40px;text-align:right">{{ $mpi['rate'] }}%</span></div></td>
                    <td style="text-align:center"><span class="rate-pill {{ $rc }}">@if($rc==='good')On Track @elseif($rc==='mid')Monitor @else Below Target @endif</span></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Monitoring Summary --}}
<div class="card">
    <div class="card-hdr"><div class="card-hdr-title">Monitoring Summary</div><div class="card-hdr-sub">Monthly report highlights for DAR heads</div></div>
    <div style="overflow-x:auto">
        <table class="mon-table">
            <thead><tr><th>Report Area</th><th>Current Value</th><th>Status</th><th>Period</th></tr></thead>
            <tbody>
                <tr><td style="font-weight:600">File Records</td><td style="font-weight:700;color:#1565c0">{{ $totalReports }}</td><td><span class="badge badge-submitted" style="background:#e3f2fd;color:#1565c0">Monitored</span></td><td style="color:#888;font-size:12px">{{ now()->format('F Y') }}</td></tr>
                <tr><td style="font-weight:600">Document Verification</td><td style="font-weight:700;color:#2e7d32">{{ $totalDocsVf }} verified</td><td><span class="badge badge-submitted" style="background:#e8f5e9;color:#2e7d32">Ongoing</span></td><td style="color:#888;font-size:12px">{{ now()->format('F Y') }}</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
