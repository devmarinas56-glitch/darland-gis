@php $active='fm-files'; $pageTitle='File Monitoring'; $pageSubtitle='E-BAR report submissions across all programs.' @endphp
@extends('monitoring._layout')
@section('content')

@if($fmStats)
<div class="stat-row">
    <div class="stat-card blue"><div class="sc-label">Total Reports</div><div class="sc-val">{{ $fmStats['total_reports'] }}</div></div>
    <div class="stat-card green"><div class="sc-label">Approved</div><div class="sc-val" style="color:#2e7d32">{{ $fmStats['approved'] }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Submitted</div><div class="sc-val" style="color:#f59e0b">{{ $fmStats['submitted'] }}</div></div>
    <div class="stat-card red"><div class="sc-label">Returned</div><div class="sc-val" style="color:#e53935">{{ $fmStats['returned'] }}</div></div>
</div>

<div class="card">
    <div class="card-hdr">
        <div class="card-hdr-title"><i class="fas fa-file-alt" style="color:#1565c0;margin-right:7px"></i>E-BAR Reports</div>
        <div class="card-hdr-sub">{{ $fmStats['total_reports'] }} total submissions</div>
    </div>
    @if(!empty($fmStats['reports']))
    <div style="overflow-x:auto">
        <table class="mon-table">
            <thead><tr>
                <th>Title</th><th>Program</th><th>Submitted By</th><th>Role</th><th>Status</th><th>Date</th>
            </tr></thead>
            <tbody>
            @foreach($fmStats['reports'] as $r)
            <tr>
                <td style="font-weight:600">{{ $r['title'] ?? 'Report #'.$r['id'] }}</td>
                <td><span style="font-size:11px;font-weight:700;text-transform:uppercase;color:#555">{{ $r['program'] ?? '—' }}</span></td>
                <td>{{ $r['user_name'] ?? '—' }}</td>
                <td><span style="font-size:10px;font-weight:700;color:#888">{{ $r['user_role'] ?? '' }}</span></td>
                <td>
                    <span class="badge badge-{{ $r['status'] }}">{{ ucfirst($r['status']) }}</span>
                </td>
                <td style="color:#aaa;font-size:12px">{{ $r['created_at'] }}</td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div style="padding:32px;text-align:center;color:#bbb">No reports on record yet.</div>
    @endif
</div>
@else
<div class="card"><div style="padding:48px;text-align:center;color:#bbb"><i class="fas fa-plug" style="font-size:32px;display:block;margin-bottom:12px"></i>File Management system not responding. <a href="{{ route('monitoring.fm-files') }}">Refresh</a></div></div>
@endif
@endsection
