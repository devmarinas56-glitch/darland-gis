@php $active='fm-system'; $pageTitle='System Information'; $pageSubtitle='Staff accounts and system usage overview.' @endphp
@extends('monitoring._layout')
@section('content')

@if($fmStats)
<div class="stat-row">
    <div class="stat-card blue"><div class="sc-label">Staff Users</div><div class="sc-val">{{ $fmStats['total_users'] }}</div></div>
    <div class="stat-card green"><div class="sc-label">Total Reports</div><div class="sc-val" style="color:#2e7d32">{{ $fmStats['total_reports'] }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Documents</div><div class="sc-val" style="color:#f59e0b">{{ $fmStats['total_docs'] }}</div></div>
    <div class="stat-card blue"><div class="sc-label">Templates</div><div class="sc-val">{{ $fmStats['total_templates'] }}</div></div>
</div>

<div class="card">
    <div class="card-hdr">
        <div class="card-hdr-title"><i class="fas fa-users" style="color:#1565c0;margin-right:7px"></i>Staff Accounts</div>
        <div class="card-hdr-sub">{{ $fmStats['total_users'] }} registered staff</div>
    </div>
    @if(!empty($fmStats['users']))
    <div style="overflow-x:auto">
        <table class="mon-table">
            <thead><tr><th>Name</th><th>Email</th><th>Role / Program</th></tr></thead>
            <tbody>
            @foreach($fmStats['users'] as $u)
            <tr>
                <td style="font-weight:600">{{ $u['name'] }}</td>
                <td style="color:#888;font-size:12px">{{ $u['email'] }}</td>
                <td><span style="font-size:11px;font-weight:700;padding:2px 8px;background:#e8f5e9;color:#1a3d1a;border-radius:8px">{{ $u['role'] }}</span></td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div style="padding:32px;text-align:center;color:#bbb">No staff accounts found.</div>
    @endif
</div>
@else
<div class="card"><div style="padding:48px;text-align:center;color:#bbb"><i class="fas fa-plug" style="font-size:32px;display:block;margin-bottom:12px"></i>File Management system not responding. <a href="{{ route('monitoring.fm-system') }}">Refresh</a></div></div>
@endif
@endsection
