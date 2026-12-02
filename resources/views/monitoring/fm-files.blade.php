@php $active='fm-files'; $pageTitle='File Monitoring'; $pageSubtitle='Track file processing and record status.' @endphp
@extends('monitoring._layout')
@section('content')

<div class="stat-row">
    <div class="stat-card blue"><div class="sc-label">Total Files</div><div class="sc-val">{{ number_format($totalReports) }}</div></div>
    <div class="stat-card" style="border-left-color:#6a1b9a"><div class="sc-label">In Process</div><div class="sc-val" style="color:#6a1b9a">{{ number_format($reports->where('status','reviewed')->count()) }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Pending</div><div class="sc-val" style="color:#f59e0b">{{ number_format($submitted) }}</div></div>
    <div class="stat-card red"><div class="sc-label">Returned Files</div><div class="sc-val" style="color:#e53935">{{ number_format($returned) }}</div></div>
</div>

<div class="card">
    <div class="card-hdr"><div class="card-hdr-title">File Records</div><div class="card-hdr-sub">Read-only processing history.</div></div>
    <div class="filter-row">
        <div class="filter-search"><i class="fas fa-search"></i><input type="text" id="fileSearch" placeholder="Search tracking number, file title, office or personnel" oninput="filterFiles(this.value)"></div>
        <select class="filter-select" id="statusFilter" onchange="filterFiles(document.getElementById('fileSearch').value)">
            <option value="">All statuses</option>
            <option value="submitted">Pending</option>
            <option value="reviewed">In Process</option>
            <option value="approved">Completed</option>
            <option value="returned">Returned</option>
        </select>
    </div>
    <table class="mon-table" id="fileTable">
        <thead><tr><th>Tracking Number</th><th>File Name</th><th>Assigned Unit / Personnel</th><th>Date Received</th><th>Last Updated</th><th>Status</th><th>Deadline</th></tr></thead>
        <tbody id="fileBody">
            @forelse($reports as $r)
            @php
                $daysOld   = $r->activity_date ? $r->activity_date->diffInDays(now()) : 0;
                $isOverdue = in_array($r->status, ['submitted','reviewed']) && $daysOld > 14;
            @endphp
            <tr data-search="{{ strtolower('RPT-'.str_pad($r->id,3,'0',STR_PAD_LEFT).' '.$r->program_label.' '.($r->user?->name??'').' '.($r->user?->role??'')) }}" data-status="{{ $r->status }}">
                <td style="font-weight:700;color:#1a3d1a">RPT-{{ str_pad($r->id,3,'0',STR_PAD_LEFT) }}</td>
                <td>{{ $r->program_label }}</td>
                <td style="font-size:12px">{{ strtoupper($r->user?->role ?? '—') }} / {{ $r->user?->name ?? '—' }}</td>
                <td style="font-size:12px;color:#888">{{ $r->activity_date?->format('M j, Y') ?? '—' }}</td>
                <td style="font-size:12px;color:#888">{{ $r->updated_at->format('M j, Y') }}</td>
                <td><span class="badge badge-{{ $r->status }}">{{ match($r->status){'submitted'=>'Pending','reviewed'=>'In Process','approved'=>'Completed','returned'=>'Returned',default=>ucfirst($r->status)} }}</span></td>
                <td><span class="badge" style="{{ $isOverdue ? 'background:#ffebee;color:#c62828' : 'background:#e8f5e9;color:#2e7d32' }}">{{ $isOverdue ? 'Overdue' : 'On Track' }}</span></td>
            </tr>
            @empty
            <tr class="empty-row"><td colspan="7">No file records yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@push('scripts')
<script>
function filterFiles(q) {
    q = q.toLowerCase();
    const sf = document.getElementById('statusFilter').value;
    document.querySelectorAll('#fileBody tr[data-search]').forEach(row => {
        row.style.display = ((!q || row.dataset.search.includes(q)) && (!sf || row.dataset.status === sf)) ? '' : 'none';
    });
}
</script>
@endpush
@endsection
