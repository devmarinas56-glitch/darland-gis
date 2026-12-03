@php
    $active = 'activity';
    $pageTitle = 'GIS Activity History';
    $pageSubtitle = 'View-only log of land records posted, files uploaded, lots divided and pins added in the GIS.';
    $kinds = \App\Support\GisActivityLog::KINDS;
    $icons = ['record' => ['fa-file-signature', '#1565c0', '#e3eeff'], 'upload' => ['fa-paperclip', '#2e7d32', '#e8f5e9'],
              'divide' => ['fa-object-ungroup', '#6a1b9a', '#f3e5f5'], 'pin' => ['fa-map-pin', '#e65100', '#fff3e0']];
    $count = fn($k) => (int) ($byKind[$k]->n ?? 0);
    $filtered = collect($f)->except('page')->filter(fn($v) => $v !== null && $v !== '')->isNotEmpty();
    $from = $total ? ($page - 1) * $perPage + 1 : 0;
    $to   = min($page * $perPage, $total);
    $pageUrl = fn($p) => route('monitoring.activity', array_merge(collect($f)->except('page')->filter()->all(), ['page' => $p]));
@endphp
@extends('monitoring._layout')
@push('styles')
<style>
    .ga-stats{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:20px}
    .ga-filters{display:grid;grid-template-columns:2fr 1.2fr 1.2fr 1.2fr 1fr 1fr auto;gap:8px;padding:12px 16px;border-bottom:1px solid #f0f0f0;background:#fafafa;align-items:end}
    .ga-filters label{display:block;font-size:10px;font-weight:700;color:#999;text-transform:uppercase;letter-spacing:.4px;margin-bottom:3px}
    .ga-filters input,.ga-filters select{width:100%;padding:7px 9px;border:1px solid #e0e0e0;border-radius:7px;font-size:12.5px;background:#fff;outline:none}
    .ga-btn{padding:7px 14px;border-radius:7px;font-size:12.5px;font-weight:700;border:none;cursor:pointer;text-decoration:none;display:inline-block;white-space:nowrap}
    .ga-btn.primary{background:#1a3d1a;color:#fff}.ga-btn.light{background:#f0f0f0;color:#555}
    .ga-row{cursor:pointer}
    .ga-row td{vertical-align:top}
    .ga-kind{display:inline-flex;align-items:center;gap:7px;font-weight:700;font-size:12.5px;white-space:nowrap}
    .ga-kind i{width:26px;height:26px;border-radius:7px;display:inline-flex;align-items:center;justify-content:center;font-size:11px}
    .ga-detail td{background:#fbfcfb !important;padding:0 14px 14px 52px}
    .ga-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));gap:8px 18px;padding:12px 14px;border:1px solid #eef2ee;border-radius:8px;background:#fff}
    .ga-grid div span{display:block;font-size:10px;font-weight:700;color:#aaa;text-transform:uppercase;letter-spacing:.4px}
    .ga-grid div b{font-size:12.5px;color:#333;font-weight:600;word-break:break-word}
    .ga-chev{color:#bbb;transition:transform .15s}
    .ga-row.open .ga-chev{transform:rotate(90deg)}
    .ga-pager{display:flex;justify-content:space-between;align-items:center;padding:12px 16px;font-size:12px;color:#888}
    @media (max-width:1100px){.ga-filters{grid-template-columns:1fr 1fr 1fr}.ga-stats{grid-template-columns:repeat(3,1fr)}}
</style>
@endpush
@section('content')

<div class="ga-stats">
    <div class="stat-card blue"><div class="sc-label">All Activity</div><div class="sc-val">{{ number_format($byKind->sum('n')) }}</div></div>
    <div class="stat-card blue"><div class="sc-label">Records Posted</div><div class="sc-val" style="color:#1565c0">{{ number_format($count('record')) }}</div></div>
    <div class="stat-card green"><div class="sc-label">Files Uploaded</div><div class="sc-val" style="color:#2e7d32">{{ number_format($count('upload')) }}</div></div>
    <div class="stat-card" style="border-left-color:#6a1b9a"><div class="sc-label">Lots Divided</div><div class="sc-val" style="color:#6a1b9a">{{ number_format($count('divide')) }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Contributors</div><div class="sc-val" style="color:#e65100">{{ number_format($people) }}</div></div>
</div>

<div class="card">
    <div class="card-hdr" style="display:flex;justify-content:space-between;align-items:center;gap:10px">
        <div>
            <div class="card-hdr-title"><i class="fas fa-history" style="color:#1a3d1a;margin-right:7px"></i>Activity Log</div>
            <div class="card-hdr-sub">View only. Click an entry to see its details. Times are Philippine time.</div>
        </div>
        <div style="font-size:11.5px;color:#888">{{ $total ? "Showing {$from}–{$to} of " . number_format($total) : 'No entries' }}</div>
    </div>

    <form method="GET" action="{{ route('monitoring.activity') }}" class="ga-filters">
        <div><label>Search</label><input type="text" name="q" value="{{ $f['q'] ?? '' }}" placeholder="LSN, owner, file name, user…"></div>
        <div><label>Activity</label>
            <select name="kind"><option value="">All activity</option>
                @foreach($kinds as $k => $lbl)<option value="{{ $k }}" @selected(($f['kind'] ?? '') === $k)>{{ $lbl }} ({{ $count($k) }})</option>@endforeach
            </select></div>
        <div><label>Posted / uploaded by</label>
            <select name="user"><option value="">Anyone</option>
                @foreach($users as $u)<option value="{{ $u->id }}" @selected((string) ($f['user'] ?? '') === (string) $u->id)>{{ $u->name }}</option>@endforeach
            </select></div>
        <div><label>Municipality</label>
            <select name="municipality"><option value="">All municipalities</option>
                @foreach($municipalities as $m)<option value="{{ $m }}" @selected(($f['municipality'] ?? '') === $m)>{{ $m }}</option>@endforeach
            </select></div>
        <div><label>From</label><input type="date" name="from" value="{{ $f['from'] ?? '' }}"></div>
        <div><label>To</label><input type="date" name="to" value="{{ $f['to'] ?? '' }}"></div>
        <div style="display:flex;gap:6px"><button class="ga-btn primary" type="submit"><i class="fas fa-filter"></i> Apply</button>
            @if($filtered)<a class="ga-btn light" href="{{ route('monitoring.activity') }}">Reset</a>@endif</div>
    </form>

    <table class="mon-table">
        <thead><tr><th style="width:150px">Date &amp; Time</th><th>Activity</th><th>Record</th><th>Municipality</th><th>Posted / Uploaded By</th><th style="width:24px"></th></tr></thead>
        <tbody>
        @forelse($rows as $i => $e)
            @php [$ic, $fg, $bg] = $icons[$e->kind] ?? ['fa-circle', '#555', '#eee']; @endphp
            <tr class="ga-row" onclick="gaToggle({{ $i }}, this)">
                <td style="font-size:12px">
                    <div style="font-weight:700;color:#333">{{ $e->at?->format('M j, Y') ?? '—' }}</div>
                    <div style="color:#999">{{ $e->at?->format('g:i A') }}</div>
                </td>
                <td>
                    <span class="ga-kind" style="color:{{ $fg }}"><i class="fas {{ $ic }}" style="background:{{ $bg }}"></i>{{ $e->label }}</span>
                    <div style="font-size:11.5px;color:#777;margin:3px 0 0 33px">
                        @switch($e->kind)
                            @case('record') {{ $e->owner }} · {{ $e->lot_count }} lot{{ $e->lot_count == 1 ? '' : 's' }} @break
                            @case('upload') {{ \Illuminate\Support\Str::limit($e->item, 48) }}{{ $e->lot_number ? ' · Lot ' . $e->lot_number : ' · whole record' }} @break
                            @case('divide') Lot {{ $e->lot_number }} into {{ $e->lot_count }} lot{{ $e->lot_count == 1 ? '' : 's' }} @break
                            @case('pin') {{ $e->owner }} ({{ ucfirst($e->item_type ?? 'pin') }}) @break
                        @endswitch
                    </div>
                </td>
                <td style="font-weight:700;color:#1a3d1a">{{ $e->lsn ?? '—' }}</td>
                <td style="font-size:12px">{{ $e->municipality ?: '—' }}</td>
                <td style="font-size:12px">
                    @if($e->user_name)<div style="font-weight:600;color:#333">{{ $e->user_name }}</div><div style="color:#aaa;font-size:11px">{{ ucwords(str_replace('_', ' ', $e->user_role ?? '')) }}</div>
                    @elseif($e->user_id)<span style="color:#aaa">Deleted user</span>
                    @else<span style="color:#aaa">Not recorded</span>@endif
                </td>
                <td><i class="fas fa-chevron-right ga-chev"></i></td>
            </tr>
            <tr class="ga-detail" id="ga-d{{ $i }}" style="display:none"><td colspan="6"><div class="ga-grid">
                <div><span>Activity</span><b>{{ $e->label }}</b></div>
                <div><span>Date &amp; time</span><b>{{ $e->at?->format('F j, Y g:i A') ?? '—' }}</b></div>
                <div><span>{{ $e->kind === 'upload' ? 'Uploaded by' : 'Posted by' }}</span><b>{{ $e->user_name ?? ($e->user_id ? 'Deleted user' : 'Not recorded') }}</b></div>
                @if($e->lsn)<div><span>LSN</span><b>{{ $e->lsn }}</b></div>@endif
                <div><span>Municipality</span><b>{{ $e->municipality ?: '—' }}</b></div>
                @if($e->registered)<div><span>Date registered</span><b>{{ $e->registered->format('M j, Y') }}</b></div>@endif
                @switch($e->kind)
                    @case('record')
                        <div><span>Original owner</span><b>{{ $e->owner }}</b></div>
                        <div><span>Lots</span><b>{{ $e->lot_count }}</b></div>
                        <div><span>Total area</span><b>{{ number_format((float) $e->amount, 2) }} sqm ({{ number_format((float) $e->amount / 10000, 4) }} ha)</b></div>
                        @if($e->note)<div style="grid-column:1/-1"><span>Notes</span><b>{{ $e->note }}</b></div>@endif
                        @break
                    @case('upload')
                        <div><span>File name</span><b>{{ $e->item }}</b></div>
                        <div><span>File type</span><b>{{ $e->item_type ?: '—' }}</b></div>
                        <div><span>File size</span><b>{{ \App\Support\GisActivityLog::fileSize((float) $e->amount) }}</b></div>
                        <div><span>Attached to</span><b>{{ $e->lot_number ? 'Lot ' . $e->lot_number . ' (' . $e->owner . ')' : 'Whole record (' . $e->owner . ')' }}</b></div>
                        @if($e->flag)<div><span>Correction</span><b style="color:#c62828">Marked as needing correction</b></div>@endif
                        @if($e->note)<div style="grid-column:1/-1"><span>Remarks</span><b>{{ $e->note }}</b></div>@endif
                        @break
                    @case('divide')
                        <div><span>Lot divided</span><b>Lot {{ $e->lot_number }}</b></div>
                        <div><span>Lot owner</span><b>{{ $e->owner ?: '—' }}</b></div>
                        <div><span>Land type</span><b>{{ $e->item_type ?: '—' }}</b></div>
                        <div><span>Lot area</span><b>{{ number_format((float) $e->amount, 2) }} sqm</b></div>
                        <div><span>New lots</span><b>{{ $e->lot_count }}</b></div>
                        @if($e->note)<div style="grid-column:1/-1"><span>Notes</span><b>{{ $e->note }}</b></div>@endif
                        @break
                    @case('pin')
                        <div><span>Location</span><b>{{ $e->owner }}</b></div>
                        <div><span>Pin type</span><b>{{ ucfirst($e->item_type ?? '—') }}</b></div>
                        @break
                @endswitch
            </div></td></tr>
        @empty
            <tr class="empty-row"><td colspan="6">{{ $filtered ? 'No activity matches these filters.' : 'No GIS activity recorded yet.' }}</td></tr>
        @endforelse
        </tbody>
    </table>

    @if($total > $perPage)
    <div class="ga-pager">
        <span>Page {{ $page }} of {{ (int) ceil($total / $perPage) }}</span>
        <span style="display:flex;gap:6px">
            @if($page > 1)<a class="ga-btn light" href="{{ $pageUrl($page - 1) }}">&laquo; Newer</a>@endif
            @if($to < $total)<a class="ga-btn light" href="{{ $pageUrl($page + 1) }}">Older &raquo;</a>@endif
        </span>
    </div>
    @endif
</div>

@push('scripts')
<script>
function gaToggle(i, row) {
    const d = document.getElementById('ga-d' + i);
    const open = d.style.display === 'none';
    d.style.display = open ? '' : 'none';
    row.classList.toggle('open', open);
}
</script>
@endpush
@endsection
