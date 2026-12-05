@php $active = 'admins'; $pageTitle = 'Admin Accounts'; $pageSubtitle = 'Add or remove the administrators of the GIS and File Management.' @endphp
@extends('monitoring._layout')
@push('styles')
<style>
    .ad-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;align-items:start}
    .ad-form{display:grid;grid-template-columns:1fr 1fr;gap:8px;padding:14px 16px;border-top:1px solid #f0f0f0;background:#fafafa}
    .ad-form label{display:block;font-size:10.5px;font-weight:700;color:#888;text-transform:uppercase;letter-spacing:.3px;margin-bottom:3px}
    .ad-form input{width:100%;padding:7px 9px;border:1.5px solid #e0e0e0;border-radius:7px;font-size:12.5px;font-family:inherit;background:#fff}
    .ad-form .wide{grid-column:1/-1}
    .ad-btn{padding:8px 14px;border:none;border-radius:7px;font-size:12.5px;font-weight:700;cursor:pointer;font-family:inherit}
    .ad-btn.green{background:#1a3d1a;color:#fff}.ad-btn.red{background:#ffebee;color:#c62828}.ad-btn.ghost{background:#f0f0f0;color:#555}
    .ad-flash{padding:10px 14px;border-radius:8px;font-size:13px;margin-bottom:14px}
    .ad-note{font-size:11.5px;color:#888;padding:10px 16px;line-height:1.55}
    .ad-tag{display:inline-block;font-size:10.5px;font-weight:700;padding:2px 7px;border-radius:8px}
    dialog.ad-dlg{border:none;border-radius:12px;padding:20px;box-shadow:0 10px 40px rgba(0,0,0,.25);width:380px}
    dialog.ad-dlg::backdrop{background:rgba(0,0,0,.35)}
    @media(max-width:1100px){.ad-grid{grid-template-columns:1fr}}
</style>
@endpush
@section('content')

@if(session('success'))<div class="ad-flash" style="background:#e8f5e9;color:#2e7d32;border:1px solid #c8e6c9"><i class="fas fa-check-circle"></i> {{ session('success') }}</div>@endif
@if(session('error'))<div class="ad-flash" style="background:#ffebee;color:#c62828;border:1px solid #ffcdd2"><i class="fas fa-exclamation-circle"></i> {{ session('error') }}</div>@endif
@if($errors->any())<div class="ad-flash" style="background:#ffebee;color:#c62828;border:1px solid #ffcdd2"><i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}</div>@endif

<div class="ad-grid">
@foreach([['gis', 'GIS (DarLand)', 'fa-map-marked-alt', $gisAdmins], ['fm', 'File Management', 'fa-folder-open', $fmAdmins]] as [$sys, $title, $icon, $admins])
    <div class="card">
        <div class="card-hdr" style="display:flex;justify-content:space-between;align-items:center">
            <div>
                <div class="card-hdr-title"><i class="fas {{ $icon }}" style="color:#1a3d1a;margin-right:7px"></i>{{ $title }} admins</div>
                <div class="card-hdr-sub">{{ $sys === 'gis' ? 'Manage land records, plots, pins and GIS users.' : 'Manage E-BARs, KPIs, targets, templates and office accounts.' }}</div>
            </div>
            <span style="font-size:12px;color:#888">{{ $admins->count() }}</span>
        </div>
        @if($sys === 'fm' && $fmError)
            <div class="ad-note" style="color:#c62828">{{ $fmError }}</div>
        @else
        <table class="mon-table">
            <thead><tr><th>Name</th><th>Email</th><th>{{ $sys === 'gis' ? 'Added' : 'Last active' }}</th><th></th></tr></thead>
            <tbody>
            @forelse($admins as $a)
                <tr>
                    <td style="font-weight:700;color:#333">{{ $a->name }}@if($a->username)<div style="font-size:11px;color:#aaa;font-weight:500">{{ '@' . $a->username }}</div>@endif</td>
                    <td style="font-size:12px">{{ $a->email }}
                        @if($sys === 'fm' && !isset($gisLogins[strtolower($a->email)]))<div><span class="ad-tag" style="background:#fff3e0;color:#e65100" title="There is no GIS sign-in account with this email, so this admin cannot sign in through the GIS">no GIS sign-in</span></div>@endif
                    </td>
                    <td style="font-size:12px;color:#888">
                        @if($sys === 'gis'){{ $a->created_at?->timezone('Asia/Manila')->format('M j, Y') ?? '—' }}
                        @else{{ $a->last_activity ? $a->last_activity->diffForHumans() : 'Never' }}@endif
                    </td>
                    <td style="text-align:right">
                        @if($admins->count() > 1)
                        <button type="button" class="ad-btn red" style="padding:5px 10px;font-size:11.5px" onclick="adRemove('{{ $sys }}', {{ $a->id }}, @js($a->name))"><i class="fas fa-user-minus"></i> Remove</button>
                        @else<span style="font-size:11px;color:#aaa" title="A system always keeps at least one admin">last admin</span>@endif
                    </td>
                </tr>
            @empty
                <tr class="empty-row"><td colspan="4">No admins.</td></tr>
            @endforelse
            </tbody>
        </table>

        <form method="POST" action="{{ route('monitoring.admins.store') }}" class="ad-form" autocomplete="off">
            @csrf
            <input type="hidden" name="system" value="{{ $sys }}">
            <div class="wide" style="font-size:12.5px;font-weight:800;color:#1a3d1a"><i class="fas fa-user-plus"></i> Add a {{ $title }} admin</div>
            <div><label>Full name</label><input name="name" required maxlength="255" value="{{ old('system') === $sys ? old('name') : '' }}"></div>
            <div><label>Username (optional)</label><input name="username" maxlength="255" value="{{ old('system') === $sys ? old('username') : '' }}"></div>
            <div class="wide"><label>Email (used to sign in)</label><input type="email" name="email" required maxlength="255" value="{{ old('system') === $sys ? old('email') : '' }}"></div>
            <div><label>Password</label><input type="password" name="password" required minlength="8" autocomplete="new-password"></div>
            <div><label>Repeat password</label><input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></div>
            <div class="wide"><label>Your monitoring password (to confirm)</label><input type="password" name="confirm_password" required autocomplete="current-password"></div>
            <div class="wide"><button class="ad-btn green"><i class="fas fa-user-plus"></i> Add admin</button></div>
        </form>
        @endif
        <div class="ad-note">
            @if($sys === 'gis')
                Everyone signs in at the GIS login page. A GIS admin goes to the GIS dashboard.
            @else
                A File Management admin also gets a GIS sign-in with the same email and password; signing in at the GIS login page takes them to File Management.
                Removing the admin removes both. Accounts that submitted E-BAR reports cannot be removed here.
            @endif
        </div>
    </div>
@endforeach
</div>

<dialog class="ad-dlg" id="adDlg">
    <form method="POST" id="adDlgForm">
        @csrf @method('DELETE')
        <div style="font-size:15px;font-weight:800;color:#c62828;margin-bottom:6px"><i class="fas fa-user-minus"></i> Remove admin</div>
        <div style="font-size:13px;color:#444;margin-bottom:12px" id="adDlgText"></div>
        <label style="display:block;font-size:10.5px;font-weight:700;color:#888;text-transform:uppercase;margin-bottom:3px">Your monitoring password</label>
        <input type="password" name="confirm_password" required autocomplete="current-password" style="width:100%;padding:8px 10px;border:1.5px solid #e0e0e0;border-radius:7px;font-size:13px;margin-bottom:14px">
        <div style="display:flex;gap:8px;justify-content:flex-end">
            <button type="button" class="ad-btn ghost" onclick="document.getElementById('adDlg').close()">Cancel</button>
            <button class="ad-btn" style="background:#c62828;color:#fff">Remove</button>
        </div>
    </form>
</dialog>

@push('scripts')
<script>
function adRemove(sys, id, name) {
    document.getElementById('adDlgForm').action = @js(url('/monitoring/admins')) + '/' + sys + '/' + id;
    document.getElementById('adDlgText').textContent = 'Remove ' + name + ' as ' + (sys === 'gis' ? 'a GIS' : 'a File Management') + ' admin? They will no longer be able to sign in as an admin.';
    document.getElementById('adDlg').showModal();
}
</script>
@endpush
@endsection
