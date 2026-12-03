@php $active='fm-analytics'; $pageTitle='File Management Analytics'; $pageSubtitle='Trends in E-BAR reporting: timeliness, Planning Office turnaround, evidence and KPI changes.' @endphp
@extends('monitoring._layout')
@section('content')
@include('monitoring._fm-styles')
@include('monitoring._fm-error')
@if(empty($fmError))
<style>
    .an-stats { display:grid; grid-template-columns:repeat(5,1fr); gap:14px; margin-bottom:20px; }
    .an-card { background:white; border-radius:12px; padding:16px 18px; box-shadow:0 2px 12px rgba(0,0,0,0.07); }
    .an-icon { width:38px; height:38px; border-radius:10px; display:flex; align-items:center; justify-content:center; font-size:15px; margin-bottom:9px; }
    .an-val { font-size:26px; font-weight:800; color:#111; line-height:1; }
    .an-lbl { font-size:12px; color:#888; margin-top:4px; }
    .an-sub { font-size:11px; color:#bbb; margin-top:2px; }
    .an-row { display:grid; grid-template-columns:2fr 1fr; gap:18px; margin-bottom:20px; }
    .an-row2 { display:grid; grid-template-columns:1fr 1fr; gap:18px; margin-bottom:20px; }
    .an-box { background:white; border-radius:12px; box-shadow:0 2px 12px rgba(0,0,0,0.07); overflow:hidden; }
    .an-hdr { padding:13px 18px; border-bottom:1px solid #f0f0f0; display:flex; justify-content:space-between; align-items:center; }
    .an-title { font-size:13px; font-weight:700; color:#222; }
    .an-badge { background:#e8f5e9; color:#1a3d1a; border-radius:10px; padding:2px 10px; font-size:11px; font-weight:700; }
    .an-body { padding:14px 18px; }
    .an-empty { color:#bbb; font-size:12.5px; text-align:center; padding:30px 0; }
    @media(max-width:1200px) { .an-stats{grid-template-columns:repeat(3,1fr);} .an-row,.an-row2{grid-template-columns:1fr;} }
</style>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<div class="an-stats">
    <div class="an-card"><div class="an-icon" style="background:#e3eeff;color:#1565c0"><i class="fas fa-file-alt"></i></div>
        <div class="an-val">{{ number_format($totals['reports']) }}</div><div class="an-lbl">E-BAR reports</div><div class="an-sub">All offices, all periods</div></div>
    <div class="an-card"><div class="an-icon" style="background:#e8f5e9;color:#2e7d32"><i class="fas fa-clock"></i></div>
        <div class="an-val">{{ $totals['on_time_rate'] === null ? '—' : $totals['on_time_rate'] . '%' }}</div><div class="an-lbl">Submitted on time</div><div class="an-sub">By the {{ \App\Support\FmMonitor::DAY }}th deadline</div></div>
    <div class="an-card"><div class="an-icon" style="background:#f3e5f5;color:#6a1b9a"><i class="fas fa-hourglass-half"></i></div>
        <div class="an-val">{{ $totals['review_days'] === null ? '—' : $totals['review_days'] }}</div><div class="an-lbl">Avg. days to register or return</div><div class="an-sub">Planning Office turnaround</div></div>
    <div class="an-card"><div class="an-icon" style="background:#ffebee;color:#c62828"><i class="fas fa-undo"></i></div>
        <div class="an-val">{{ $totals['return_rate'] === null ? '—' : $totals['return_rate'] . '%' }}</div><div class="an-lbl">Returned for revision</div><div class="an-sub">Share of Planning Office decisions</div></div>
    <div class="an-card"><div class="an-icon" style="background:#fff8e1;color:#e65100"><i class="fas fa-paperclip"></i></div>
        <div class="an-val">{{ number_format($totals['evidence']) }}</div><div class="an-lbl">Evidence files</div><div class="an-sub">Attached to reports</div></div>
</div>

<div class="an-row">
    <div class="an-box">
        <div class="an-hdr"><div class="an-title"><i class="fas fa-chart-bar" style="color:#1a3d1a;margin-right:7px"></i>Reports Submitted Per Month</div><span class="an-badge">Last 12 months</span></div>
        <div class="an-body"><canvas id="monthlyChart" height="110"></canvas></div>
    </div>
    <div class="an-box">
        <div class="an-hdr"><div class="an-title"><i class="fas fa-chart-pie" style="color:#1a3d1a;margin-right:7px"></i>Where Reports Stand</div></div>
        <div class="an-body">@if($stages->sum())<canvas id="stageChart" height="220"></canvas>@else<div class="an-empty">No reports yet.</div>@endif</div>
    </div>
</div>

<div class="an-row2">
    <div class="an-box">
        <div class="an-hdr"><div class="an-title"><i class="fas fa-building" style="color:#1a3d1a;margin-right:7px"></i>On-time Rate by Office</div><span class="an-badge">%</span></div>
        <div class="an-body"><canvas id="officeChart" height="150"></canvas></div>
    </div>
    <div class="an-box">
        <div class="an-hdr"><div class="an-title"><i class="fas fa-hourglass-half" style="color:#1a3d1a;margin-right:7px"></i>Review Turnaround &amp; Returns by Office</div></div>
        <div class="an-body"><canvas id="reviewChart" height="150"></canvas></div>
    </div>
</div>

<div class="an-row2">
    <div class="an-box">
        <div class="an-hdr"><div class="an-title"><i class="fas fa-layer-group" style="color:#1a3d1a;margin-right:7px"></i>Offices Registered per Quarter</div><span class="an-badge">{{ $year - 1 }} vs {{ $year }}</span></div>
        <div class="an-body"><canvas id="quarterChart" height="150"></canvas></div>
    </div>
    <div class="an-box">
        <div class="an-hdr"><div class="an-title"><i class="fas fa-paperclip" style="color:#1a3d1a;margin-right:7px"></i>Evidence by Category</div></div>
        <div class="an-body">@if($evidenceByCategory->isNotEmpty())<canvas id="evidenceChart" height="150"></canvas>@else<div class="an-empty">No evidence files yet.</div>@endif</div>
    </div>
</div>

<div class="an-row2">
    <div class="an-box">
        <div class="an-hdr"><div class="an-title"><i class="fas fa-sliders-h" style="color:#1a3d1a;margin-right:7px"></i>KPI &amp; Target Changes Per Month</div><span class="an-badge">Last 12 months</span></div>
        <div class="an-body"><canvas id="kpiChart" height="150"></canvas></div>
    </div>
    <div class="an-box">
        <div class="an-hdr"><div class="an-title"><i class="fas fa-table" style="color:#1a3d1a;margin-right:7px"></i>Office Summary</div></div>
        <table class="mon-table">
            <thead><tr><th>Office</th><th style="text-align:center">Reports</th><th style="text-align:center">On time</th><th style="text-align:center">Avg. days late</th><th style="text-align:center">Returned</th><th style="text-align:center">Review days</th><th style="text-align:center">Evidence</th></tr></thead>
            <tbody>
            @foreach($perOffice as $o)
                <tr>
                    <td><span class="fm-office">{{ $o['office'] }}</span></td>
                    <td style="text-align:center;font-weight:700">{{ $o['reports'] }}</td>
                    <td style="text-align:center;font-weight:700;color:#2e7d32">{{ $o['reports'] ? $o['on_time_rate'] . '%' : '—' }}</td>
                    <td style="text-align:center">{{ $o['avg_late'] ?: '—' }}</td>
                    <td style="text-align:center;color:{{ $o['returned'] ? '#c62828' : '#999' }}">{{ $o['returned'] }}</td>
                    <td style="text-align:center">{{ $o['review_days'] ?? '—' }}</td>
                    <td style="text-align:center">{{ $o['evidence'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const grid = { y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } } }, x: { ticks: { font: { size: 11 } } } };
    const legend = { legend: { position: 'bottom', labels: { font: { size: 12 } } } };
    const offices = @json(collect($perOffice)->pluck('office')->values());
    const perOffice = @json(array_values($perOffice));

    new Chart(document.getElementById('monthlyChart'), {
        type: 'bar',
        data: { labels: @json($monthly['labels']), datasets: [
            { label: 'On time', data: @json($monthly['on_time']), backgroundColor: '#2e7d32', stack: 's' },
            { label: 'Late',    data: @json($monthly['late']),    backgroundColor: '#e53935', stack: 's' },
        ] },
        options: { responsive: true, plugins: legend, scales: { ...grid, x: { stacked: true, ticks: { font: { size: 11 } } }, y: { ...grid.y, stacked: true } } }
    });

    const stageEl = document.getElementById('stageChart');
    if (stageEl) new Chart(stageEl, {
        type: 'doughnut',
        data: { labels: @json(array_values(\App\Support\FmMonitor::STAGES)), datasets: [{ data: @json($stages->values()), backgroundColor: ['#f59e0b', '#e53935', '#2e7d32'], borderWidth: 2 }] },
        options: { responsive: true, plugins: legend, cutout: '60%' }
    });

    new Chart(document.getElementById('officeChart'), {
        type: 'bar',
        data: { labels: offices, datasets: [{ label: 'On-time rate (%)', data: perOffice.map(o => o.on_time_rate), backgroundColor: ['#4285f4', '#fbbc04', '#34a853'] }] },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, max: 100, ticks: { callback: v => v + '%' } } } }
    });

    new Chart(document.getElementById('reviewChart'), {
        type: 'bar',
        data: { labels: offices, datasets: [
            { label: 'Avg. days to register or return', data: perOffice.map(o => o.review_days ?? 0), backgroundColor: '#6a1b9a' },
            { label: 'Times returned', data: perOffice.map(o => o.returned), backgroundColor: '#e53935' },
        ] },
        options: { responsive: true, plugins: legend, scales: grid }
    });

    new Chart(document.getElementById('quarterChart'), {
        type: 'bar',
        data: { labels: ['Q1', 'Q2', 'Q3', 'Q4'], datasets: [
            { label: '{{ $year - 1 }}', data: @json($quarterly[$year - 1]), backgroundColor: '#90a4ae' },
            { label: '{{ $year }}',     data: @json($quarterly[$year]),     backgroundColor: '#1a3d1a' },
        ] },
        options: { responsive: true, plugins: legend, scales: { ...grid, y: { ...grid.y, max: {{ count(\App\Support\FmMonitor::OFFICES) }} } } }
    });

    const evEl = document.getElementById('evidenceChart');
    if (evEl) new Chart(evEl, {
        type: 'bar',
        data: { labels: @json($evidenceByCategory->keys()), datasets: [{ label: 'Files', data: @json($evidenceByCategory->values()), backgroundColor: '#e65100' }] },
        options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true, ticks: { precision: 0 } } } }
    });

    new Chart(document.getElementById('kpiChart'), {
        type: 'line',
        data: { labels: @json($monthly['labels']), datasets: [
            { label: 'Changes', data: @json($kpiMonthly['changes']), borderColor: '#1565c0', backgroundColor: 'rgba(21,101,192,0.08)', tension: 0.35, pointRadius: 3, fill: true },
            { label: 'Blocked attempts', data: @json($kpiMonthly['blocked']), borderColor: '#c62828', backgroundColor: 'rgba(198,40,40,0.06)', tension: 0.35, pointRadius: 3 },
        ] },
        options: { responsive: true, plugins: legend, scales: grid }
    });
})();
</script>
@endif
@endsection
