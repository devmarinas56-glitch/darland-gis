@php $active='fm-system'; $pageTitle='System Information'; $pageSubtitle='System overview and access permissions.' @endphp
@extends('monitoring._layout')
@section('content')
@include('monitoring._fm-error')
@if(empty($fmError))

<div class="two-col">
    <div class="card">
        <div class="card-hdr"><div class="card-hdr-title">System Overview</div><div class="card-hdr-sub">DAR monitoring workspace</div></div>
        <div class="card-body" style="padding:0">
            <table class="mon-table">
                <tr><td style="color:#888;width:140px">System Name</td><td style="font-weight:600">DAR File Management Monitoring System</td></tr>
                <tr><td style="color:#888">System Purpose</td><td style="color:#1a3d1a;font-weight:600">Read-only oversight of E-BAR reporting</td></tr>
                <tr><td style="color:#888">Access Level</td><td style="font-weight:600">Authorized DAR Heads</td></tr>
                <tr><td style="color:#888">System Mode</td><td style="font-weight:600;color:#6a1b9a">Monitoring / View only</td></tr>
                <tr><td style="color:#888">Data Source</td><td style="font-weight:600">File Management System</td></tr>
                <tr><td style="color:#888">E-BAR Reports</td><td style="font-weight:700;color:#1565c0">{{ $stats['submissions'] }}</td></tr>
                <tr><td style="color:#888">Evidence Files</td><td style="font-weight:700">{{ $stats['evidence'] }}</td></tr>
                <tr><td style="color:#888">KPIs in the Forms</td><td style="font-weight:700">{{ $stats['kpis'] }}</td></tr>
                <tr><td style="color:#888">Templates</td><td style="font-weight:700">{{ $stats['templates'] }}</td></tr>
                <tr><td style="color:#888">Logged KPI Changes</td><td style="font-weight:700">{{ $stats['changes'] }}</td></tr>
                <tr><td style="color:#888">User Accounts</td><td style="font-weight:700">{{ $users->count() }}</td></tr>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-hdr"><div class="card-hdr-title">Access Permissions</div><div class="card-hdr-sub">Monitoring role permissions</div></div>
        <div class="card-body" style="padding:0">
            @php $perms = ['View E-BAR reports and deadlines'=>true,'View review history and activity logs'=>true,'View evidence and templates'=>true,'View reporting performance'=>true,'Submit, review, register or return reports'=>false,'Change KPIs, targets or templates'=>false]; @endphp
            <table class="mon-table">
                @foreach($perms as $perm => $allowed)
                <tr><td>{{ $perm }}</td><td style="text-align:right;font-weight:700;color:{{ $allowed ? '#2e7d32' : '#e53935' }}">{{ $allowed ? 'Allowed' : 'Not allowed' }}</td></tr>
                @endforeach
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-hdr"><div class="card-hdr-title">Monitoring Scope</div><div class="card-hdr-sub">Read-only access for authorised DAR Heads.</div></div>
    <div class="card-body">
        <p style="font-size:13px;color:#555;margin-bottom:12px">Authorised DAR heads can follow each office's E-BAR submissions, the Planning Office review, KPI and target changes, and the consolidated reports.</p>
        <div style="background:#e8f5e9;border:1px solid #c8e6c9;border-radius:8px;padding:12px 16px">
            <div style="font-size:11px;font-weight:800;color:#1a3d1a;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:4px">Access Policy</div>
            <p style="font-size:12.5px;color:#2e7d32">Submitting, reviewing, registering and returning reports, and managing KPIs and targets, are done only in the File Management System.</p>
        </div>
    </div>
</div>

@if($users->isNotEmpty())
<div class="card">
    <div class="card-hdr"><div class="card-hdr-title">System Users</div><div class="card-hdr-sub">Active accounts in the File Management System</div></div>
    <table class="mon-table">
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Last Active</th></tr></thead>
        <tbody>
            @foreach($users as $i => $u)
            <tr>
                <td style="color:#aaa">{{ $i+1 }}</td>
                <td style="font-weight:600">{{ $u->name }}</td>
                <td style="font-size:12px;color:#888">{{ $u->email }}</td>
                <td><span class="badge badge-submitted" style="background:#e8f5e9;color:#1a3d1a">{{ $u->role_label }}</span></td>
                <td style="font-size:12px;color:#888">{{ $u->last_activity ? $u->last_activity->diffForHumans() : 'Never' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endif
@endsection
