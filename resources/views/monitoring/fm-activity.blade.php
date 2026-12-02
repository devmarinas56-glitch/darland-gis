@php $active='fm-activity'; $pageTitle='Activity History'; $pageSubtitle='Read-only audit trail of file management activities.' @endphp
@extends('monitoring._layout')
@section('content')

<div class="stat-row">
    <div class="stat-card blue"><div class="sc-label">Recent Events</div><div class="sc-val">{{ number_format($recentEventsCount) }}</div></div>
    <div class="stat-card" style="border-left-color:#6a1b9a"><div class="sc-label">File Uploads</div><div class="sc-val" style="color:#6a1b9a">{{ number_format($fileUploadsCount) }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Document Events</div><div class="sc-val" style="color:#f59e0b">{{ number_format($documentEventsCount) }}</div></div>
    <div class="stat-card green"><div class="sc-label">Completed Reviews</div><div class="sc-val" style="color:#2e7d32">{{ number_format($completedReviewCount) }}</div></div>
</div>

<div class="card">
    <div class="card-hdr"><div class="card-hdr-title">Recent System Activity</div><div class="card-hdr-sub">Read-only audit trail of all actions in the File Management System.</div></div>
    <div class="filter-row">
        <div class="filter-search"><i class="fas fa-search"></i><input type="text" id="actSearch" placeholder="Search file, user or activity" oninput="filterAct(this.value)"></div>
        <select class="filter-select" id="actStatusFilter" onchange="filterAct(document.getElementById('actSearch').value)">
            <option value="">All statuses</option>
            <option value="approved">Completed</option>
            <option value="submitted">Pending</option>
            <option value="reviewed">In Process</option>
            <option value="returned">Returned</option>
            <option value="recorded">Recorded</option>
        </select>
    </div>
    <table class="mon-table">
        <thead><tr><th>Time</th><th>File / Doc</th><th>Activity</th><th>Performed By</th><th>Result</th></tr></thead>
        <tbody id="actBody">
            @forelse($activity as $ev)
            <tr data-search="{{ strtolower($ev['ref'].' '.$ev['activity'].' '.$ev['by'].' '.$ev['role']) }}" data-status="{{ $ev['status'] }}">
                <td style="color:#1a3d1a;font-weight:600;font-size:12px">{{ $ev['time'] ? $ev['time']->format('M j, H:i') : '—' }}</td>
                <td style="font-weight:700">{{ $ev['ref'] }}</td>
                <td>{{ $ev['activity'] }}</td>
                <td style="font-size:12px">{{ $ev['by'] }} @if($ev['role'])<span style="color:#aaa;font-size:11px">· {{ $ev['role'] }}</span>@endif</td>
                <td><span class="badge badge-{{ $ev['status'] }}">{{ $ev['result'] }}</span></td>
            </tr>
            @empty
            <tr class="empty-row"><td colspan="5">No activity recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@push('scripts')
<script>
function filterAct(q) {
    q = q.toLowerCase();
    const sf = document.getElementById('actStatusFilter').value;
    document.querySelectorAll('#actBody tr[data-search]').forEach(row => {
        row.style.display = ((!q || row.dataset.search.includes(q)) && (!sf || row.dataset.status === sf)) ? '' : 'none';
    });
}
</script>
@endpush
@endsection
