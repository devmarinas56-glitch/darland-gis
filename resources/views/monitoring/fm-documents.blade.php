@php $active='fm-documents'; $pageTitle='Documents'; $pageSubtitle='Document verification and linked file monitoring.' @endphp
@extends('monitoring._layout')
@section('content')

<div class="stat-row">
    <div class="stat-card blue"><div class="sc-label">Total Documents</div><div class="sc-val">{{ number_format($totalDocs) }}</div></div>
    <div class="stat-card green"><div class="sc-label">Approved</div><div class="sc-val" style="color:#2e7d32">{{ number_format($approved) }}</div></div>
    <div class="stat-card" style="border-left-color:#6a1b9a"><div class="sc-label">Under Review</div><div class="sc-val" style="color:#6a1b9a">{{ number_format($reviewed) }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Pending</div><div class="sc-val" style="color:#f59e0b">{{ number_format($pending) }}</div></div>
</div>

<div class="card">
    <div class="card-hdr"><div class="card-hdr-title">Document Registry</div><div class="card-hdr-sub">Verification status and linked file references</div></div>
    <div class="filter-row">
        <div class="filter-search"><i class="fas fa-search"></i><input type="text" id="docSearch" placeholder="Search document ID or type" oninput="filterDocs(this.value)"></div>
        <select class="filter-select" id="docStatusFilter" onchange="filterDocs(document.getElementById('docSearch').value)">
            <option value="">All statuses</option>
            <option value="approved">Approved</option>
            <option value="reviewed">Under Review</option>
            <option value="pending">Pending</option>
            <option value="returned">Returned</option>
        </select>
    </div>
    <table class="mon-table">
        <thead><tr><th>Document ID</th><th>Document Type</th><th>Linked File</th><th>Updated</th><th>Verification</th></tr></thead>
        <tbody id="docBody">
            @forelse($documents as $doc)
            <tr data-search="{{ strtolower('DOC-'.str_pad($doc->id,3,'0',STR_PAD_LEFT).' '.($doc->original_name??'').' '.($doc->department??'')) }}" data-status="{{ $doc->status }}">
                <td style="font-weight:700;color:#1a3d1a">DOC-{{ str_pad($doc->id,3,'0',STR_PAD_LEFT) }}</td>
                <td>{{ $doc->original_name ?? 'Document' }}</td>
                <td style="font-size:12px;color:#888">{{ strtoupper($doc->department ?? '—') }}</td>
                <td style="font-size:12px;color:#888">{{ $doc->updated_at->format('M j, Y') }}</td>
                <td><span class="badge badge-{{ $doc->status }}">{{ ucfirst($doc->status) }}</span></td>
            </tr>
            @empty
            <tr class="empty-row"><td colspan="5">No documents uploaded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

@if($templates->isNotEmpty())
<div class="card">
    <div class="card-hdr"><div class="card-hdr-title">Department Templates</div><div class="card-hdr-sub">Uploaded templates per program role</div></div>
    <table class="mon-table">
        <thead><tr><th>Template</th><th>Department</th><th>Uploaded</th></tr></thead>
        <tbody>
            @foreach($templates as $t)
            <tr>
                <td>{{ $t->original_name }}</td>
                <td><span class="badge badge-submitted" style="background:#e8f5e9;color:#1a3d1a">{{ strtoupper($t->department) }}</span></td>
                <td style="font-size:12px;color:#888">{{ $t->created_at->format('M j, Y') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

@push('scripts')
<script>
function filterDocs(q) {
    q = q.toLowerCase();
    const sf = document.getElementById('docStatusFilter').value;
    document.querySelectorAll('#docBody tr[data-search]').forEach(row => {
        row.style.display = ((!q || row.dataset.search.includes(q)) && (!sf || row.dataset.status === sf)) ? '' : 'none';
    });
}
</script>
@endpush
@endsection
