@extends('monitoring._layout')
@php $active = 'land-report'; $pageTitle = 'Generate Land Report'; @endphp
@section('content')

<style>
    .report-filter-card { background:white;border-radius:12px;padding:20px 24px;box-shadow:0 2px 8px rgba(0,0,0,0.07);margin-bottom:20px }
    .report-filter-grid { display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;margin-bottom:14px }
    .rf-label  { font-size:11px;font-weight:700;color:#555;text-transform:uppercase;letter-spacing:0.4px;margin-bottom:4px }
    .rf-input  { width:100%;padding:8px 10px;border:1.5px solid #ddd;border-radius:7px;font-size:13px;color:#333;outline:none;transition:border 0.15s }
    .rf-input:focus { border-color:#1a3d1a }
    .rf-select { width:100%;padding:8px 10px;border:1.5px solid #ddd;border-radius:7px;font-size:13px;color:#333;outline:none;background:white }
    .btn-generate { padding:9px 22px;background:#1a3d1a;color:white;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;display:flex;align-items:center;gap:7px }
    .btn-generate:hover { background:#2a5c2a }
    .btn-print   { padding:9px 18px;background:#1565c0;color:white;border:none;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:7px }
    .btn-clear   { padding:9px 16px;background:#f5f5f5;color:#555;border:1px solid #ddd;border-radius:8px;font-size:13px;cursor:pointer }
    .report-section { background:white;border-radius:12px;padding:20px 24px;box-shadow:0 2px 8px rgba(0,0,0,0.07);margin-bottom:18px }
    .rpt-title { font-size:15px;font-weight:800;color:#1a3d1a;margin-bottom:14px;display:flex;align-items:center;gap:8px }
    .rpt-stat-row { display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:12px;margin-bottom:16px }
    .rpt-stat { padding:12px 16px;border-radius:9px;text-align:center }
    .rpt-stat .n { font-size:22px;font-weight:800 }
    .rpt-stat .l { font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.3px;margin-top:2px }
    .rpt-table { width:100%;border-collapse:collapse;font-size:13px }
    .rpt-table th { background:#f0f7f0;padding:9px 14px;text-align:left;font-size:11px;font-weight:700;color:#1a3d1a;text-transform:uppercase;border-bottom:2px solid #c8e6c9 }
    .rpt-table td { padding:9px 14px;border-bottom:1px solid #f0f0f0;vertical-align:top }
    .rpt-table tr:last-child td { border-bottom:none }
    .rpt-table tr:hover td { background:#f9f9f9 }
    .badge-v { background:#e8f5e9;color:#2e7d32;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700 }
    .badge-r { background:#fff8e1;color:#e65100;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700 }
    .badge-p { background:#ffebee;color:#c62828;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:700 }
    .no-results { text-align:center;padding:40px;color:#aaa;font-size:14px }
    @media print {
        .sidebar,.report-filter-card,.btn-print,.btn-generate,.btn-clear { display:none!important }
        .main-content { margin-left:0!important }
        .report-section { box-shadow:none;border:1px solid #e0e0e0 }
        .rpt-table th { background:#f0f0f0!important;-webkit-print-color-adjust:exact }
        body { background:white }
    }
</style>

{{-- ── Page header ── --}}
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:18px">
    <div>
        <h2 style="font-size:19px;font-weight:800;color:#1a2744;margin-bottom:3px"><i class="fas fa-file-alt" style="color:#1a3d1a;margin-right:8px"></i>Generate Land Report</h2>
        <p style="font-size:12.5px;color:#888">Filter surveys by location, area, land type, or date range to generate a targeted report.</p>
    </div>
    @if($generated && $totalSurveys > 0)
    <button class="btn-print" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
    @endif
</div>

{{-- ── Filter form ── --}}
<div class="report-filter-card">
    <form method="GET" action="{{ route('monitoring.land-report') }}" id="reportForm">
        <div style="font-size:13px;font-weight:700;color:#1a3d1a;margin-bottom:14px"><i class="fas fa-filter" style="margin-right:6px"></i>Filter Options</div>
        <div class="report-filter-grid">
            {{-- Municipality --}}
            <div>
                <div class="rf-label">Municipality / City</div>
                <select name="municipality" class="rf-select">
                    <option value="">— All Municipalities —</option>
                    @foreach($allMunis as $m)
                        <option value="{{ $m }}" {{ ($filters['municipality'] ?? '') === $m ? 'selected' : '' }}>{{ $m }}</option>
                    @endforeach
                </select>
            </div>
            {{-- Barangay --}}
            <div>
                <div class="rf-label">Barangay / Area</div>
                <input type="text" name="barangay" class="rf-input" placeholder="e.g. Poblacion" value="{{ $filters['barangay'] ?? '' }}">
            </div>
            {{-- Land type --}}
            <div>
                <div class="rf-label">Land Type</div>
                <select name="land_type" class="rf-select">
                    <option value="">— All Types —</option>
                    @foreach(['agricultural','residential','commercial','industrial','government','other'] as $lt)
                        <option value="{{ $lt }}" {{ ($filters['landType'] ?? '') === $lt ? 'selected' : '' }}>{{ ucfirst($lt) }}</option>
                    @endforeach
                </select>
            </div>
            {{-- Search --}}
            <div>
                <div class="rf-label">Search (LSN / Owner)</div>
                <input type="text" name="search" class="rf-input" placeholder="e.g. Psd-123 or Juan dela Cruz" value="{{ $filters['search'] ?? '' }}">
            </div>
            {{-- Area range --}}
            <div>
                <div class="rf-label">Min Area (hectares)</div>
                <input type="number" name="min_area_ha" class="rf-input" placeholder="e.g. 0.5" step="0.01" min="0" value="{{ $filters['minAreaHa'] ?? '' }}">
            </div>
            <div>
                <div class="rf-label">Max Area (hectares)</div>
                <input type="number" name="max_area_ha" class="rf-input" placeholder="e.g. 10" step="0.01" min="0" value="{{ $filters['maxAreaHa'] ?? '' }}">
            </div>
            {{-- Date range --}}
            <div>
                <div class="rf-label">Date Registered From</div>
                <input type="date" name="date_from" class="rf-input" value="{{ $filters['dateFrom'] ?? '' }}">
            </div>
            <div>
                <div class="rf-label">Date Registered To</div>
                <input type="date" name="date_to" class="rf-input" value="{{ $filters['dateTo'] ?? '' }}">
            </div>
        </div>
        <div style="display:flex;gap:10px;align-items:center">
            <button type="submit" class="btn-generate"><i class="fas fa-search"></i> Generate Report</button>
            <a href="{{ route('monitoring.land-report') }}" class="btn-clear">Clear Filters</a>
        </div>
    </form>
</div>

@if(!$generated)
{{-- Prompt --}}
<div class="report-section">
    <div class="no-results">
        <i class="fas fa-file-alt" style="font-size:36px;color:#ddd;margin-bottom:12px;display:block"></i>
        Set filters above and click <strong>Generate Report</strong> to view land survey data for a specific location or area.
    </div>
</div>

@elseif($totalSurveys === 0)
<div class="report-section">
    <div class="no-results">
        <i class="fas fa-search" style="font-size:36px;color:#ddd;margin-bottom:12px;display:block"></i>
        No surveys found matching the selected filters.
        <br><a href="{{ route('monitoring.land-report') }}" style="color:#1a3d1a;font-weight:600;margin-top:8px;display:inline-block">Clear filters</a>
    </div>
</div>

@else
{{-- ── Report header (print-friendly) ── --}}
<div class="report-section" style="border-left:4px solid #1a3d1a">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px">
        <div>
            <div style="font-size:17px;font-weight:800;color:#1a2744">DAR Pangasinan — Land Survey Report</div>
            <div style="font-size:12px;color:#888;margin-top:3px">Generated: {{ now()->format('F d, Y g:i A') }}</div>
            @php
                $filterParts = [];
                if ($filters['municipality']) $filterParts[] = 'Municipality: ' . $filters['municipality'];
                if ($filters['barangay'])     $filterParts[] = 'Barangay: ' . $filters['barangay'];
                if ($filters['landType'])     $filterParts[] = 'Land Type: ' . ucfirst($filters['landType']);
                if ($filters['minAreaHa'])    $filterParts[] = 'Min Area: ' . $filters['minAreaHa'] . ' ha';
                if ($filters['maxAreaHa'])    $filterParts[] = 'Max Area: ' . $filters['maxAreaHa'] . ' ha';
                if ($filters['dateFrom'])     $filterParts[] = 'From: ' . $filters['dateFrom'];
                if ($filters['dateTo'])       $filterParts[] = 'To: ' . $filters['dateTo'];
                if ($filters['search'])       $filterParts[] = 'Search: ' . $filters['search'];
            @endphp
            @if($filterParts)
            <div style="font-size:11.5px;color:#666;margin-top:5px">Filters applied: {{ implode(' · ', $filterParts) }}</div>
            @endif
        </div>
        <img src="/images/dar-logo.png" alt="DAR" style="height:48px;object-fit:contain" onerror="this.style.display='none'">
    </div>
</div>

{{-- ── Summary stats ── --}}
<div class="report-section">
    <div class="rpt-title"><i class="fas fa-chart-pie"></i> Summary</div>
    <div class="rpt-stat-row">
        <div class="rpt-stat" style="background:#e8f5e9">
            <div class="n" style="color:#1a3d1a">{{ number_format($totalSurveys) }}</div>
            <div class="l" style="color:#2e7d32">Total Surveys</div>
        </div>
        <div class="rpt-stat" style="background:#e3f2fd">
            <div class="n" style="color:#1565c0">{{ number_format($totalAreaHa, 4) }}</div>
            <div class="l" style="color:#1565c0">Total Area (ha)</div>
        </div>
        <div class="rpt-stat" style="background:#f3e5f5">
            <div class="n" style="color:#7b1fa2">{{ number_format($totalLots) }}</div>
            <div class="l" style="color:#7b1fa2">Total Lots</div>
        </div>
        <div class="rpt-stat" style="background:#e8f5e9">
            <div class="n" style="color:#2e7d32">{{ $validated }}</div>
            <div class="l" style="color:#2e7d32">Validated</div>
        </div>
        <div class="rpt-stat" style="background:#fff8e1">
            <div class="n" style="color:#e65100">{{ $forReview }}</div>
            <div class="l" style="color:#e65100">For Review</div>
        </div>
        <div class="rpt-stat" style="background:#ffebee">
            <div class="n" style="color:#c62828">{{ $pending }}</div>
            <div class="l" style="color:#c62828">Pending</div>
        </div>
    </div>
    @if($totalSurveys > 0)
    <div style="font-size:12px;color:#888">Avg area per survey: {{ number_format($totalAreaHa / $totalSurveys, 4) }} ha · Avg lots per survey: {{ number_format($totalLots / $totalSurveys, 1) }}</div>
    @endif
</div>

{{-- ── Municipality breakdown ── --}}
@if($byMuni->count() > 1)
<div class="report-section">
    <div class="rpt-title"><i class="fas fa-map-marker-alt" style="color:#e53935"></i> By Municipality</div>
    <table class="rpt-table">
        <thead><tr>
            <th>Municipality</th>
            <th>Surveys</th>
            <th>Lots</th>
            <th>Total Area (ha)</th>
            <th>Avg Area/Survey</th>
        </tr></thead>
        <tbody>
        @foreach($byMuni as $row)
        <tr>
            <td style="font-weight:700">{{ $row['municipality'] }}</td>
            <td>{{ $row['surveys'] }}</td>
            <td>{{ number_format($row['lots']) }}</td>
            <td>{{ number_format($row['area_ha'], 4) }}</td>
            <td>{{ $row['surveys'] > 0 ? number_format($row['area_ha'] / $row['surveys'], 4) : '—' }} ha</td>
        </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endif

{{-- ── Survey listing ── --}}
<div class="report-section">
    <div class="rpt-title"><i class="fas fa-list"></i> Survey Records ({{ number_format($totalSurveys) }})</div>
    <div style="overflow-x:auto">
    <table class="rpt-table">
        <thead><tr>
            <th>#</th>
            <th>LSN</th>
            <th>Original Owner</th>
            <th>Municipality</th>
            <th>Barangay</th>
            <th>Area (ha)</th>
            <th>Lots</th>
            <th>Land Types</th>
            <th>Date Registered</th>
            <th>Status</th>
        </tr></thead>
        <tbody>
        @foreach($surveys as $i => $s)
        <tr>
            <td style="color:#aaa;font-size:11px">{{ $i + 1 }}</td>
            <td style="font-weight:700;color:#1a2744">{{ $s->lsn }}</td>
            <td>{{ $s->original_owner }}</td>
            <td>{{ $s->municipality }}</td>
            <td>{{ $s->barangay !== 'N/A' ? $s->barangay : '—' }}</td>
            <td>{{ number_format($s->area_ha, 4) }}</td>
            <td>{{ $s->lot_count }}</td>
            <td style="font-size:11.5px">
                @foreach($s->land_types as $lt)
                    <span style="display:inline-block;padding:1px 6px;border-radius:4px;background:#f0f0f0;margin:1px;font-size:10.5px">{{ ucfirst($lt) }}</span>
                @endforeach
            </td>
            <td style="font-size:12px;color:#666">{{ $s->date_registered ? \Carbon\Carbon::parse($s->date_registered)->format('M d, Y') : '—' }}</td>
            <td>
                @if($s->status === 'validated')    <span class="badge-v">Validated</span>
                @elseif($s->status === 'for_review') <span class="badge-r">For Review</span>
                @else <span class="badge-p">Pending</span>
                @endif
            </td>
        </tr>
        @endforeach
        </tbody>
    </table>
    </div>
</div>
@endif

@endsection
