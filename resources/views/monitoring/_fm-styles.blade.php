@push('styles')
<style>
    .fm-stats{display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:20px}
    .st{display:inline-block;padding:3px 9px;border-radius:10px;font-size:11px;font-weight:700;white-space:nowrap}
    .st-submitted{background:#fff8e1;color:#e65100}
    .st-returned{background:#ffebee;color:#c62828}
    .st-registered{background:#e8f5e9;color:#2e7d32}
    .st-late{background:#ffebee;color:#c62828}
    .st-ontime{background:#e8f5e9;color:#2e7d32}
    .st-final{background:#e8f5e9;color:#2e7d32}
    .st-draft{background:#eceff1;color:#546e7a}
    .st-blocked{background:#ffebee;color:#c62828}
    .st-kpi{background:#e3eeff;color:#1565c0}
    .st-workflow{background:#f3e5f5;color:#6a1b9a}
    .fm-office{display:inline-block;min-width:54px;text-align:center;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:800;background:#1a3d1a;color:#fff}
    .fm-row{cursor:pointer}
    .fm-row td{vertical-align:top}
    .fm-chev{color:#bbb;transition:transform .15s}
    .fm-row.open .fm-chev{transform:rotate(90deg)}
    .fm-detail td{background:#fbfcfb !important;padding:0 14px 14px 30px}
    .fm-box{border:1px solid #eef2ee;border-radius:8px;background:#fff;padding:12px 14px}
    .fm-kv{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:8px 18px}
    .fm-kv div span{display:block;font-size:10px;font-weight:700;color:#aaa;text-transform:uppercase;letter-spacing:.4px}
    .fm-kv div b{font-size:12.5px;color:#333;font-weight:600;word-break:break-word}
    .fm-tl{margin:10px 0 0;padding:0;list-style:none}
    .fm-tl li{display:flex;gap:10px;font-size:12px;color:#555;padding:5px 0;border-top:1px dashed #eee}
    .fm-tl li time{color:#999;min-width:130px}
    .fm-note{font-size:11px;color:#999;margin-top:2px}
    @media (max-width:1100px){.fm-stats{grid-template-columns:repeat(3,1fr)}}
</style>
@endpush
@push('scripts')
<script>
function fmToggle(id, row) {
    const d = document.getElementById(id);
    const open = d.style.display === 'none';
    d.style.display = open ? '' : 'none';
    row.classList.toggle('open', open);
}
</script>
@endpush
