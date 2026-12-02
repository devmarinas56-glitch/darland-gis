@php $active='fm-documents'; $pageTitle='Documents'; $pageSubtitle='Admin documents and department templates.' @endphp
@extends('monitoring._layout')
@section('content')

@if($fmStats)
<div class="stat-row">
    <div class="stat-card blue"><div class="sc-label">Total Documents</div><div class="sc-val">{{ $fmStats['total_docs'] }}</div></div>
    <div class="stat-card amber"><div class="sc-label">Templates</div><div class="sc-val" style="color:#f59e0b">{{ $fmStats['total_templates'] }}</div></div>
    <div class="stat-card green"><div class="sc-label">Files Stored</div><div class="sc-val" style="color:#2e7d32">{{ $fmStats['total_files'] }}</div></div>
    <div class="stat-card blue"><div class="sc-label">Staff Users</div><div class="sc-val">{{ $fmStats['total_users'] }}</div></div>
</div>

<div class="card">
    <div class="card-hdr">
        <div class="card-hdr-title"><i class="fas fa-folder" style="color:#1565c0;margin-right:7px"></i>Admin Documents</div>
        <div class="card-hdr-sub">{{ $fmStats['total_docs'] }} documents on record</div>
    </div>
    @if(!empty($fmStats['documents']))
    <div style="overflow-x:auto">
        <table class="mon-table">
            <thead><tr><th>Title</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            @foreach($fmStats['documents'] as $d)
            <tr>
                <td style="font-weight:600">{{ $d['title'] }}</td>
                <td><span class="badge badge-{{ $d['status'] ?? 'pending' }}">{{ ucfirst($d['status'] ?? 'pending') }}</span></td>
                <td style="color:#aaa;font-size:12px">{{ $d['created_at'] }}</td>
            </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div style="padding:32px;text-align:center;color:#bbb">No documents on record yet.</div>
    @endif
</div>
@else
<div class="card"><div style="padding:48px;text-align:center;color:#bbb"><i class="fas fa-plug" style="font-size:32px;display:block;margin-bottom:12px"></i>File Management system not responding. <a href="{{ route('monitoring.fm-documents') }}">Refresh</a></div></div>
@endif
@endsection
