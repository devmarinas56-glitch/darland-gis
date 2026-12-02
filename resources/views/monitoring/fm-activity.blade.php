@php $active='fm-activity'; $pageTitle='Activity History'; $pageSubtitle='Recent file and report activity across all programs.' @endphp
@extends('monitoring._layout')
@section('content')

@if($fmStats)
<div class="stat-row">
    <div class="stat-card blue"><div class="sc-label">Total Events</div><div class="sc-val">{{ count($fmStats['events'] ?? []) }}</div></div>
    <div class="stat-card green"><div class="sc-label">Approved</div><div class="sc-val" style="color:#2e7d32">{{ $fmStats['approved'] }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Submitted</div><div class="sc-val" style="color:#f59e0b">{{ $fmStats['submitted'] }}</div></div>
    <div class="stat-card blue"><div class="sc-label">Files</div><div class="sc-val">{{ $fmStats['total_files'] }}</div></div>
</div>

<div class="card">
    <div class="card-hdr">
        <div class="card-hdr-title"><i class="fas fa-history" style="color:#1565c0;margin-right:7px"></i>Recent Activity</div>
    </div>
    @if(!empty($fmStats['events']))
    <div style="overflow-x:auto">
        <table class="mon-table">
            <thead><tr><th>Ref</th><th>Activity</th><th>By</th><th>Role</th><th>Result</th><th>Date</th></tr></thead>
            <tbody>
            @foreach($fmStats['events'] as $e)
            <tr>
                <td style="font-size:11px;font-weight:700;color:#888">{{ $e['ref'] }}</td>
                <td>{{ $e['activity'] }}</td>
                <td>{{ $e['by'] }}</td>
                <td><span style="font-size:10px;font-weight:700;color:#888">{{ $e['role'] }}</span></td>
                <td><span class="badge badge-{{ $e['status'] }}">{{ $e['result'] }}</span></td>
                <td style="color:#aaa;font-size:12px">{{ $e['time_label'] }}</td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div style="padding:32px;text-align:center;color:#bbb">No activity recorded yet.</div>
    @endif
</div>
@else
<div class="card"><div style="padding:48px;text-align:center;color:#bbb"><i class="fas fa-plug" style="font-size:32px;display:block;margin-bottom:12px"></i>File Management system not responding. <a href="{{ route('monitoring.fm-activity') }}">Refresh</a></div></div>
@endif
@endsection
