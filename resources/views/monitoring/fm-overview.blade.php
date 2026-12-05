@php $active='fm-overview'; $pageTitle='File Management Overview'; $pageSubtitle='Office E-BAR reports, deadlines, Planning Office review and the consolidated report.' @endphp
@extends('monitoring._layout')
@section('content')
@include('monitoring._fm-styles')
@include('monitoring._fm-error')
@if(empty($fmError))
@php
    $stateText = ['submitted' => ['Submitted', '#2e7d32', '#e8f5e9'], 'ok' => ['Not yet submitted', '#2e7d32', '#e8f5e9'],
                  'soon' => ['Due soon', '#e65100', '#fff8e1'], 'overdue' => ['Overdue', '#c62828', '#ffebee']];
    $cur = $periods[$board['year'] . '-' . $board['quarter']] ?? null;
@endphp

<div class="fm-stats">
    <div class="stat-card blue"><div class="sc-label">E-BAR Reports</div><div class="sc-val">{{ number_format($totals['all']) }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Submitted</div><div class="sc-val" style="color:#e65100">{{ number_format($totals['submitted']) }}</div></div>
    <div class="stat-card red"><div class="sc-label">Returned</div><div class="sc-val" style="color:#c62828">{{ number_format($totals['returned']) }}</div></div>
    <div class="stat-card green"><div class="sc-label">Registered</div><div class="sc-val" style="color:#2e7d32">{{ number_format($totals['registered']) }}</div></div>
    <div class="stat-card red"><div class="sc-label">Submitted Late</div><div class="sc-val" style="color:#c62828">{{ number_format($totals['late']) }}</div></div>
</div>

<div class="card">
    <div class="card-hdr">
        <div class="card-hdr-title"><i class="fas fa-calendar-check" style="color:#1a3d1a;margin-right:7px"></i>This Month's Submission — {{ $board['now']->format('F Y') }}</div>
        <div class="card-hdr-sub">Q{{ $board['quarter'] }} {{ $board['year'] }} · each office has its own monthly deadline: LTSP the 10th, AJDP the 12th, ARBDSP the 25th</div>
    </div>
    <table class="mon-table">
        <thead><tr><th>Office</th><th>Deadline</th><th>This month</th><th>Q{{ $board['quarter'] }} report</th><th>Submitted</th><th>Submitted by</th><th>Evidence</th></tr></thead>
        <tbody>
        @foreach($board['offices'] as $o)
            @php [$txt, $fg, $bg] = $o['returned'] ? ['Returned — must resubmit', '#c62828', '#ffebee'] : $stateText[$o['state']]; $s = $o['submission']; @endphp
            <tr>
                <td><span class="fm-office">{{ $o['office'] }}</span><div class="fm-note">{{ $o['name'] }}</div></td>
                <td style="font-size:12px"><b>{{ $o['due']->format('M j') }}</b><div class="fm-note">{{ $o['days_left'] >= 0 ? $o['days_left'] . ' day' . ($o['days_left'] == 1 ? '' : 's') . ' left' : abs($o['days_left']) . ' day' . (abs($o['days_left']) == 1 ? '' : 's') . ' ago' }}</div></td>
                <td><span class="st" style="background:{{ $bg }};color:{{ $fg }}">{{ $o['returned'] ? 'Returned — must resubmit' : $txt }}</span></td>
                <td>@if($s)<span class="st st-{{ $s->stage }}">{{ $s->stage_label }}</span>@else<span style="color:#bbb">No report yet</span>@endif</td>
                <td style="font-size:12px">
                    @if($s && $s->sent_at){{ $s->sent_at->format('M j, Y g:i A') }}
                        @if($s->days_late > 0)<div><span class="st st-late">{{ $s->days_late }} day{{ $s->days_late == 1 ? '' : 's' }} late</span></div>@endif
                    @else — @endif
                </td>
                <td style="font-size:12px">{{ $s->user_name ?? '—' }}</td>
                <td style="font-size:12px">{{ $s ? $s->files . ' file' . ($s->files == 1 ? '' : 's') : '—' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-hdr"><div class="card-hdr-title"><i class="fas fa-inbox" style="color:#e65100;margin-right:7px"></i>Submitted, Not Yet Registered</div><div class="card-hdr-sub">Oldest first</div></div>
        <table class="mon-table">
            <thead><tr><th>Office</th><th>Period</th><th>Submitted</th><th>Since</th></tr></thead>
            <tbody>
            @forelse($waiting as $s)
                <tr>
                    <td><span class="fm-office">{{ $s->office }}</span></td>
                    <td>{{ $s->period }}</td>
                    <td style="font-size:12px">{{ $s->sent_at?->format('M j, Y') ?? '—' }}</td>
                    <td style="font-size:12px;font-weight:700;color:#e65100">{{ $s->sent_at ? $s->sent_at->diffForHumans(null, true) : '—' }}</td>
                </tr>
            @empty
                <tr class="empty-row"><td colspan="4">Every submitted report has been registered or returned.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="card">
        <div class="card-hdr"><div class="card-hdr-title"><i class="fas fa-file-contract" style="color:#1a3d1a;margin-right:7px"></i>Consolidated Report &amp; KPI Changes</div><div class="card-hdr-sub">Planning Office</div></div>
        <table class="mon-table">
            <tr><td>Q{{ $board['quarter'] }} {{ $board['year'] }} consolidated report</td>
                <td style="text-align:right">@if($cur && $cur->status === 'final')<span class="st st-final">Final</span><div class="fm-note">{{ $cur->finalized_at?->format('M j, Y g:i A') }}{{ $cur->finalized_by_name ? ' · ' . $cur->finalized_by_name : '' }}</div>@else<span class="st st-draft">Draft</span>@endif</td></tr>
            <tr><td>Offices registered this quarter</td><td style="text-align:right;font-weight:700">{{ collect($board['offices'])->filter(fn($o) => $o['submission'] && $o['submission']->stage === 'registered')->count() }} of {{ count($board['offices']) }}</td></tr>
            <tr><td>KPI / target changes (last 30 days)</td><td style="text-align:right;font-weight:700;color:#1565c0">{{ $kpiChanges30 }}</td></tr>
            <tr><td>Blocked change attempts (last 30 days)</td><td style="text-align:right;font-weight:700;color:{{ $kpiBlocked30 ? '#c62828' : '#333' }}">{{ $kpiBlocked30 }}</td></tr>
            <tr><td>Evidence files attached</td><td style="text-align:right;font-weight:700">{{ number_format($totals['evidence']) }}</td></tr>
            @if($kpiLatest)
            <tr><td colspan="2" style="font-size:12px;color:#666"><b>Latest change:</b> {{ $kpiLatest->summary }}<div class="fm-note">{{ $kpiLatest->at?->format('M j, Y g:i A') }} · {{ $kpiLatest->user_name ?? 'Unknown' }}</div></td></tr>
            @endif
        </table>
    </div>
</div>

<div class="card">
    <div class="card-hdr"><div class="card-hdr-title"><i class="fas fa-stream" style="color:#6a1b9a;margin-right:7px"></i>Recent Reporting Activity</div><div class="card-hdr-sub">Submissions, returns and registrations · <a href="{{ route('monitoring.fm-activity') }}" style="color:#2e7d32">full activity history</a></div></div>
    <table class="mon-table">
        <thead><tr><th>Date &amp; Time</th><th>Office</th><th>Activity</th><th>By</th><th>Note</th></tr></thead>
        <tbody>
        @forelse($recentEvents as $e)
            <tr>
                <td style="font-size:12px">{{ $e->at?->format('M j, Y g:i A') ?? '—' }}</td>
                <td><span class="fm-office">{{ $e->office }}</span> <span style="font-size:12px;color:#888">{{ $e->period }}</span></td>
                <td style="font-weight:600">{{ $e->label }}</td>
                <td style="font-size:12px">{{ $e->by ?? '—' }}<div class="fm-note">{{ \App\Support\FmMonitor::role($e->role) }}</div></td>
                <td style="font-size:12px;color:#666">{{ \Illuminate\Support\Str::limit($e->note, 80) ?: '—' }}</td>
            </tr>
        @empty
            <tr class="empty-row"><td colspan="5">No reporting activity yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endif
@endsection
