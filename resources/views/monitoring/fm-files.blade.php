@php $active='fm-files'; $pageTitle='E-BAR Submissions'; $pageSubtitle='Every office E-BAR report: who submitted it, when, whether it was late, and where it is in the Planning Office review.' @endphp
@extends('monitoring._layout')
@section('content')
@include('monitoring._fm-styles')
@include('monitoring._fm-error')
@if(empty($fmError))

<div class="fm-stats">
    <div class="stat-card blue"><div class="sc-label">All Reports</div><div class="sc-val">{{ number_format($totals['all']) }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Needs Review</div><div class="sc-val" style="color:#e65100">{{ number_format($totals['submitted']) }}</div></div>
    <div class="stat-card red"><div class="sc-label">Returned</div><div class="sc-val" style="color:#c62828">{{ number_format($totals['returned']) }}</div></div>
    <div class="stat-card green"><div class="sc-label">Registered</div><div class="sc-val" style="color:#2e7d32">{{ number_format($totals['registered']) }}</div></div>
    <div class="stat-card red"><div class="sc-label">Submitted Late</div><div class="sc-val" style="color:#c62828">{{ number_format($totals['late']) }}</div></div>
</div>

<div class="card">
    <div class="card-hdr" style="display:flex;justify-content:space-between;align-items:center">
        <div><div class="card-hdr-title">Office Reports</div><div class="card-hdr-sub">View only. Click a report to see its review history.</div></div>
        <div style="font-size:11.5px;color:#888" id="subCount">{{ $subs->count() }} reports</div>
    </div>
    <div class="filter-row">
        <div class="filter-search"><i class="fas fa-search"></i><input type="text" id="subSearch" placeholder="Search office, period or staff name" oninput="filterSubs()"></div>
        <select class="filter-select" id="subOffice" onchange="filterSubs()"><option value="">All offices</option>@foreach(\App\Support\FmMonitor::OFFICES as $o)<option>{{ $o }}</option>@endforeach</select>
        <select class="filter-select" id="subStage" onchange="filterSubs()"><option value="">All stages</option>@foreach(\App\Support\FmMonitor::STAGES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach<option value="late">Submitted late</option></select>
        <select class="filter-select" id="subYear" onchange="filterSubs()"><option value="">All years</option>@foreach($years as $y)<option>{{ $y }}</option>@endforeach</select>
    </div>
    <table class="mon-table">
        <thead><tr><th>Reference</th><th>Office</th><th>Period</th><th>Submitted By</th><th>Submitted</th><th>Deadline</th><th>Stage</th><th>Evidence</th><th style="width:20px"></th></tr></thead>
        <tbody id="subBody">
        @forelse($subs as $s)
            <tr class="fm-row" onclick="fmToggle('sd{{ $s->id }}', this)"
                data-search="{{ strtolower('ebar-' . $s->id . ' ' . $s->office . ' ' . $s->period . ' ' . $s->user_name) }}"
                data-office="{{ $s->office }}" data-stage="{{ $s->stage }}" data-late="{{ $s->days_late > 0 ? 1 : 0 }}" data-year="{{ $s->year }}">
                <td style="font-weight:700;color:#1a3d1a">EBAR-{{ str_pad($s->id, 4, '0', STR_PAD_LEFT) }}</td>
                <td><span class="fm-office">{{ $s->office }}</span></td>
                <td>{{ $s->period }}</td>
                <td style="font-size:12px">{{ $s->user_name ?? '—' }}<div class="fm-note">{{ \App\Support\FmMonitor::role($s->user_role) }}</div></td>
                <td style="font-size:12px">{{ $s->sent_at?->format('M j, Y') ?? '—' }}<div class="fm-note">{{ $s->sent_at?->format('g:i A') }}</div></td>
                <td style="font-size:12px">
                    {{ $s->due?->format('M j') ?? '—' }}
                    @if($s->days_late > 0)<div><span class="st st-late">{{ $s->days_late }} day{{ $s->days_late == 1 ? '' : 's' }} late</span></div>
                    @elseif($s->days_late === 0)<div><span class="st st-ontime">On time</span></div>@endif
                </td>
                <td><span class="st st-{{ $s->stage }}">{{ $s->stage_label }}</span>@if($s->times_returned)<div class="fm-note">returned {{ $s->times_returned }}×</div>@endif</td>
                <td style="font-size:12px">{{ $s->files }} file{{ $s->files == 1 ? '' : 's' }}</td>
                <td><i class="fas fa-chevron-right fm-chev"></i></td>
            </tr>
            <tr class="fm-detail" id="sd{{ $s->id }}" style="display:none"><td colspan="9"><div class="fm-box">
                <div class="fm-kv">
                    <div><span>Office</span><b>{{ \App\Support\FmMonitor::OFFICE_NAMES[$s->program] ?? $s->office }}</b></div>
                    <div><span>Reporting period</span><b>Q{{ $s->quarter }} {{ $s->year }}</b></div>
                    <div><span>Submitted by</span><b>{{ $s->user_name ?? '—' }}</b></div>
                    <div><span>Submitted on</span><b>{{ $s->sent_at?->format('F j, Y g:i A') ?? '—' }}</b></div>
                    <div><span>Deadline</span><b>{{ $s->due?->format('F j, Y') ?? '—' }}</b></div>
                    <div><span>Indicators with figures</span><b>{{ $s->filled }}</b></div>
                    <div><span>Evidence files</span><b>{{ $s->files }}</b></div>
                    <div><span>Last updated</span><b>{{ $s->updated?->format('M j, Y g:i A') ?? '—' }}</b></div>
                    @if($s->registered_at)
                    <div><span>Registered</span><b>{{ $s->registered_at->format('M j, Y g:i A') }}{{ $s->registered_by_name ? ' by ' . $s->registered_by_name : '' }}</b></div>
                    @endif
                    @if($s->stage === 'returned' && $s->admin_feedback)
                    <div style="grid-column:1/-1"><span>Planning Office feedback</span><b style="color:#c62828">{{ $s->admin_feedback }}</b></div>
                    @endif
                    @if($s->registered_note)
                    <div style="grid-column:1/-1"><span>Registration note</span><b>{{ $s->registered_note }}</b></div>
                    @endif
                </div>
                <ul class="fm-tl">
                    @forelse($s->history as $h)
                        <li><time>{{ $h->at?->format('M j, Y g:i A') }}</time><div><b>{{ $h->label }}</b> · {{ $h->user_name ?? 'Unknown' }} <span style="color:#aaa">({{ \App\Support\FmMonitor::role($h->user_role) }})</span>@if($h->note)<div class="fm-note">{{ $h->note }}</div>@endif</div></li>
                    @empty
                        <li><span style="color:#aaa">No review history recorded for this report.</span></li>
                    @endforelse
                </ul>
            </div></td></tr>
        @empty
            <tr class="empty-row"><td colspan="9">No E-BAR reports have been submitted yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@push('scripts')
<script>
function filterSubs() {
    const q = document.getElementById('subSearch').value.toLowerCase();
    const o = document.getElementById('subOffice').value, st = document.getElementById('subStage').value, y = document.getElementById('subYear').value;
    let n = 0;
    document.querySelectorAll('#subBody tr.fm-row').forEach(r => {
        const ok = (!q || r.dataset.search.includes(q)) && (!o || r.dataset.office === o) && (!y || r.dataset.year === y)
            && (!st || (st === 'late' ? r.dataset.late === '1' : r.dataset.stage === st));
        r.style.display = ok ? '' : 'none';
        if (!ok) { r.classList.remove('open'); r.nextElementSibling.style.display = 'none'; }
        if (ok) n++;
    });
    document.getElementById('subCount').textContent = n + ' report' + (n === 1 ? '' : 's');
}
</script>
@endpush
@endif
@endsection
