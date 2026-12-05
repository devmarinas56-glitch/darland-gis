@php $active='fm-documents'; $pageTitle='Evidence & Templates'; $pageSubtitle='Supporting evidence attached to E-BAR reports, and the E-BAR templates each office fills in.' @endphp
@extends('monitoring._layout')
@section('content')
@include('monitoring._fm-styles')
@include('monitoring._fm-error')
@if(empty($fmError))
@php
    $size = function ($b) { $b = (float) $b; return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : ($b >= 1024 ? round($b / 1024) . ' KB' : (int) $b . ' B'); };
    $categories = $evidence->pluck('category')->filter()->unique()->sort()->values();
@endphp

<div class="fm-stats">
    <div class="stat-card blue"><div class="sc-label">Evidence Files</div><div class="sc-val">{{ number_format($evidence->count()) }}</div></div>
    @foreach(\App\Support\FmMonitor::OFFICES as $p => $o)
    <div class="stat-card green"><div class="sc-label">{{ $o }} Evidence</div><div class="sc-val" style="color:#2e7d32">{{ number_format($evidence->where('program', $p)->count()) }}</div></div>
    @endforeach
    <div class="stat-card amber"><div class="sc-label">Templates In Use</div><div class="sc-val" style="color:#e65100">{{ $templates->where('in_use', true)->count() }} / {{ $templates->count() }}</div></div>
</div>

<div class="card">
    <div class="card-hdr" style="display:flex;justify-content:space-between;align-items:center">
        <div><div class="card-hdr-title"><i class="fas fa-paperclip" style="color:#1a3d1a;margin-right:7px"></i>Supporting Evidence</div><div class="card-hdr-sub">Files offices attached to their E-BAR reports (view only).</div></div>
        <div style="font-size:11.5px;color:#888" id="evCount">{{ $evidence->count() }} files</div>
    </div>
    <div class="filter-row">
        <div class="filter-search"><i class="fas fa-search"></i><input type="text" id="evSearch" placeholder="Search file name, activity, reference or staff" oninput="filterEv()"></div>
        <select class="filter-select" id="evOffice" onchange="filterEv()"><option value="">All offices</option>@foreach(\App\Support\FmMonitor::OFFICES as $o)<option>{{ $o }}</option>@endforeach</select>
        @if($categories->isNotEmpty())
        <select class="filter-select" id="evCat" onchange="filterEv()"><option value="">All categories</option>@foreach($categories as $c)<option>{{ $c }}</option>@endforeach</select>
        @endif
    </div>
    <table class="mon-table">
        <thead><tr><th>File</th><th>Office</th><th>Report</th><th>Category</th><th>Activity</th><th>Uploaded By</th><th>Uploaded</th><th>Size</th></tr></thead>
        <tbody id="evBody">
        @forelse($evidence as $a)
            <tr data-search="{{ strtolower($a->original_name . ' ' . ($a->indicator_code ?? '') . ' ' . ($a->activity_name ?? '') . ' ' . ($a->report_reference ?? '') . ' ' . ($a->user_name ?? '') . ' ' . ($a->description ?? '')) }}"
                data-office="{{ $a->office }}" data-cat="{{ $a->category ?? '' }}">
                <td style="font-weight:600">{{ \Illuminate\Support\Str::limit($a->original_name, 50) }}@if(!empty($a->description))<div class="fm-note">{{ \Illuminate\Support\Str::limit($a->description, 70) }}</div>@endif</td>
                <td><span class="fm-office">{{ $a->office }}</span></td>
                <td style="font-size:12px">EBAR-{{ str_pad($a->submission_id, 4, '0', STR_PAD_LEFT) }}<div class="fm-note">{{ $a->period }}</div></td>
                <td style="font-size:12px">{{ $a->category ?? '—' }}</td>
                <td style="font-size:12px;max-width:260px">@if(!empty($a->activity_name)){{ \Illuminate\Support\Str::limit($a->activity_name, 80) }}<div class="fm-note">{{ $a->indicator_code }}</div>@else{{ $a->indicator_code ?? '—' }}@endif @if(!empty($a->report_reference))<div class="fm-note">Ref: {{ $a->report_reference }}</div>@endif</td>
                <td style="font-size:12px">{{ $a->user_name ?? '—' }}</td>
                <td style="font-size:12px">{{ $a->at?->format('M j, Y') }}<div class="fm-note">{{ $a->at?->format('g:i A') }}</div></td>
                <td style="font-size:12px;color:#888">{{ $size($a->file_size) }}</td>
            </tr>
        @empty
            <tr class="empty-row"><td colspan="8">No evidence files attached yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <div class="card-hdr"><div class="card-hdr-title"><i class="fas fa-table" style="color:#1a3d1a;margin-right:7px"></i>E-BAR Templates</div><div class="card-hdr-sub">Uploaded by the Planning Office. "In use" means the office's E-BAR form was built from this file.</div></div>
    <table class="mon-table">
        <thead><tr><th>Template File</th><th>Office</th><th>Form Rows (KPIs)</th><th>Uploaded</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($templates as $t)
            @php $prog = ['ltsp' => 'land_tenure', 'ajdp' => 'agrarian_justice', 'arbdsp' => 'arb_development'][strtolower($t->department)] ?? $t->department; @endphp
            <tr>
                <td style="font-weight:600">{{ $t->original_name ?? 'Template' }}</td>
                <td><span class="fm-office">{{ strtoupper($t->department) }}</span></td>
                <td style="font-size:12px">{{ $t->in_use ? ($kpiRows[$prog] ?? 0) : '—' }}</td>
                <td style="font-size:12px">{{ $t->at?->format('M j, Y g:i A') }}</td>
                <td>@if($t->in_use)<span class="st st-registered">In use</span>@else<span class="st st-draft">Not in use</span>@endif</td>
            </tr>
        @empty
            <tr class="empty-row"><td colspan="5">No templates uploaded yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

@push('scripts')
<script>
function filterEv() {
    const q = document.getElementById('evSearch').value.toLowerCase(), o = document.getElementById('evOffice').value;
    const cEl = document.getElementById('evCat'), c = cEl ? cEl.value : '';
    let n = 0;
    document.querySelectorAll('#evBody tr[data-search]').forEach(r => {
        const ok = (!q || r.dataset.search.includes(q)) && (!o || r.dataset.office === o) && (!c || r.dataset.cat === c);
        r.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    document.getElementById('evCount').textContent = n + ' file' + (n === 1 ? '' : 's');
}
</script>
@endpush
@endif
@endsection
