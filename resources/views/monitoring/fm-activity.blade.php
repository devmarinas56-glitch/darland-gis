@php $active='fm-activity'; $pageTitle='Activity History'; $pageSubtitle='View-only audit trail: E-BAR submissions and reviews, and every KPI, target, template and report change.' @endphp
@extends('monitoring._layout')
@section('content')
@include('monitoring._fm-styles')
@include('monitoring._fm-error')
@if(empty($fmError))

<div class="stat-row">
    <div class="stat-card" style="border-left-color:#6a1b9a"><div class="sc-label">Reporting Events</div><div class="sc-val" style="color:#6a1b9a">{{ number_format($counts['workflow']) }}</div></div>
    <div class="stat-card blue"><div class="sc-label">KPI &amp; Target Changes</div><div class="sc-val" style="color:#1565c0">{{ number_format($counts['kpi']) }}</div></div>
    <div class="stat-card red"><div class="sc-label">Blocked Attempts</div><div class="sc-val" style="color:#c62828">{{ number_format($counts['blocked']) }}</div></div>
    <div class="stat-card green"><div class="sc-label">Evidence Files</div><div class="sc-val" style="color:#2e7d32">{{ number_format($counts['evidence']) }}</div></div>
</div>

<div class="card">
    <div class="card-hdr" style="display:flex;justify-content:space-between;align-items:center">
        <div><div class="card-hdr-title">Activity Log</div><div class="card-hdr-sub">Newest first. Click an entry with <i class="fas fa-chevron-right" style="font-size:9px"></i> to see what changed.</div></div>
        <div style="font-size:11.5px;color:#888" id="actCount">{{ $log->count() }} entries</div>
    </div>
    <div class="filter-row">
        <div class="filter-search"><i class="fas fa-search"></i><input type="text" id="actSearch" placeholder="Search activity, office, KPI code or person" oninput="filterAct()"></div>
        <select class="filter-select" id="actArea" onchange="filterAct()">
            <option value="">All activity</option>
            <option value="workflow">E-BAR reporting</option>
            <option value="kpi">KPI, targets &amp; templates</option>
            <option value="blocked">Blocked attempts only</option>
        </select>
    </div>
    <table class="mon-table">
        <thead><tr><th style="width:140px">Date &amp; Time</th><th>Area</th><th>Activity</th><th>Subject</th><th>Performed By</th><th style="width:20px"></th></tr></thead>
        <tbody id="actBody">
        @forelse($log as $i => $e)
            @php $hasMore = $e->detail || $e->changes; @endphp
            <tr class="{{ $hasMore ? 'fm-row' : '' }}" @if($hasMore) onclick="fmToggle('ad{{ $i }}', this)" @endif
                data-search="{{ strtolower($e->activity . ' ' . $e->subject . ' ' . $e->by . ' ' . $e->detail) }}"
                data-area="{{ $e->area }}" data-blocked="{{ $e->blocked ? 1 : 0 }}">
                <td style="font-size:12px"><div style="font-weight:700;color:#333">{{ $e->at?->format('M j, Y') ?? '—' }}</div><div style="color:#999">{{ $e->at?->format('g:i A') }}</div></td>
                <td>@if($e->blocked)<span class="st st-blocked">Blocked</span>@elseif($e->area === 'kpi')<span class="st st-kpi">KPI &amp; targets</span>@else<span class="st st-workflow">E-BAR reporting</span>@endif</td>
                <td style="font-weight:600">{{ $e->activity }}</td>
                <td style="font-size:12px">{{ $e->subject ?: '—' }}</td>
                <td style="font-size:12px">{{ $e->by ?? 'Unknown' }}<div class="fm-note">{{ \App\Support\FmMonitor::role($e->role) }}</div></td>
                <td>@if($hasMore)<i class="fas fa-chevron-right fm-chev"></i>@endif</td>
            </tr>
            @if($hasMore)
            <tr class="fm-detail" id="ad{{ $i }}" style="display:none"><td colspan="6"><div class="fm-box">
                @if($e->detail)<div style="font-size:12.5px;color:#444">{{ $e->detail }}</div>@endif
                @if($e->changes)
                <table class="mon-table" style="margin-top:8px">
                    <thead><tr><th>Field</th><th>Before</th><th>After</th></tr></thead>
                    <tbody>
                    @foreach($e->changes as $field => $ch)
                        <tr><td style="font-weight:600">{{ str_replace('_', ' ', $field) }}</td>
                            <td style="color:#c62828">{{ is_array($ch) ? (is_scalar($ch['old'] ?? null) ? ($ch['old'] ?? '—') : json_encode($ch['old'] ?? null)) : '—' }}</td>
                            <td style="color:#2e7d32">{{ is_array($ch) ? (is_scalar($ch['new'] ?? null) ? ($ch['new'] ?? '—') : json_encode($ch['new'] ?? null)) : (is_scalar($ch) ? $ch : json_encode($ch)) }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
                @endif
            </div></td></tr>
            @endif
        @empty
            <tr class="empty-row"><td colspan="6">No activity recorded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@push('scripts')
<script>
function filterAct() {
    const q = document.getElementById('actSearch').value.toLowerCase(), a = document.getElementById('actArea').value;
    let n = 0;
    document.querySelectorAll('#actBody tr[data-search]').forEach(r => {
        const ok = (!q || r.dataset.search.includes(q)) && (!a || (a === 'blocked' ? r.dataset.blocked === '1' : r.dataset.area === a));
        r.style.display = ok ? '' : 'none';
        const d = r.nextElementSibling;
        if (!ok && d && d.classList.contains('fm-detail')) { d.style.display = 'none'; r.classList.remove('open'); }
        if (ok) n++;
    });
    document.getElementById('actCount').textContent = n + ' entr' + (n === 1 ? 'y' : 'ies');
}
</script>
@endpush
@endif
@endsection
