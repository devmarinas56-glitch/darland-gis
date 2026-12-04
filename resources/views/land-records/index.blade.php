<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Land Records - DarLand GIS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css"/>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #e8e8e8; display: flex; min-height: 100vh; }

        /* ── Sidebar ── */
        .sidebar { width: 200px; background: #1a2744; display: flex; flex-direction: column; position: fixed; height: 100vh; left: 0; top: 0; z-index: 1000; overflow: hidden; }
        .logo-section { padding: 20px 15px; display: flex; align-items: center; justify-content: center; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .logo-section img { width: 50px; height: 50px; }
        .nav-menu { flex: 1; padding: 15px 0; }
        .nav-item { display: flex; align-items: center; padding: 14px 20px; color: rgba(255,255,255,0.7); text-decoration: none; gap: 12px; font-size: 13px; font-weight: 500; text-transform: uppercase; letter-spacing: 0.5px; transition: all 0.2s; }
        .nav-item i { font-size: 16px; width: 18px; }
        .nav-item:hover { background: rgba(255,255,255,0.1); color: white; }
        .nav-item.active { background: rgba(255,255,255,0.15); color: white; }
        .logout-section { padding: 15px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn { width: 100%; padding: 11px; background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.7); border-radius: 6px; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 13px; text-transform: uppercase; text-decoration: none; transition: all 0.2s; }
        .logout-btn:hover { background: rgba(255,255,255,0.2); color: white; }

        /* ── Layout ── */
        .main-content { flex: 1; margin-left: 200px; display: flex; flex-direction: column; height: 100vh; overflow: hidden; }
        .top-bar { background: white; padding: 12px 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 4px rgba(0,0,0,0.08); flex-shrink: 0; }
        .page-title { font-size: 16px; font-weight: 700; color: #1a2744; }
        .user-avatar { width: 34px; height: 34px; border-radius: 50%; background: #1a2744; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700; font-size: 12px; }
        .user-name { font-size: 13px; font-weight: 600; color: #333; }
        .user-role-label { font-size: 11px; color: #999; }

        /* ── Workspace ── */
        .workspace { display: grid; grid-template-columns: 1fr 340px; flex: 1; overflow: hidden; }
        #map { width: 100%; height: 100%; }
        .map-wrap { position: relative; height: 100%; }
        .map-hint { position: absolute; bottom: 12px; left: 50%; transform: translateX(-50%); background: rgba(26,39,68,0.85); color: white; padding: 7px 16px; border-radius: 20px; font-size: 12px; z-index: 800; pointer-events: none; transition: opacity 0.3s; }
        .map-hint.hide { opacity: 0; }

        /* ── Right panel ── */
        .right-panel { background: #f4f5f7; border-left: 1px solid #e0e0e0; display: flex; flex-direction: column; overflow: hidden; }
        .panel-tabs { display: flex; border-bottom: 2px solid #e0e0e0; background: white; flex-shrink: 0; }
        .tab-btn { flex: 1; padding: 11px 4px; font-size: 11px; font-weight: 600; color: #888; border: none; background: none; cursor: pointer; border-bottom: 2px solid transparent; margin-bottom: -2px; transition: all 0.2s; text-transform: uppercase; letter-spacing: 0.3px; }
        .tab-btn.active { color: #1a2744; border-bottom-color: #1a2744; }
        .tab-content { flex: 1; overflow-y: auto; padding: 14px; display: none; }
        .tab-content.active { display: block; }

        /* ── Mode toggle ── */
        .mode-toggle { display: flex; background: #e8edf5; border-radius: 8px; padding: 3px; margin-bottom: 12px; }
        .mode-btn { flex: 1; padding: 7px 6px; border: none; background: none; border-radius: 6px; font-size: 11.5px; font-weight: 600; color: #666; cursor: pointer; transition: all 0.15s; display: flex; align-items: center; justify-content: center; gap: 5px; }
        .mode-btn.active { background: #1a2744; color: white; box-shadow: 0 1px 4px rgba(0,0,0,0.2); }

        /* ── Draw mode panel ── */
        .draw-steps { display: flex; flex-direction: column; gap: 8px; margin-bottom: 12px; }
        .draw-step { background: white; border-radius: 8px; padding: 10px 12px; border: 2px solid #e8edf5; transition: border-color 0.2s; }
        .draw-step.active-step { border-color: #1a2744; }
        .draw-step.done-step { border-color: #4caf50; opacity: 0.7; }
        .step-header { display: flex; align-items: center; gap: 8px; }
        .step-num { width: 22px; height: 22px; border-radius: 50%; background: #e8edf5; color: #1a2744; font-size: 11px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .draw-step.active-step .step-num { background: #1a2744; color: white; }
        .draw-step.done-step .step-num { background: #4caf50; color: white; }
        .step-title { font-size: 12px; font-weight: 700; color: #1a2744; }
        .step-desc { font-size: 11px; color: #888; margin-top: 3px; margin-left: 30px; }

        /* ── Lot detail panel ── */
        .lot-detail-panel { background:#f8f9fb; border:1.5px solid #e0e7f0; border-radius:10px; padding:12px 14px; margin-bottom:8px; }
        .lot-detail-title { font-size:12px; font-weight:800; color:#1a2744; text-transform:uppercase; letter-spacing:0.4px; margin-bottom:8px; display:flex; align-items:center; justify-content:space-between; }
        .lot-detail-row { display:flex; justify-content:space-between; padding:4px 0; border-bottom:1px solid #eef1f6; font-size:12px; }
        .lot-detail-row:last-child { border-bottom:none; }
        .lot-detail-label { color:#888; }
        .lot-detail-val { font-weight:600; color:#222; }
        .lot-action-bar { display:grid; grid-template-columns:1fr 1fr; gap:5px; margin-top:10px; }
        .lot-action-btn { padding:6px 8px; border:none; border-radius:7px; cursor:pointer; font-size:11.5px; font-weight:600; display:flex; align-items:center; justify-content:center; gap:4px; transition:opacity 0.15s; white-space:nowrap; }
        .lot-action-btn:hover { opacity:0.85; }
        .lat-edit   { background:#e3f2fd; color:#1565c0; }
        .lat-attach { background:#e8f5e9; color:#2e7d32; }
        .lat-divide { background:#fff3e0; color:#e65100; }
        /* Inline edit form */
        .lot-edit-form { background:white; border:1.5px solid #d0dcef; border-radius:9px; padding:12px 14px; margin-top:8px; }
        .lot-edit-form .form-row { margin-bottom:8px; }

        /* Divide panel */
        .divide-panel { background:white; border:1.5px solid #ffcc80; border-radius:9px; padding:12px 14px; margin-top:8px; }
        .divide-panel-title { font-size:12px; font-weight:700; color:#e65100; margin-bottom:8px; }
        .divide-half { background:#f9f9f9; border-radius:7px; padding:8px 10px; margin-bottom:6px; border:1.5px solid #eee; }
        .divide-half-label { font-size:11px; font-weight:700; color:#555; margin-bottom:4px; }
        /* Vertex marker cursor */
        .divide-vertex { cursor: move !important; }
        .leaflet-interactive.divide-vertex[class*="midpoint"] { cursor: copy !important; }
        .drawn-lot-row { background: #f9fafb; border: 1px solid #e8edf5; border-radius: 7px; padding: 8px 10px; display: flex; align-items: center; gap: 8px; }
        .drawn-lot-num { width: 26px; height: 26px; background: #1a2744; color: white; border-radius: 5px; font-size: 11px; font-weight: 700; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .drawn-lot-input { flex: 1; padding: 5px 8px; border: 1px solid #ddd; border-radius: 5px; font-size: 12px; color: #333; }
        .drawn-lot-input:focus { outline: none; border-color: #1a2744; }
        .drawn-lot-area { font-size: 10.5px; color: #aaa; white-space: nowrap; }
        .drawn-lot-del { background: none; border: none; color: #ddd; cursor: pointer; font-size: 13px; padding: 0 2px; }
        .drawn-lot-del:hover { color: #e53935; }

        /* ── Shared form styles ── */
        .ldc-section { background: white; border-radius: 10px; padding: 12px 14px; margin-bottom: 10px; box-shadow: 0 1px 4px rgba(0,0,0,0.06); }
        .ldc-section-title { font-size: 11px; font-weight: 700; color: #1a2744; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: flex; align-items: center; gap: 5px; }
        .form-row { margin-bottom: 8px; }
        .form-label { font-size: 11px; font-weight: 600; color: #555; display: block; margin-bottom: 3px; }
        .form-input { width: 100%; padding: 7px 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 12.5px; color: #333; }
        .form-input:focus { outline: none; border-color: #1a2744; }
        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .coord-row { display: flex; gap: 6px; align-items: flex-end; }
        .coord-row .form-input { flex: 1; }
        .pick-btn { padding: 7px 10px; background: #1a2744; color: white; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; white-space: nowrap; display: flex; align-items: center; gap: 4px; }
        .pick-btn:hover { background: #2d4070; }
        .pick-btn.active { background: #e53935; }
        .lot-rows { max-height: 200px; overflow-y: auto; }
        .lot-row { display: grid; grid-template-columns: 36px 1fr; gap: 6px; margin-bottom: 6px; align-items: center; }
        .lot-num-label { font-size: 11px; font-weight: 700; color: #1a2744; text-align: center; background: #e8edf5; border-radius: 4px; padding: 6px 2px; }
        .area-display { background: #f0f4ff; border-radius: 6px; padding: 6px 10px; font-size: 11.5px; color: #1a2744; margin-top: 6px; display: none; }
        .btn-primary { width: 100%; padding: 10px; background: #1a2744; color: white; border: none; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; transition: background 0.15s; }
        .btn-primary:hover { background: #2d4070; }
        .btn-secondary { width: 100%; padding: 8px; background: white; color: #1a2744; border: 1px solid #1a2744; border-radius: 8px; font-size: 12.5px; font-weight: 600; cursor: pointer; margin-top: 6px; }
        .btn-secondary:hover { background: #f0f4ff; }
        .btn-draw { width: 100%; padding: 10px; background: #2e7d32; color: white; border: none; border-radius: 8px; font-size: 12.5px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; transition: background 0.15s; margin-bottom: 6px; }
        .btn-draw:hover { background: #1b5e20; }
        .btn-draw.drawing { background: #e53935; }
        .btn-draw.drawing:hover { background: #c62828; }

        /* ── Survey list / stats ── */
        .stat-highlight { background: #1a2744; color: white; border-radius: 10px; padding: 12px 14px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .stat-highlight-val { font-size: 20px; font-weight: 800; }
        .stat-highlight-lbl { font-size: 11px; opacity: 0.8; }
        .stat-row { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #f0f0f0; font-size: 12.5px; }
        .stat-row:last-child { border-bottom: none; }
        .stat-lbl { color: #666; }
        .stat-val { font-weight: 700; color: #333; }
        .lsn-item { background: white; border-radius: 8px; padding: 10px 12px; margin-bottom: 8px; cursor: pointer; border: 2px solid transparent; transition: all 0.15s; box-shadow: 0 1px 3px rgba(0,0,0,0.06); }
        .lsn-item:hover { border-color: #1a2744; }
        .lsn-item.selected { border-color: #1a2744; background: #f0f4ff; }
        .lsn-item-title { font-size: 13px; font-weight: 700; color: #1a2744; }
        .lsn-item-sub { font-size: 11px; color: #888; margin-top: 2px; }
        .lsn-item-badges { display: flex; gap: 5px; margin-top: 5px; flex-wrap: wrap; }
        .badge { padding: 2px 7px; border-radius: 10px; font-size: 10.5px; font-weight: 600; background: #e8edf5; color: #1a2744; }
        .lot-list-item { display: flex; justify-content: space-between; align-items: center; padding: 7px 10px; border-radius: 6px; margin-bottom: 4px; background: #f9f9f9; border: 1px solid #eee; flex-wrap: wrap; gap: 4px; }
        .lot-selected { border-color: #1a2744 !important; background: #f0f4ff !important; }
        .lot-list-num { font-size: 11.5px; font-weight: 700; color: #1a2744; background: #e8edf5; padding: 2px 7px; border-radius: 4px; }
        .lot-list-owner { font-size: 12px; color: #444; flex: 1; padding: 0 8px; }
        .lot-list-area { font-size: 11px; color: #888; }
        .btn-sm { padding: 4px 9px; border-radius: 5px; font-size: 11px; cursor: pointer; border: none; }
        .btn-edit-sm { background: #1976d2; color: white; }
        .btn-edit-sm:hover { background: #1565c0; }
        .alert { padding: 8px 12px; border-radius: 7px; font-size: 12.5px; margin-bottom: 8px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }

        /* leaflet popup */
        .leaflet-popup-content { font-family: 'Segoe UI', sans-serif; min-width: 180px; }
        .popup-title { font-size: 13px; font-weight: 700; color: #1a2744; margin-bottom: 6px; }
        .popup-row { font-size: 12px; color: #555; margin-bottom: 3px; }
        .popup-row span { font-weight: 600; color: #333; }
        .popup-edit-btn { margin-top: 8px; width: 100%; padding: 5px; background: #1a2744; color: white; border: none; border-radius: 5px; font-size: 12px; cursor: pointer; font-weight: 600; }

        /* draw mode color legend */
        .draw-legend { display: flex; gap: 10px; flex-wrap: wrap; font-size: 11px; color: #666; margin-top: 6px; }
        .draw-legend-item { display: flex; align-items: center; gap: 4px; }
        .draw-legend-dot { width: 10px; height: 10px; border-radius: 2px; }

        /* ── Info tooltips ── */
        .info-tip {
            display: inline-flex; align-items: center; justify-content: center;
            width: 15px; height: 15px; border-radius: 50%;
            background: #c8d6f0; color: #1a2744;
            font-size: 9.5px; font-weight: 700; cursor: help;
            position: relative; flex-shrink: 0; margin-left: 4px;
            vertical-align: middle;
        }
        .info-tip::after {
            content: attr(data-tip);
            position: absolute; bottom: calc(100% + 6px); left: 50%;
            transform: translateX(-50%);
            background: #1a2744; color: white;
            padding: 7px 11px; border-radius: 8px;
            font-size: 11px; font-weight: 400; white-space: normal;
            width: 210px; max-width: 210px; z-index: 10000;
            opacity: 0; pointer-events: none; transition: opacity 0.2s;
            line-height: 1.4; box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            text-align: left;
        }
        .info-tip::before {
            content: ''; position: absolute; bottom: calc(100% + 1px); left: 50%;
            transform: translateX(-50%); border: 5px solid transparent;
            border-top-color: #1a2744; opacity: 0; transition: opacity 0.2s;
        }
        .info-tip:hover::after, .info-tip:hover::before { opacity: 1; }

        /* ── Map style toggle ── */
        .map-style-toggle {
            position: absolute; top: 10px; right: 10px; z-index: 1000;
            width: 38px; height: 38px; border-radius: 8px;
            background: white; border: none; cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            display: flex; align-items: center; justify-content: center;
            font-size: 16px; color: #1a2744; transition: background 0.15s;
        }
        .map-style-toggle:hover { background: #f0f4ff; }
        .map-style-label {
            position: absolute; top: 52px; right: 10px; z-index: 1000;
            font-size: 10px; color: #555; background: rgba(255,255,255,0.92);
            padding: 2px 8px; border-radius: 5px; pointer-events: none;
            box-shadow: 0 1px 4px rgba(0,0,0,0.1);
        }

        /* ── Computed chip ── */
        .computed-chip {
            display: flex; align-items: center; gap: 6px;
            background: #e3edf5; border-radius: 6px; padding: 7px 10px;
            margin-top: 6px; font-size: 11px; color: #1a2744;
        }
        .computed-chip i { font-size: 13px; }
        .computed-chip strong { font-weight: 800; }

        /* ── Required marker ── */
        .req { color: #e53935; margin-left: 2px; }

        /* ── Pangasinan search & pins ── */
        .pangasinan-search {
            position: absolute; top: 10px; left: 10px; z-index: 1000;
            width: 220px;
        }
        .muni-input-wrap { position: relative; }
        .muni-input {
            width: 100%; padding: 8px 32px 8px 34px;
            border: none; border-radius: 8px;
            font-size: 12.5px; color: #333;
            background: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            outline: none;
        }
        .muni-input:focus { box-shadow: 0 2px 12px rgba(0,0,0,0.2); }
        .muni-input-icon {
            position: absolute; left: 11px; top: 50%; transform: translateY(-50%);
            color: #1a2744; font-size: 13px; pointer-events: none;
        }
        .muni-toggle-btn {
            position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
            width: 24px; height: 24px; border: none; border-radius: 5px;
            background: #e8edf5; color: #1a2744; cursor: pointer;
            font-size: 11px; display: flex; align-items: center; justify-content: center;
            transition: background 0.15s;
        }
        .muni-toggle-btn:hover { background: #d0dcef; }
        .muni-toggle-btn.active { background: #1a2744; color: white; }
        .muni-dropdown {
            display: none; position: absolute; top: calc(100% + 4px); left: 0; right: 0;
            max-height: 260px; overflow-y: auto;
            background: white; border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.18);
            z-index: 1001;
        }
        .muni-dropdown.show { display: block; }
        .muni-item {
            padding: 8px 12px; font-size: 12px; color: #444;
            cursor: pointer; display: flex; align-items: center; gap: 8px;
            border-bottom: 1px solid #f5f5f5; transition: background 0.1s;
        }
        .muni-item:last-child { border-bottom: none; }
        .muni-item:hover { background: #f0f4ff; color: #1a2744; }
        .muni-item i { font-size: 10px; color: #aaa; }
        .muni-item:hover i { color: #1a2744; }
        .muni-item .muni-type { font-size: 9.5px; color: #aaa; margin-left: auto; text-transform: uppercase; }

        /* Municipality pin on map */
        .muni-pin-marker {
            display: flex; align-items: center; justify-content: center;
            width: 22px; height: 22px; border-radius: 50% 50% 50% 0;
            background: #1a2744; color: white; font-size: 9px; font-weight: 700;
            transform: rotate(-45deg); box-shadow: 0 2px 6px rgba(0,0,0,0.3);
            border: 2px solid white;
        }
        .muni-pin-marker span { transform: rotate(45deg); }
        .muni-pin-marker.city { background: #2e7d32; }
        .leaflet-popup-content .muni-popup-name { font-size: 13px; font-weight: 700; color: #1a2744; }
        .leaflet-popup-content .muni-popup-type { font-size: 11px; color: #888; margin-top: 2px; }

        /* ── Attachment widget ── */
        .attach-section { margin-top: 12px; }
        .attach-title { font-size: 11px; font-weight: 700; color: #1a2744; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 8px; display: flex; align-items: center; gap: 6px; }
        .attach-title .attach-count { background: #e8edf5; color: #1a2744; border-radius: 10px; padding: 1px 7px; font-size: 9.5px; font-weight: 700; }
        .attach-drop {
            border: 1.5px dashed #c8d6f0; border-radius: 8px; padding: 12px 10px;
            text-align: center; cursor: pointer; transition: all 0.15s; background: #f8faff;
        }
        .attach-drop:hover, .attach-drop.dragover { border-color: #1a2744; background: #f0f4ff; }
        .attach-drop-text { font-size: 11.5px; color: #aaa; }
        .attach-drop input[type=file] { display: none; }
        .attach-list { margin-top: 8px; display: flex; flex-direction: column; gap: 5px; }
        .attach-item {
            display: flex; align-items: center; gap: 8px;
            background: white; border: 1px solid #eee; border-radius: 7px;
            padding: 6px 10px; font-size: 12px;
        }
        .attach-icon { font-size: 14px; flex-shrink: 0; }
        .attach-icon.pdf   { color: #e53935; }
        .attach-icon.image { color: #1976d2; }
        .attach-icon.doc   { color: #2979ff; }
        .attach-icon.xls   { color: #2e7d32; }
        .attach-icon.file  { color: #888; }
        .attach-name { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 500; color: #333; }
        .attach-meta { font-size: 10.5px; color: #bbb; white-space: nowrap; }
        .attach-btn { background: none; border: none; cursor: pointer; padding: 2px 5px; border-radius: 4px; font-size: 12px; color: #bbb; transition: all 0.15s; }
        .attach-btn:hover { color: #1a2744; background: #f0f4ff; }
        .attach-btn.del:hover { color: #e53935; background: #ffebee; }
        .attach-uploading { font-size: 11.5px; color: #888; text-align: center; padding: 8px; }

        /* ── Custom barangay pins ── */
        .brgy-pin-marker {
            display: flex; align-items: center; justify-content: center;
            width: 20px; height: 20px; border-radius: 50% 50% 50% 0;
            background: #e53935; color: white; font-size: 8px; font-weight: 700;
            transform: rotate(-45deg); box-shadow: 0 2px 6px rgba(0,0,0,0.35);
            border: 2px solid white; cursor: pointer;
        }
        .brgy-pin-marker span { transform: rotate(45deg); }

        /* ── Pin-mode button on map ── */
        .pin-mode-btn {
            position: absolute; top: 56px; right: 10px; z-index: 1000;
            padding: 0 12px; height: 38px; border-radius: 8px;
            background: white; border: none; cursor: pointer;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
            display: flex; align-items: center; gap: 7px;
            font-size: 12px; font-weight: 600; color: #1a2744;
            transition: background 0.15s;
        }
        .pin-mode-btn:hover { background: #f0f4ff; }
        .pin-mode-btn.active { background: #e53935; color: white; }
        .pin-mode-btn.active:hover { background: #c62828; }

        /* ── Province / Pins tab ── */
        .province-search-wrap { position: relative; margin-bottom: 10px; }
        .province-search-input {
            width: 100%; padding: 8px 10px 8px 32px;
            border: 1px solid #ddd; border-radius: 8px; font-size: 12px; color: #333;
            background: white;
        }
        .province-search-input:focus { outline: none; border-color: #1a2744; }
        .province-search-icon { position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #bbb; font-size: 12px; pointer-events: none; }

        .province-group { margin-bottom: 12px; }
        .province-group-header {
            display: flex; align-items: center; justify-content: space-between;
            font-size: 10.5px; font-weight: 700; color: #aaa; text-transform: uppercase;
            letter-spacing: 0.5px; padding: 4px 2px 6px; cursor: pointer; user-select: none;
        }
        .province-group-header:hover { color: #1a2744; }
        .province-group-header .pg-count { background: #e8edf5; color: #1a2744; border-radius: 10px; padding: 1px 7px; font-size: 9.5px; font-weight: 700; }
        .province-group-header .pg-arrow { transition: transform 0.2s; font-size: 10px; }
        .province-group-header.collapsed .pg-arrow { transform: rotate(-90deg); }
        .province-group-items { display: flex; flex-direction: column; gap: 3px; }
        .province-group.collapsed .province-group-items { display: none; }

        .province-item {
            display: flex; align-items: center; gap: 8px;
            padding: 7px 10px; background: white; border-radius: 7px;
            cursor: pointer; font-size: 12px; color: #444;
            border: 1px solid #f0f0f0; transition: all 0.12s;
        }
        .province-item:hover { background: #f0f4ff; color: #1a2744; border-color: #d0dcef; }
        .province-item .pi-icon { font-size: 11px; color: #bbb; flex-shrink: 0; }
        .province-item:hover .pi-icon { color: #1a2744; }
        .province-item .pi-name { flex: 1; font-weight: 500; }
        .province-item .pi-badge { font-size: 9.5px; color: #aaa; background: #f5f5f5; padding: 1px 6px; border-radius: 8px; white-space: nowrap; }
        .province-item .pi-badge.brgy { background: #ffeaea; color: #e53935; }
        .province-item .pi-badge.barangay { background: #ffeaea; color: #e53935; }
        .province-item .pi-badge.city { background: #e8f5e9; color: #2e7d32; }
        .province-item .pi-badge.other { background: #fff3e0; color: #e65100; }
        .province-item .pi-del { background: none; border: none; color: #ddd; cursor: pointer; font-size: 11px; padding: 2px 3px; margin-left: 2px; }
        .province-item .pi-del:hover { color: #e53935; }

        .pins-empty { text-align: center; color: #bbb; font-size: 12px; padding: 20px 0; }
        .pins-add-hint { background: #fff8e1; border: 1px solid #ffe082; border-radius: 8px; padding: 9px 12px; font-size: 11.5px; color: #6d4c00; margin-bottom: 10px; display: none; }
        .pins-add-hint.show { display: block; }

        /* ── Add Pin Modal ── */
        .add-pin-overlay {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 9999;
            align-items: center; justify-content: center;
        }
        .add-pin-overlay.show { display: flex; }
        .add-pin-modal {
            background: white; border-radius: 14px; padding: 24px;
            width: 320px; box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .add-pin-modal h3 { font-size: 14px; font-weight: 700; color: #1a2744; margin-bottom: 14px; }
        .add-pin-coords { font-size: 11px; color: #888; background: #f5f5f5; border-radius: 6px; padding: 6px 10px; margin-bottom: 12px; }
            .divide-part-label { background: rgba(26,39,68,.85); color: #fff; border: none; box-shadow: none; font-weight: 800; font-size: 11px; padding: 2px 7px; border-radius: 4px; }
        .divide-part-label:before { display: none; }
</style>
</head>
<body>
@php
    // 'record' = one land record's own page · 'workspace' = map for adding a new record
    $mode   = $mode ?? 'workspace';
    $record = $record ?? null;
@endphp

<aside class="sidebar">
    <div class="logo-section"><img src="{{ asset('images/Darlandicon.png') }}" alt="Logo"></div>
    <nav class="nav-menu">
        <a href="/dashboard"    class="nav-item"><i class="fas fa-home"></i><span>Dashboard</span></a>
        <a href="/map-viewer"   class="nav-item"><i class="fas fa-map"></i><span>Map Viewer</span></a>
        <a href="/land-records" class="nav-item"><i class="fas fa-layer-group"></i><span>Land Records</span></a>
        @if(!in_array(auth()->user()->role, ['monitoring', 'fms']))<a href="{{ route('land-records.create') }}" class="nav-item active"><i class="fas fa-draw-polygon"></i><span>Plotting Map</span></a>@endif
        </nav>
    <div class="logout-section">
        <a href="/logout" class="logout-btn"><i class="fas fa-sign-out-alt"></i><span>Log Out</span></a>
    </div>
</aside>

<div class="main-content">
    <div class="top-bar">
        <div class="page-title"><i class="fas fa-draw-polygon" style="margin-right:6px;color:#1a2744"></i>
            @if($mode === 'record')
            <a href="{{ route('land-records.index') }}" style="color:#1a2744;text-decoration:none">Land Records</a>
            <span style="color:#bbb;margin:0 6px">›</span>
            <a href="{{ route('land-records.show', $record) }}" style="color:#1a2744;text-decoration:none" id="recTitle">{{ $record->lsn }}</a>
            <span style="color:#bbb;margin:0 6px">›</span><span>Plotting map</span>
            <span id="recSub" style="font-size:12px;font-weight:500;color:#888;margin-left:6px">{{ $record->original_owner }}{{ $record->municipality ? ' · ' . $record->municipality : '' }}</span>
            <a href="{{ route('land-records.show', $record) }}" style="margin-left:12px;font-size:12px;font-weight:700;color:#1a2744;background:#eef2fb;border-radius:14px;padding:4px 11px;text-decoration:none"><i class="fas fa-file-alt"></i> Record page</a>
            @else<span>Plotting Map</span> <span style="font-size:12px;font-weight:500;color:#888;margin-left:6px">Draw or grid-plot a new land record</span>@endif
        </div>
        <div style="display:flex;align-items:center;gap:14px">
            <i class="fas fa-bell" style="font-size:17px;color:#999;cursor:pointer"></i>
            <a href="/profile" style="display:flex;align-items:center;gap:8px;text-decoration:none">
                <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
                <div>
                    <div class="user-name">{{ auth()->user()->name }}</div>
                    <div class="user-role-label">{{ strtoupper(auth()->user()->role) }}</div>
                </div>
            </a>
        </div>
    </div>

    <div class="workspace">
        <!-- Map -->
        <div class="map-wrap">
            <div id="map"></div>

            <!-- Pangasinan municipality search -->
            <div class="pangasinan-search">
                <div class="muni-input-wrap">
                    <i class="fas fa-search muni-input-icon"></i>
                    <input type="text" class="muni-input" id="muniSearch" placeholder="Search municipalities, barangays, pins..." oninput="filterMuni(this.value)" onfocus="showMuniDropdown()" autocomplete="off">
                    <button class="muni-toggle-btn active" id="muniToggleBtn" onclick="toggleMuniPins()" title="Show/hide municipality pins"><i class="fas fa-map-marker-alt" id="muniToggleIcon"></i></button>
                </div>
                <div class="muni-dropdown" id="muniDropdown"></div>
            </div>

            <button class="map-style-toggle" id="mapStyleToggle" onclick="toggleMapStyle()" title="Switch map style"><i class="fas fa-satellite" id="mapStyleIcon"></i></button>
            <div class="map-style-label" id="mapStyleLabel">Satellite</div>
            @if($mode !== 'record' && !in_array(auth()->user()->role, ['monitoring', 'fms']))
            <button class="pin-mode-btn" id="pinModeBtn" onclick="togglePinMode()" title="Drop a barangay pin on the map">
                <i class="fas fa-map-pin"></i> <span id="pinModeBtnText">Add Pin</span>
            </button>
            <div class="pins-add-hint" id="pinAddHint">
                <i class="fas fa-hand-pointer"></i> Click anywhere on the map to place a barangay pin. Press <strong>Esc</strong> or click <strong>Add Pin</strong> again to cancel.
            </div>
            @endif
            <div class="map-hint" id="mapHint"><i class="fas fa-draw-polygon"></i> Draw mode: click points to trace a lot boundary. Double-click to finish.</div>

            <!-- Floating draw control — top-right corner, vertical stack, out of drawing area -->
            <div id="floatingDrawBar" style="display:none;position:absolute;top:10px;right:56px;z-index:1001;background:#1a2744;color:white;border-radius:10px;padding:10px 12px;box-shadow:0 4px 16px rgba(0,0,0,0.35);flex-direction:column;gap:8px;min-width:170px;max-width:200px">
                <div id="floatingDrawMsg" style="font-size:12px;font-weight:600;line-height:1.4;border-bottom:1px solid rgba(255,255,255,0.15);padding-bottom:8px">
                    <i class="fas fa-draw-polygon" style="margin-right:6px;color:#a5d6a7"></i>Click points on map.<br>Double-click to finish.
                </div>
                <button onclick="undoCurrentDraw()" style="width:100%;padding:6px 10px;background:rgba(255,255,255,0.12);border:1px solid rgba(255,255,255,0.2);border-radius:6px;color:white;cursor:pointer;font-size:12px;font-weight:600;text-align:left;display:flex;align-items:center;gap:7px">
                    <i class="fas fa-undo" style="font-size:11px"></i> Undo Last Point
                </button>
                <button onclick="cancelLDCDraw()" style="width:100%;padding:6px 10px;background:#e53935;border:none;border-radius:6px;color:white;cursor:pointer;font-size:12px;font-weight:700;text-align:left;display:flex;align-items:center;gap:7px">
                    <i class="fas fa-times" style="font-size:11px"></i> Cancel Drawing
                </button>
            </div>
        </div>

        <!-- Right Panel -->
        <div class="right-panel">
            <div class="panel-tabs">
                <button class="tab-btn {{ $mode === 'record' ? '' : 'active' }}" onclick="switchTab('ldc')" @if($mode === 'record') style="display:none" @endif><i class="fas fa-calculator"></i> LDC</button>
                <button class="tab-btn {{ $mode === 'record' ? 'active' : '' }}" onclick="switchTab('surveys')" @if($mode !== 'record') style="display:none" @endif><i class="fas fa-file-lines"></i> Record details</button>
                <button class="tab-btn" onclick="switchTab('pins')" @if($mode === 'record') style="display:none" @endif><i class="fas fa-map-pin"></i> Pins</button>
                <button class="tab-btn" onclick="switchTab('stats')" @if($mode === 'record') style="display:none" @endif><i class="fas fa-chart-bar"></i> Stats</button>
            </div>

            <!-- ── LDC Tab ── -->
            <div class="tab-content {{ $mode === 'record' ? '' : 'active' }}" id="tab-ldc">
                <div id="ldcAlert"></div>

                <!-- Mode toggle -->
                <div class="mode-toggle">
                    <button class="mode-btn active" id="modeDrawBtn" onclick="setMode('draw')">
                        <i class="fas fa-draw-polygon"></i> Draw Lots
                    </button>
                    <button class="mode-btn" id="modeGridBtn" onclick="setMode('grid')">
                        <i class="fas fa-th"></i> Auto Grid
                    </button>
                </div>

                <!-- Shared: LSN info (both modes) -->
                <div class="ldc-section">
                    <div class="ldc-section-title"><i class="fas fa-map-marker-alt"></i> Survey Info <span class="info-tip" data-tip="Enter the land survey details. Fields marked * are required. Location fields help identify the property.">?</span></div>

                    <div class="form-grid-2">
                        <div class="form-row">
                            <label class="form-label">LSN (Survey Number) <span class="req">*</span></label>
                            <input type="text" id="lsnInput" class="form-input" placeholder="e.g. Psd-123456">
                        </div>
                        <div class="form-row">
                            <label class="form-label">Date Registered</label>
                            <input type="date" id="surveyDate" class="form-input">
                        </div>
                    </div>

                    <div class="form-row">
                        <label class="form-label">Original Owner <span class="req">*</span></label>
                        <input type="text" id="originalOwner" class="form-input" placeholder="Full name">
                    </div>

                    <div class="form-grid-2">
                        <div class="form-row">
                            <label class="form-label">Province <span class="info-tip" data-tip="Province is locked to Pangasinan for this system.">?</span></label>
                            <select id="surveyProvince" class="form-input" onchange="onProvinceChange(this.value)">
                                <option value="Pangasinan" selected>Pangasinan</option>
                            </select>
                        </div>
                        <div class="form-row">
                            <label class="form-label">Municipality/City <span class="info-tip" data-tip="Select a municipality from the list after choosing a province.">?</span></label>
                            <select id="surveyMunicipality" class="form-input" onchange="onMunicipalityChange(this.value)" disabled>
                                <option value="">— Select Municipality —</option>
                            </select>
                            <input type="text" id="surveyMunicipalityCustom" class="form-input"
                                   placeholder="Type municipality name" style="display:none;margin-top:6px"
                                   oninput="onCustomMuniInput()">
                        </div>
                    </div>

                    <div class="form-row">
                            <label class="form-label">Barangay <span class="info-tip" data-tip="Select a barangay after choosing a municipality.">?</span></label>
                            <select id="surveyBarangay" class="form-input" disabled>
                                <option value="">— Select Barangay —</option>
                            </select>
                            <input type="text" id="surveyBarangayCustom" class="form-input"
                                   placeholder="Type barangay name" style="display:none;margin-top:6px">
                        </div>

                    <div class="form-row">
                        <label class="form-label">Location / Address</label>
                        <input type="text" id="surveyLocation" class="form-input" placeholder="Street or full address (optional)">
                    </div>

                    <div class="form-row" style="margin-top:4px">
                        <label class="form-label">Notes (optional)</label>
                        <input type="text" id="surveyNotes" class="form-input" placeholder="Additional notes">
                    </div>
                </div>

                <!-- Location: the one place to enter coordinates (both Draw Lots and Auto Grid) -->
                <div class="ldc-section">
                    <div class="ldc-section-title"><i class="fas fa-map-pin"></i> Location on the map <span class="info-tip" data-tip="Type the latitude and longitude, or click Pick and then click the map. The map moves there. In Auto Grid the lots are built around this point; in Draw Lots you draw the lots around it.">?</span></div>
                    <div class="form-row">
                        <div class="coord-row">
                            <input type="number" id="centerLat" class="form-input" placeholder="Latitude e.g. 15.9754"  step="any">
                            <input type="number" id="centerLng" class="form-input" placeholder="Longitude e.g. 120.5701" step="any">
                            <button class="pick-btn" id="pickBtn" onclick="togglePick()"><i class="fas fa-crosshairs"></i> Pick</button>
                        </div>
                        <div id="coordWarn" style="display:none;font-size:11px;color:#c62828;background:#ffebee;border-radius:5px;padding:5px 8px;margin-top:5px"></div>
                        <div style="font-size:10.5px;color:#999;margin-top:4px">Pangasinan is around latitude 15.6 – 16.4 and longitude 119.7 – 120.9.</div>
                    </div>
                </div>
                <!-- Boundary Details -->
                <div class="ldc-section">
                    <div class="ldc-section-title"><i class="fas fa-draw-polygon"></i> Boundary Details <span class="info-tip" data-tip="Boundary info describes the physical edges of the land. Line is the direction (e.g. N-S). Bearing is the compass direction. Distance is the length in meters. These are optional but help with legal documentation.">?</span></div>
                    <div class="form-grid-2">
                        <div class="form-row">
                            <label class="form-label">Line</label>
                            <input type="text" id="boundaryLine" class="form-input" placeholder="e.g. N-S">
                        </div>
                        <div class="form-row">
                            <label class="form-label">Bearing</label>
                            <input type="text" id="boundaryBearing" class="form-input" placeholder="e.g. N 45°E">
                        </div>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-row">
                            <label class="form-label">Distance (m)</label>
                            <input type="number" id="boundaryDistance" class="form-input" placeholder="e.g. 120">
                        </div>
                        <div class="form-row">
                            <label class="form-label">Lot Reference No.</label>
                            <input type="text" id="boundaryLotNo" class="form-input" placeholder="e.g. 1-A">
                        </div>
                    </div>
                    <div class="form-row">
                        <label class="form-label">Tenant / Claimant</label>
                        <input type="text" id="boundaryClaimant" class="form-input" placeholder="Name (if different from owner)">
                    </div>
                </div>

                <!-- ══ DRAW MODE ══ -->
                <div id="drawModePanel">
                    <div class="draw-steps">
                        <!-- Step 1 -->
                        <div class="draw-step active-step" id="step1">
                            <div class="step-header">
                                <div class="step-num">1</div>
                                <div class="step-title">Draw each lot on the map <span class="info-tip" data-tip="Click the Start Drawing button, then click points on the map to trace each lot boundary. Double-click to finish a lot. Repeat for every lot in the survey.">?</span></div>
                            </div>
                            <div class="step-desc">Fill in LSN, Owner, and Municipality above first, then draw.</div>
                            <div style="margin-top:8px">
                                <button class="btn-draw" id="drawBtn" onclick="toggleDrawing()">
                                    <i class="fas fa-draw-polygon"></i> <span id="drawBtnText">Start Drawing Lot</span>
                                </button>
                                <div style="display:flex;gap:6px;margin-top:6px">
                                    <button id="drawUndoBtn" onclick="undoLastPoint()" style="display:none;flex:1;padding:7px 10px;background:#fff3e0;color:#e65100;border:1.5px solid #ffcc80;border-radius:7px;font-size:12px;font-weight:600;cursor:pointer;align-items:center;justify-content:center;gap:5px" title="Remove the last placed point">
                                        <i class="fas fa-undo"></i> Undo Point
                                    </button>
                                </div>
                                <div class="draw-legend">
                                    <div class="draw-legend-item"><div class="draw-legend-dot" style="background:#2e7d32"></div> Completed lot</div>
                                    <div class="draw-legend-item"><div class="draw-legend-dot" style="background:#ff9800;opacity:0.6"></div> Drawing…</div>
                                </div>
                            </div>
                        </div>

                        <!-- Step 2: drawn lots (land type only - owner assigned later via Edit) -->
                        <div class="draw-step" id="step2">
                            <div class="step-header">
                                <div class="step-num">2</div>
                                <div class="step-title">Set land type for each lot</div>
                            </div>
                            <div class="step-desc">Owner assignment is done after saving via the Edit Lot feature.</div>
                            <div class="drawn-lots" id="drawnLotsList">
                                <div style="font-size:11.5px;color:#bbb;text-align:center;padding:12px">No lots drawn yet</div>
                            </div>
                        </div>

                        <!-- Step 3 -->
                        <div class="draw-step" id="step3">
                            <div class="step-header">
                                <div class="step-num">3</div>
                                <div class="step-title">Save the survey</div>
                            </div>
                            <div class="step-desc">Fill in LSN + owner above, then save.</div>
                        </div>
                    </div>

                    <!-- Overlap warning banner (shown when overlap blocks drawing) -->
                    <div id="overlapWarning" style="display:none;background:#ffebee;border:1px solid #e53935;border-radius:7px;padding:10px 12px;margin-bottom:8px;font-size:12px;color:#c62828">
                        <i class="fas fa-ban"></i> <strong>Overlap detected — drawing blocked!</strong>
                        <div id="overlapDetails" style="margin-top:4px;font-size:11px"></div>
                        <div style="margin-top:6px;font-size:11px;color:#888">Plots cannot overlap existing lots. Please redraw in a non-overlapping area.</div>
                    </div>

                    <button class="btn-primary" onclick="saveLSNDraw()">
                        <i class="fas fa-save"></i> Save Land Survey
                    </button>
                    <button class="btn-secondary" onclick="resetDrawMode()">
                        <i class="fas fa-redo"></i> Reset
                    </button>

                    <!-- Quick attach section — shown after save -->
                    <div id="drawSaveAttachHint" style="display:none;margin-top:12px;background:#f0f4ff;border:1px solid #d0dcef;border-radius:8px;padding:10px 12px;font-size:12px;color:#1a2744">
                        <i class="fas fa-check-circle" style="color:#2e7d32;margin-right:6px"></i>
                        Survey saved! You can now <strong>attach documents or photos</strong> from the Surveys tab.
                        <button onclick="switchTab('surveys')" style="display:block;margin-top:8px;width:100%;padding:7px;background:#1a2744;color:white;border:none;border-radius:6px;cursor:pointer;font-size:12px;font-weight:600">
                            <i class="fas fa-paperclip"></i> Go to Survey → Attach Files
                        </button>
                    </div>
                </div>

                <!-- ══ GRID MODE ══ -->
                <div id="gridModePanel" style="display:none">
                    <div class="ldc-section">
                        <div class="ldc-section-title"><i class="fas fa-ruler-combined"></i> Area &amp; Division <span class="info-tip" data-tip="Enter the total land area in square meters and how many lots to divide it into. The system auto-calculates the area per lot and generates equal-sized grid rectangles on the map.">?</span></div>
                        <div class="form-grid-2">
                            <div class="form-row">
                                <label class="form-label">Total Area (sqm) <span class="req">*</span></label>
                                <input type="number" id="totalArea" class="form-input" placeholder="e.g. 50000" min="1" oninput="updateLotRows()">
                            </div>
                            <div class="form-row">
                                <label class="form-label">No. of Lots <span class="req">*</span></label>
                                <input type="number" id="lotCount" class="form-input" placeholder="e.g. 10" min="1" max="500" oninput="updateLotRows()">
                            </div>
                        </div>
                        <div class="area-display" id="areaPerLotDisplay" style="display:none">
                            Area per lot: <strong id="areaPerLotVal"></strong> sqm &nbsp;·&nbsp; <strong id="areaPerLotHa"></strong> ha
                        </div>
                        <div class="computed-chip" id="computedChip" style="display:none">
                            <i class="fas fa-calculator"></i>
                            <span><strong id="computedNum">0</strong> lots &times; <strong id="computedAreaEach">0</strong> sqm = <strong id="computedTotal">0</strong> sqm (<strong id="computedHa">0</strong> ha)</span>
                        </div>
                    </div>

                    <div class="ldc-section">
                        <div class="ldc-section-title"><i class="fas fa-users"></i> Lot Owners <span class="info-tip" data-tip="Assign an owner name to each lot. If left blank, the original owner from the Survey Info above will be used automatically.">?</span></div>
                        <div class="lot-rows" id="lotOwnerRows">
                            <div style="font-size:11.5px;color:#aaa;text-align:center;padding:16px">Enter number of lots above</div>
                        </div>
                    </div>

                    <button class="btn-primary" onclick="saveLSNGrid()">
                        <i class="fas fa-save"></i> Save Land Survey
                    </button>
                    <button class="btn-secondary" onclick="resetGridMode()">
                        <i class="fas fa-redo"></i> Reset
                    </button>
                </div>
            </div>

            <!-- ── Pins Tab ── -->
            <div class="tab-content" id="tab-pins">
                <!-- Province/location search -->
                <div class="province-search-wrap">
                    <i class="fas fa-search province-search-icon"></i>
                    <input type="text" id="provinceSearch" class="province-search-input"
                           placeholder="Search municipalities, cities, barangays…"
                           oninput="filterProvinceList(this.value)" autocomplete="off">
                </div>

                <!-- Municipality / Barangay filters -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin:8px 0">
                    <select id="pinFilterMuni" class="form-input" style="font-size:11.5px;padding:6px 8px" onchange="applyPinFilters()">
                        <option value="">All Municipalities</option>
                    </select>
                    <select id="pinFilterBrgy" class="form-input" style="font-size:11.5px;padding:6px 8px" onchange="applyPinFilters()">
                        <option value="">All Barangays</option>
                    </select>
                </div>
                <div style="text-align:right;margin-bottom:6px">
                    <button onclick="clearPinFilters()" style="font-size:11px;padding:3px 10px;background:#f5f5f5;border:1px solid #ddd;border-radius:5px;cursor:pointer;color:#666">Clear Filters</button>
                </div>

                <div class="pins-add-hint" id="pinsTabHint" style="display:none"></div>

                <!-- Province groups list -->
                <div id="provinceGroupList"></div>
            </div>

            <!-- ── Surveys Tab ── -->
            <div class="tab-content {{ $mode === 'record' ? 'active' : '' }}" id="tab-surveys">
                <div id="surveyList"><div style="text-align:center;color:#aaa;padding:30px;font-size:13px">Loading…</div></div>
            </div>

            <!-- ── Stats Tab ── -->
            <div class="tab-content" id="tab-stats">
                <div id="statsPanel"><div style="text-align:center;color:#aaa;padding:30px;font-size:13px">Loading…</div></div>
            </div>
        </div>
    </div>
</div>

<!-- Add Barangay Pin Modal -->
<div class="add-pin-overlay" id="addPinOverlay">
    <div class="add-pin-modal">
        <h3><i class="fas fa-map-pin" style="color:#e53935;margin-right:7px"></i>Add Pin</h3>
        <div class="add-pin-coords" id="addPinCoords">Lat: — · Lng: —</div>

        <!-- Pin Type -->
        <div class="form-row" style="margin-bottom:10px">
            <label class="form-label" style="font-size:11px;font-weight:700;color:#555;display:block;margin-bottom:5px">Pin Type</label>
            <div style="display:flex;gap:8px">
                <label id="addPinTypeBarangayLabel" style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;padding:7px 12px;border:1.5px solid #e53935;border-radius:7px;background:#ffeaea;color:#c62828;font-weight:600;flex:1;justify-content:center">
                    <input type="radio" name="pinTypeRadio" id="addPinTypeBarangay" value="barangay" checked onchange="onPinTypeChange('barangay')" style="accent-color:#e53935">
                    <i class="fas fa-map-pin"></i> Barangay
                </label>
                <label id="addPinTypeOtherLabel" style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;padding:7px 12px;border:1.5px solid #ddd;border-radius:7px;background:#f5f5f5;color:#888;font-weight:600;flex:1;justify-content:center">
                    <input type="radio" name="pinTypeRadio" id="addPinTypeOther" value="other" onchange="onPinTypeChange('other')" style="accent-color:#ff9800">
                    <i class="fas fa-location-dot"></i> Other
                </label>
            </div>
        </div>
        <input type="hidden" id="addPinType" value="barangay">

        <!-- Municipality -->
        <div class="form-row">
            <label style="font-size:11px;font-weight:700;color:#555;display:block;margin-bottom:4px">
                Municipality / City <span style="color:#e53935">*</span>
            </label>
            <select id="addPinMunicipality" class="form-input" style="font-size:12.5px" onchange="onAddPinMunicipalityChange(this.value)">
                <option value="">— Select Municipality —</option>
                @foreach([
                    'Alaminos City','Dagupan City','San Carlos City','Urdaneta City',
                    'Agno','Aguilar','Alcala','Anda','Asingan','Balungao','Bani','Basista','Bautista',
                    'Bayambang','Binalonan','Binmaley','Bolinao','Bugallon','Burgos','Calasiao',
                    'Dasol','Infanta','Labrador','Laoac','Lingayen','Mabini','Malasiqui','Manaoag',
                    'Mangaldan','Mangatarem','Mapandan','Natividad','Pozorrubio','Rosales',
                    'San Fabian','San Jacinto','San Manuel','San Nicolas','San Quintin',
                    'Santa Barbara','Santa Maria','Santo Tomas','Sison','Sual','Tayug',
                    'Umingan','Urbiztondo','Villasis'
                ] as $m)
                <option value="{{ $m }}">{{ $m }}</option>
                @endforeach
            </select>
            <div id="addPinAutoMuniHint" style="display:none;font-size:11px;color:#2e7d32;background:#e8f5e9;border-radius:5px;padding:4px 8px;margin-top:4px">
                <i class="fas fa-magic"></i> <span></span>
            </div>
        </div>

        <!-- Barangay name — direct text input (no need to select existing) -->
        <div id="addPinBarangayRow" class="form-row">
            <label style="font-size:11px;font-weight:700;color:#555;display:block;margin-bottom:4px">
                Barangay Name <span style="color:#e53935">*</span>
            </label>
            <input type="text" id="addPinBarangayName" class="form-input"
                   placeholder="Type the barangay name" style="font-size:12.5px"
                   autocomplete="off" oninput="suggestBarangays(this.value)">
            <div id="addPinBrgySuggestions" style="display:none;border:1px solid #e0e0e0;border-radius:6px;background:white;max-height:140px;overflow-y:auto;margin-top:3px;box-shadow:0 2px 8px rgba(0,0,0,0.1)"></div>
            <div style="font-size:10.5px;color:#aaa;margin-top:3px">Type a name. Existing barangays will be suggested — or enter a new one.</div>
        </div>

        <!-- Other type: location name -->
        <div id="addPinOtherRow" style="display:none" class="form-row">
            <label style="font-size:11px;font-weight:700;color:#555;display:block;margin-bottom:4px">
                Location Name <span style="color:#e53935">*</span>
            </label>
            <input type="text" id="addPinOtherName" class="form-input" placeholder="e.g. DAR Office, Covered Court" style="font-size:12.5px">
        </div>

        <!-- Province — locked -->
        <div class="form-row" style="margin-top:4px">
            <label style="font-size:11px;font-weight:600;color:#aaa;display:block;margin-bottom:3px">Province</label>
            <input type="text" class="form-input" value="Pangasinan" readonly style="background:#f5f5f5;color:#aaa;font-size:12.5px;cursor:default">
        </div>

        <div style="display:flex;gap:10px;margin-top:16px">
            <button onclick="cancelAddPin()" style="flex:1;padding:9px;background:#f5f5f5;color:#555;border:none;border-radius:7px;cursor:pointer;font-size:13px">Cancel</button>
            <button onclick="saveAddPin()" style="flex:1;padding:9px;background:#e53935;color:white;border:none;border-radius:7px;cursor:pointer;font-size:13px;font-weight:700" id="savePinBtn"><i class="fas fa-map-pin"></i> Save Pin</button>
        </div>
    </div>
</div>

<!-- Edit Survey Modal -->
<div id="editSurveyModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center">
    <div style="background:white;border-radius:14px;padding:26px;width:420px;max-height:92vh;overflow-y:auto;box-shadow:0 10px 40px rgba(0,0,0,0.2)">
        <h3 style="font-size:15px;font-weight:700;color:#1a2744;margin-bottom:16px"><i class="fas fa-edit" style="margin-right:7px;color:#1a2744"></i>Edit Survey Info</h3>
        <input type="hidden" id="editSurveyId">
        <div class="form-row"><label class="form-label">LSN (Survey Number) <span style="color:#e53935">*</span></label><input type="text" id="editSurveyLsn" class="form-input" placeholder="e.g. Psd-123456"></div>
        <div class="form-row"><label class="form-label">Original Owner <span style="color:#e53935">*</span></label><input type="text" id="editSurveyOwner" class="form-input" placeholder="Full name"></div>
        <div class="form-row">
            <label class="form-label">Municipality / City</label>
            <select id="editSurveyMunicipality" class="form-input" onchange="onEditSurveyMuniChange(this.value)">
                <option value="">— Select Municipality —</option>
                @foreach([
                    'Alaminos City','Dagupan City','San Carlos City','Urdaneta City',
                    'Agno','Aguilar','Alcala','Anda','Asingan','Balungao','Bani','Basista','Bautista',
                    'Bayambang','Binalonan','Binmaley','Bolinao','Bugallon','Burgos','Calasiao',
                    'Dasol','Infanta','Labrador','Laoac','Lingayen','Mabini','Malasiqui','Manaoag',
                    'Mangaldan','Mangatarem','Mapandan','Natividad','Pozorrubio','Rosales',
                    'San Fabian','San Jacinto','San Manuel','San Nicolas','San Quintin',
                    'Santa Barbara','Santa Maria','Santo Tomas','Sison','Sual','Tayug',
                    'Umingan','Urbiztondo','Villasis'
                ] as $m)
                <option value="{{ $m }}">{{ $m }}</option>
                @endforeach
                <option value="__custom__">— Type custom —</option>
            </select>
            <input type="text" id="editSurveyMunicipalityCustom" class="form-input" placeholder="Type municipality name"
                   style="display:none;margin-top:6px">
        </div>
        <div class="form-row">
            <label class="form-label">Barangay</label>
            <select id="editSurveyBarangay" class="form-input" disabled>
                <option value="">— Select Barangay —</option>
            </select>
            <input type="text" id="editSurveyBarangayCustom" class="form-input" placeholder="Type barangay name"
                   style="display:none;margin-top:6px">
        </div>
        <div class="form-row"><label class="form-label">Barangay No./Zone</label><input type="text" id="editSurveyZone" class="form-input" placeholder="e.g. Zone 3"></div>
        <div class="form-row"><label class="form-label">Location / Address</label><input type="text" id="editSurveyLocation" class="form-input" placeholder="Street or full address"></div>
        <div class="form-row"><label class="form-label">Date Registered</label><input type="date" id="editSurveyDate" class="form-input"></div>
        <div class="form-row"><label class="form-label">Notes</label><input type="text" id="editSurveyNotes" class="form-input" placeholder="Additional notes"></div>
        <div style="display:flex;gap:10px;margin-top:16px">
            <button onclick="closeEditSurveyModal()" style="flex:1;padding:9px;background:#f5f5f5;color:#555;border:none;border-radius:7px;cursor:pointer;font-size:13px">Cancel</button>
            <button onclick="saveSurveyEdit()" style="flex:1;padding:9px;background:#1a2744;color:white;border:none;border-radius:7px;cursor:pointer;font-size:13px;font-weight:700">Save Changes</button>
        </div>
    </div>
</div>

<!-- Lot Detail Panel (inline in surveys tab, no modal) -->
<!-- This is rendered dynamically by showLotDetail() into #lotDetailPanel -->

<!-- Add Lot to Survey Modal -->
<div id="addLotModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:9999;align-items:center;justify-content:center">
    <div style="background:white;border-radius:14px;padding:24px;width:380px;box-shadow:0 10px 40px rgba(0,0,0,0.2)">
        <h3 style="font-size:15px;font-weight:700;color:#1a2744;margin-bottom:4px">
            <i class="fas fa-plus-circle" style="margin-right:7px;color:#2e7d32"></i>Add Sub-lot to Survey
        </h3>
        <p style="font-size:12px;color:#888;margin-bottom:14px">Draw the new lot inside the survey boundary. It cannot cross or go outside existing lots.</p>
        <input type="hidden" id="addLotSurveyId">

        <!-- Owner + land type -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:10px">
            <div class="form-row" style="margin:0">
                <label class="form-label">Owner Name <span style="color:#e53935">*</span></label>
                <input type="text" id="addLotOwner" class="form-input" placeholder="Owner name">
            </div>
            <div class="form-row" style="margin:0">
                <label class="form-label">Land Type</label>
                <select id="addLotType" class="form-input" style="font-size:12px;padding:6px 8px">
                    <option value="agricultural">Agricultural</option>
                    <option value="residential">Residential</option>
                    <option value="commercial">Commercial</option>
                    <option value="industrial">Industrial</option>
                    <option value="government">Government</option>
                    <option value="other">Other</option>
                </select>
            </div>
        </div>
        <div class="form-row" style="margin-bottom:12px">
            <label class="form-label">Notes (optional)</label>
            <input type="text" id="addLotNotes" class="form-input" placeholder="Optional notes">
        </div>

        <!-- Status / area feedback -->
        <div id="addLotStatus" style="background:#f0f4ff;border-radius:8px;padding:10px 12px;margin-bottom:12px;font-size:12px;color:#555">
            <i class="fas fa-info-circle" style="color:#1a2744;margin-right:5px"></i>
            Click <strong>Start Drawing</strong> to trace the new lot on the map.
            <div id="addLotAreaDisplay" style="display:none;margin-top:4px;color:#2e7d32;font-weight:600"></div>
        </div>

        <!-- Draw controls — 3 states: idle / drawing / drawn -->
        <div id="addLotDrawControls" style="margin-bottom:12px">
            <!-- Idle state -->
            <div id="addLotCtrlIdle">
                <button onclick="startAddLotDraw()" style="width:100%;padding:9px;background:#2e7d32;color:white;border:none;border-radius:7px;cursor:pointer;font-size:13px;font-weight:700;display:flex;align-items:center;justify-content:center;gap:7px">
                    <i class="fas fa-draw-polygon"></i> Start Drawing on Map
                </button>
            </div>
            <!-- Drawing state (shown while actively placing points) -->
            <div id="addLotCtrlDrawing" style="display:none;display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px">
                <button onclick="undoAddLotPoint()" style="padding:8px 6px;background:#fff3e0;color:#e65100;border:1.5px solid #ffcc80;border-radius:7px;cursor:pointer;font-size:12px;font-weight:600;display:flex;align-items:center;justify-content:center;gap:5px">
                    <i class="fas fa-undo"></i> Undo
                </button>
                <button onclick="finishAddLotDraw()" style="padding:8px 6px;background:#1976d2;color:white;border:none;border-radius:7px;cursor:pointer;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;gap:5px">
                    <i class="fas fa-check"></i> Finish
                </button>
                <button onclick="eraseAddLotDraw()" style="padding:8px 6px;background:#ffebee;color:#e53935;border:1.5px solid #ffcdd2;border-radius:7px;cursor:pointer;font-size:12px;font-weight:600;display:flex;align-items:center;justify-content:center;gap:5px">
                    <i class="fas fa-eraser"></i> Erase
                </button>
            </div>
            <!-- Drawn state (polygon placed, can redraw) -->
            <div id="addLotCtrlDrawn" style="display:none">
                <button onclick="eraseAddLotDraw()" style="width:100%;padding:8px;background:#fff3e0;color:#e65100;border:1.5px solid #ffcc80;border-radius:7px;cursor:pointer;font-size:12px;font-weight:600;display:flex;align-items:center;justify-content:center;gap:7px">
                    <i class="fas fa-redo"></i> Redraw
                </button>
            </div>
        </div>

        <div id="addLotOverlapWarning" style="display:none;background:#ffebee;border:1px solid #ffcdd2;border-radius:7px;padding:8px 10px;margin-bottom:10px;font-size:11.5px;color:#c62828">
            <i class="fas fa-ban"></i> <span id="addLotOverlapMsg">Cannot place lot here.</span>
        </div>

        <div style="display:flex;gap:10px">
            <button onclick="closeAddLotModal()" style="flex:1;padding:9px;background:#f5f5f5;color:#555;border:none;border-radius:7px;cursor:pointer;font-size:13px">Cancel</button>
            <button onclick="saveAddLot()" id="addLotSaveBtn" style="flex:1;padding:9px;background:#1a2744;color:white;border:none;border-radius:7px;cursor:pointer;font-size:13px;font-weight:700">Save Sub-lot</button>
        </div>
    </div>
</div>

<!-- Divide Lot is now handled inline in the lot detail panel (startInlineDivide) -->

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>
<script>
const CSRF    = document.querySelector('meta[name="csrf-token"]').content;
const isAdmin = {{ !in_array(auth()->user()->role, ['monitoring', 'fms']) ? 'true' : 'false' }};

// ── Map ───────────────────────────────────────────────────────
// Opened from the Map Viewer's "Add plot" button: start where the user was looking
const _startAt = new URLSearchParams(location.search);
const map = L.map('map').setView([parseFloat(_startAt.get('lat')) || 15.9754, parseFloat(_startAt.get('lng')) || 120.5701], parseInt(_startAt.get('z')) || 14);

// ── Map style toggle (classic ↔ satellite) ──
let currentTileLayer = null;
let mapStyleIsSatellite = false;

const classicTiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '© OpenStreetMap', maxZoom: 19
});
const satelliteTiles = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
    attribution: 'Tiles © Esri', maxZoom: 20
});

currentTileLayer = classicTiles;
currentTileLayer.addTo(map);

function toggleMapStyle() {
    map.removeLayer(currentTileLayer);
    mapStyleIsSatellite = !mapStyleIsSatellite;
    currentTileLayer = mapStyleIsSatellite ? satelliteTiles : classicTiles;
    currentTileLayer.addTo(map);
    const icon = document.getElementById('mapStyleIcon');
    const label = document.getElementById('mapStyleLabel');
    if (mapStyleIsSatellite) {
        icon.className = 'fas fa-map';
        label.textContent = 'Street';
    } else {
        icon.className = 'fas fa-satellite';
        label.textContent = 'Satellite';
    }
}

// ══════════════════════════════════════════════════════════════
// PANGASINAN MUNICIPALITY PINS & SEARCH
// ══════════════════════════════════════════════════════════════
const pangasinanMunis = [
    // ── 4 Cities (accurate PSGC coordinates) ──────────────────
    {name:'Alaminos City',   lat:16.1558, lng:119.9797, type:'City'},
    {name:'Dagupan City',    lat:16.0432, lng:120.3327, type:'City'},
    {name:'San Carlos City', lat:15.9269, lng:120.3493, type:'City'},
    {name:'Urdaneta City',   lat:15.9754, lng:120.5706, type:'City'},
    // ── 44 Municipalities (PSGC-verified coordinates) ─────────
    // 1st District - Western Pangasinan
    {name:'Agno',            lat:16.1192, lng:119.7978, type:'Municipality'},
    {name:'Bani',            lat:16.1931, lng:119.8669, type:'Municipality'},
    {name:'Bolinao',         lat:16.3344, lng:119.8992, type:'Municipality'},
    {name:'Burgos',          lat:16.0472, lng:119.8597, type:'Municipality'},
    {name:'Dasol',           lat:15.9792, lng:119.8828, type:'Municipality'},
    {name:'Infanta',         lat:16.0186, lng:119.9033, type:'Municipality'},
    {name:'Mabini',          lat:16.0631, lng:120.0806, type:'Municipality'},
    {name:'Sual',            lat:15.9903, lng:120.0783, type:'Municipality'},
    // 2nd District - South/Central West
    {name:'Aguilar',         lat:15.8903, lng:120.2322, type:'Municipality'},
    {name:'Bayambang',       lat:15.8169, lng:120.4511, type:'Municipality'},
    {name:'Binalonan',       lat:16.0569, lng:120.5903, type:'Municipality'},
    {name:'Binmaley',        lat:16.0294, lng:120.2697, type:'Municipality'},
    {name:'Bugallon',        lat:15.7978, lng:120.1878, type:'Municipality'},
    {name:'Burgos',          lat:15.9961, lng:120.6522, type:'Municipality'},
    {name:'Calasiao',        lat:16.0097, lng:120.3661, type:'Municipality'},
    {name:'Labrador',        lat:16.0211, lng:120.1397, type:'Municipality'},
    {name:'Lingayen',        lat:16.0167, lng:120.2311, type:'Municipality'},
    {name:'Malasiqui',       lat:15.9178, lng:120.4133, type:'Municipality'},
    {name:'Manaoag',         lat:16.0444, lng:120.4869, type:'Municipality'},
    {name:'Mangaldan',       lat:16.0658, lng:120.4019, type:'Municipality'},
    {name:'Mangatarem',      lat:15.7922, lng:120.2003, type:'Municipality'},
    {name:'Mapandan',        lat:16.0211, lng:120.4506, type:'Municipality'},
    // 3rd District
    {name:'Anda',            lat:16.2814, lng:120.4028, type:'Municipality'},
    {name:'Basista',         lat:15.8486, lng:120.3794, type:'Municipality'},
    {name:'Bautista',        lat:15.8878, lng:120.5331, type:'Municipality'},
    {name:'San Fabian',      lat:16.1197, lng:120.4178, type:'Municipality'},
    {name:'San Jacinto',     lat:16.0789, lng:120.4544, type:'Municipality'},
    {name:'San Quintin',     lat:15.9981, lng:120.7736, type:'Municipality'},
    {name:'Santa Barbara',   lat:15.8822, lng:120.4047, type:'Municipality'},
    {name:'Santa Maria',     lat:15.9969, lng:120.4697, type:'Municipality'},
    {name:'Santo Tomas',     lat:15.9036, lng:120.5553, type:'Municipality'},
    {name:'Urbiztondo',      lat:15.8278, lng:120.3192, type:'Municipality'},
    // 4th District
    {name:'Agno',            lat:16.1192, lng:119.7978, type:'Municipality'},
    {name:'Alcala',          lat:15.8622, lng:120.6356, type:'Municipality'},
    {name:'Asingan',         lat:16.0003, lng:120.6633, type:'Municipality'},
    {name:'Balungao',        lat:15.9133, lng:120.7067, type:'Municipality'},
    {name:'Laoac',           lat:16.0353, lng:120.6364, type:'Municipality'},
    {name:'Natividad',       lat:15.9889, lng:120.7414, type:'Municipality'},
    {name:'Pozorrubio',      lat:16.1183, lng:120.5422, type:'Municipality'},
    {name:'Rosales',         lat:15.8942, lng:120.6322, type:'Municipality'},
    {name:'San Manuel',      lat:16.0656, lng:120.6628, type:'Municipality'},
    {name:'San Nicolas',     lat:16.1033, lng:120.6833, type:'Municipality'},
    {name:'Sison',           lat:16.1711, lng:120.5456, type:'Municipality'},
    {name:'Tayug',           lat:16.0358, lng:120.7458, type:'Municipality'},
    {name:'Umingan',         lat:15.9289, lng:120.7819, type:'Municipality'},
    {name:'Villasis',        lat:15.9014, lng:120.5844, type:'Municipality'},
];

let muniPinsLayer = L.layerGroup().addTo(map);
let muniPinsVisible = true;
let muniMarkers = [];

// Create pins for each municipality
pangasinanMunis.forEach((m, idx) => {
    const marker = L.marker([m.lat, m.lng], {
        icon: L.divIcon({
            className: '',
            html: `<div class="muni-pin-marker ${m.type === 'City' ? 'city' : ''}"><span>${m.name.charAt(0)}</span></div>`,
            iconSize: [22, 22],
            iconAnchor: [11, 22],
            popupAnchor: [0, -22],
        })
    });
    marker.bindPopup(`
        <div class="muni-popup-name">${m.name}</div>
        <div class="muni-popup-type">${m.type} · Pangasinan</div>
        <div style="font-size:11px;color:#555;margin-top:4px">Lat: ${m.lat.toFixed(4)}, Lng: ${m.lng.toFixed(4)}</div>
    `);
    marker.addTo(muniPinsLayer);
    muniMarkers.push({marker, ...m});
});

// Search filter
function filterMuni(query) {
    const dd = document.getElementById('muniDropdown');
    const q = query.trim().toLowerCase();
    if (!q) { dd.classList.remove('show'); return; }

    // Show loading state while cache might be warming
    if (cachedDbPins.length === 0) {
        // Trigger a background load then re-filter
        loadCustomPinsFromDB().then(function(pins) {
            cachedDbPins = pins;
            filterMuni(query); // retry with populated cache
        });
    }

    // Combine built-in municipalities + all pinned barangays (DB + localStorage)
    const localPins = loadCustomPins().filter(function(p) { return !p.id || !String(p.id).startsWith('db_'); });
    const allPins   = [...cachedDbPins, ...localPins];
    const pinItems  = allPins.map(function(p) { return {
        name:         p.name + (p.municipality ? ' (' + p.municipality + ')' : ''),
        realName:     p.name,
        lat:          p.lat,
        lng:          p.lng,
        type:         'Barangay',
        municipality: p.municipality || '',
        pinType:      p.pinType || 'barangay',
    }; });

    const allSearchable = [
        ...pangasinanMunis.map(function(m) { return { name: m.name, realName: m.name, lat: m.lat, lng: m.lng, type: m.type, municipality: m.name }; }),
        ...pinItems,
    ];

    const matches = allSearchable.filter(function(m) {
        return m.name.toLowerCase().includes(q) || (m.municipality || '').toLowerCase().includes(q);
    }).slice(0, 30);

    if (matches.length === 0) {
        dd.innerHTML = '<div class="muni-item" style="color:#aaa;cursor:default">No results found</div>';
        dd.classList.add('show');
        return;
    }
    dd.innerHTML = matches.map(function(m) {
        var icon  = m.type === 'Barangay' ? 'fa-map-pin' : 'fa-map-marker-alt';
        var color = m.type === 'City' ? '#2e7d32' : m.type === 'Barangay' ? '#e53935' : '#1a2744';
        return '<div class="muni-item" onclick="flyToMuni(\'' + escJs(m.realName) + '\',\'' + (m.type === 'Barangay' ? 'custom' : '') + '\')">' +
            '<i class="fas ' + icon + '" style="color:' + color + '"></i> ' +
            m.name + ' <span class="muni-type">' + m.type + '</span>' +
            '</div>';
    }).join('');
    dd.classList.add('show');
}

function showMuniDropdown() {
    const q = document.getElementById('muniSearch').value.trim();
    if (q) filterMuni(q);
}

function flyToMuni(name, pinType) {
    // First check custom pins (DB + localStorage)
    if (pinType === 'custom') {
        const cm = customPinMarkers.find(x => x.name === name);
        if (cm) {
            map.flyTo([cm.lat, cm.lng], 17, {duration: 1.2});
            setTimeout(() => cm.marker.openPopup(), 1200);
            document.getElementById('muniSearch').value = name;
            document.getElementById('muniDropdown').classList.remove('show');
            return;
        }
        // Fallback: check cachedDbPins directly
        const dbPin = cachedDbPins.find(x => x.name === name);
        if (dbPin) {
            map.flyTo([dbPin.lat, dbPin.lng], 17, {duration: 1.2});
            document.getElementById('muniSearch').value = name;
            document.getElementById('muniDropdown').classList.remove('show');
            return;
        }
    }
    // Built-in municipality
    const m = pangasinanMunis.find(x => x.name === name);
    if (!m) return;
    map.flyTo([m.lat, m.lng], 15, {duration: 1.2});
    const mm = muniMarkers.find(x => x.name === name);
    if (mm) setTimeout(() => mm.marker.openPopup(), 1200);
    document.getElementById('muniSearch').value = m.name;
    document.getElementById('muniDropdown').classList.remove('show');
}

function toggleMuniPins() {
    muniPinsVisible = !muniPinsVisible;
    const btn = document.getElementById('muniToggleBtn');
    const icon = document.getElementById('muniToggleIcon');
    if (muniPinsVisible) {
        muniPinsLayer.addTo(map);
        btn.classList.add('active');
        icon.className = 'fas fa-map-marker-alt';
    } else {
        map.removeLayer(muniPinsLayer);
        btn.classList.remove('active');
        icon.className = 'fas fa-map-marker-alt';
        icon.style.opacity = '0.4';
    }
    if (muniPinsVisible) icon.style.opacity = '1';
}

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    if (!e.target.closest('.pangasinan-search')) {
        document.getElementById('muniDropdown').classList.remove('show');
    }
});

let surveyLayers = {};
let allSurveys   = [];
// Page mode: one record's own page, or the workspace for adding a record
const LR_MODE   = @json($mode);
const RECORD_ID = @json($record?->id);
const RECORD_LOT = parseInt(new URLSearchParams(location.search).get('lot')) || null;
function recordUrl(id, lotId) { return '/land-records/' + id + '/map' + (lotId ? '?lot=' + lotId : ''); }
// After a record is saved the map stays here, zoomed to it, with links to its pages
function showSavedRecord(saved, count) {
    if (!saved) return;
    const layers = surveyLayers[saved.id];
    try { if (layers && layers.boundary) map.fitBounds(layers.boundary.getBounds(), { padding: [50, 50], maxZoom: 18 }); } catch (e) {}
    const box = document.getElementById('ldcAlert');
    if (box) box.innerHTML = '<div class="alert alert-success" style="display:block"><i class="fas fa-check-circle"></i> <strong>' + escHtml(saved.lsn) + '</strong> saved with ' + count + ' lot' + (count === 1 ? '' : 's') + '. It is shown on the map.'
        + '<div style="display:flex;gap:6px;margin-top:8px"><a href="/land-records/' + saved.id + '" style="flex:1;text-align:center;padding:6px;background:#1a2744;color:white;border-radius:6px;font-size:12px;font-weight:700;text-decoration:none">Open record page</a>'
        + '<a href="' + recordUrl(saved.id) + '" style="flex:1;text-align:center;padding:6px;background:white;color:#1a2744;border:1px solid #c5cde3;border-radius:6px;font-size:12px;font-weight:700;text-decoration:none">Edit its plots</a></div></div>';
}

// ── Mode state ───────────────────────────────────────────────
let currentMode = 'draw';

function setMode(mode) {
    currentMode = mode;
    document.getElementById('modeDrawBtn').classList.toggle('active', mode === 'draw');
    document.getElementById('modeGridBtn').classList.toggle('active', mode === 'grid');
    document.getElementById('drawModePanel').style.display = mode === 'draw' ? 'block' : 'none';
    document.getElementById('gridModePanel').style.display = mode === 'grid' ? 'block' : 'none';
    const hint = document.getElementById('mapHint');
    if (mode === 'draw') {
        hint.innerHTML = '<i class="fas fa-draw-polygon"></i> Draw mode: click the button then trace each lot on the map.';
    } else {
        hint.innerHTML = '<i class="fas fa-mouse-pointer"></i> Grid mode: click "Pick" then click the map to set center.';
    }
    hint.classList.remove('hide');
    setTimeout(() => hint.classList.add('hide'), 5000);
}

// ══════════════════════════════════════════════════════════════
// DRAW MODE
// ══════════════════════════════════════════════════════════════
let drawingActive  = false;
let drawnPolygons  = []; // [{latlngs, area, layer, labelMarker}]
let currentPoints  = []; // points being clicked
let previewLine    = null;
let previewLayerGroup = L.layerGroup().addTo(map);
let drawnLayerGroup   = L.layerGroup().addTo(map);

// Shoelace formula to compute area from latlngs (metres²)
function polygonAreaSqm(latlngs) {
    const R = 6371000; // earth radius metres
    const n = latlngs.length;
    if (n < 3) return 0;
    let area = 0;
    for (let i = 0; i < n; i++) {
        const j = (i + 1) % n;
        const xi = latlngs[i].lng * Math.PI / 180 * R * Math.cos(latlngs[i].lat * Math.PI / 180);
        const yi = latlngs[i].lat * Math.PI / 180 * R;
        const xj = latlngs[j].lng * Math.PI / 180 * R * Math.cos(latlngs[j].lat * Math.PI / 180);
        const yj = latlngs[j].lat * Math.PI / 180 * R;
        area += xi * yj - xj * yi;
    }
    return Math.abs(area / 2);
}

function toggleDrawing() {
    if (drawingActive) {
        // Finish current polygon if has enough points
        if (currentPoints.length >= 3) finishCurrentPolygon();
        else cancelLDCDraw();
        return;
    }

    // ── Require survey info before allowing drawing ──
    const lsn   = document.getElementById('lsnInput').value.trim();
    const owner = document.getElementById('originalOwner').value.trim();
    const muni  = getMuniValue();

    if (!lsn) {
        showAlert('error', 'Please enter a Survey Number (LSN) before drawing.');
        document.getElementById('lsnInput').focus();
        return;
    }
    if (!owner) {
        showAlert('error', 'Please enter the Original Owner before drawing.');
        document.getElementById('originalOwner').focus();
        return;
    }
    if (!muni) {
        showAlert('error', 'Please select a Municipality before drawing.');
        document.getElementById('surveyMunicipality').focus();
        return;
    }

    startDrawing();
}

function startDrawing() {
    drawingActive = true;
    currentPoints = [];
    previewLayerGroup.clearLayers();
    map.doubleClickZoom.disable(); // prevent map zoom on dblclick while drawing
    document.getElementById('drawBtn').classList.add('drawing');
    document.getElementById('drawBtnText').textContent = 'Finish Lot (or double-click)';
    map.getContainer().style.cursor = 'crosshair';
    document.getElementById('mapHint').innerHTML = '<i class="fas fa-draw-polygon"></i> Click to place points. Double-click to close the lot. Use Undo to remove last point.';
    document.getElementById('mapHint').classList.remove('hide');
    document.getElementById('step1').classList.add('active-step');
    const undoBtn = document.getElementById('drawUndoBtn');
    if (undoBtn) { undoBtn.style.display = 'flex'; }
}

// Timer for debouncing draw clicks vs. double-click
let drawClickTimer = null;

function cancelLDCDraw() {
    // Cancel any active shape edit first
    if (editShapeIdx !== null) finishEditShape(editShapeIdx);
    drawingActive = false;
    currentPoints = [];
    previewLayerGroup.clearLayers();
    previewLine = null;
    clearTimeout(drawClickTimer);
    map.doubleClickZoom.enable(); // restore zoom
    document.getElementById('drawBtn').classList.remove('drawing');
    document.getElementById('drawBtnText').textContent = drawnPolygons.length > 0 ? 'Draw Next Lot' : 'Start Drawing Lot';
    const undoBtn = document.getElementById('drawUndoBtn');
    if (undoBtn) { undoBtn.style.display = 'none'; }
    map.getContainer().style.cursor = '';
    document.getElementById('mapHint').classList.add('hide');
}

function undoLastPoint() {
    if (!drawingActive || currentPoints.length === 0) return;
    currentPoints.pop();
    updatePreview();
    if (currentPoints.length === 0) {
        document.getElementById('mapHint').innerHTML = '<i class="fas fa-draw-polygon"></i> Click to place points. Double-click to close the lot. Use Undo to remove last point.';
    }
}

// Map click — add point
map.on('click', function(e) {
    if (divideActive) return;
    if (editShapeIdx !== null) return; // don't add draw points while editing a shape
    if (reshapeLotId !== null) return; // don't add draw points while reshaping a saved lot
    if (!drawingActive || currentMode !== 'draw') return;
    clearTimeout(drawClickTimer);
    drawClickTimer = setTimeout(() => {
        currentPoints.push(e.latlng);
        updatePreview();
    }, 220);
});

// Map dblclick — finish polygon
map.on('dblclick', function(e) {
    if (divideActive) return;
    if (editShapeIdx !== null) return;
    if (reshapeLotId !== null) return;
    if (!drawingActive || currentMode !== 'draw') return;
    // Cancel the pending single-click
    clearTimeout(drawClickTimer);
    drawClickTimer = null;
    if (currentPoints.length >= 3) finishCurrentPolygon();
    else { showAlert('error', 'Need at least 3 points to form a lot.'); cancelLDCDraw(); }
    L.DomEvent.stop(e);
});

function updatePreview() {
    previewLayerGroup.clearLayers();
    if (currentPoints.length === 0) return;
    // Dots
    currentPoints.forEach((p, i) => {
        L.circleMarker(p, { radius: 5, color: '#ff9800', fillColor: '#ff9800', fillOpacity: 1, weight: 2 }).addTo(previewLayerGroup);
    });
    // Lines between points
    if (currentPoints.length >= 2) {
        L.polyline(currentPoints, { color: '#ff9800', weight: 2, dashArray: '5,4' }).addTo(previewLayerGroup);
    }
    // Closing line
    if (currentPoints.length >= 3) {
        L.polyline([currentPoints[currentPoints.length-1], currentPoints[0]], { color: '#ff9800', weight: 1.5, dashArray: '3,4', opacity: 0.5 }).addTo(previewLayerGroup);
    }
}

function finishCurrentPolygon() {
    const latlngs  = [...currentPoints];
    const areaSqm  = polygonAreaSqm(latlngs);
    const lotNum   = drawnPolygons.length + 1;

    // Draw the completed lot
    const poly = L.polygon(latlngs, {
        color: '#1a2744', fillColor: '#2e7d32', fillOpacity: 0.3, weight: 2
    }).addTo(drawnLayerGroup);

    // Lot number label
    const center = poly.getBounds().getCenter();
    const label  = L.marker(center, {
        icon: L.divIcon({
            className: '',
            html: `<div style="background:#1a2744;color:white;padding:2px 7px;border-radius:4px;font-size:11px;font-weight:700">${lotNum}</div>`,
            iconAnchor: [12, 8]
        }),
        interactive: false
    }).addTo(drawnLayerGroup);

    drawnPolygons.push({ latlngs, areaSqm, layer: poly, labelMarker: label, lotNum });

    // Reset for next polygon
    currentPoints = [];
    previewLayerGroup.clearLayers();
    drawingActive = false;
    clearTimeout(drawClickTimer);
    map.doubleClickZoom.enable(); // restore zoom
    document.getElementById('drawBtn').classList.remove('drawing');
    document.getElementById('drawBtnText').textContent = 'Draw Next Lot';
    const undoBtn2 = document.getElementById('drawUndoBtn');
    if (undoBtn2) { undoBtn2.style.display = 'none'; }
    map.getContainer().style.cursor = '';
    document.getElementById('mapHint').classList.add('hide');

    renderDrawnLotsList();
    updateStep2();
}

// ── Edit-shape state for drawn lots ──────────────────────────
let editShapeIdx       = null;   // index in drawnPolygons currently being edited
let editShapeVtxMarkers = [];    // draggable vertex markers
let editShapeMidMarkers = [];    // midpoint markers
let editShapeLayerGroup = L.layerGroup().addTo(map);

function renderDrawnLotsList() {
    const container = document.getElementById('drawnLotsList');
    if (drawnPolygons.length === 0) {
        container.innerHTML = '<div style="font-size:11.5px;color:#bbb;text-align:center;padding:12px">No lots drawn yet</div>';
        return;
    }
    container.innerHTML = drawnPolygons.map((p, i) => {
        const isEditing = (editShapeIdx === i);
        return '<div class="drawn-lot-row" id="drawn-row-' + i + '" style="' + (isEditing ? 'background:#fff3e0;border:1.5px solid #ff9800;border-radius:7px;' : '') + '">' +
            '<div class="drawn-lot-num">' + p.lotNum + '</div>' +
            '<span style="font-size:11px;color:#888;flex:1">' + Math.round(p.areaSqm).toLocaleString() + ' sqm</span>' +
            '<select id="drawn-type-' + i + '" class="drawn-lot-input" style="width:100px;font-size:11px;padding:4px 5px" title="Land type">' +
                '<option value="agricultural">Agricultural</option>' +
                '<option value="residential">Residential</option>' +
                '<option value="commercial">Commercial</option>' +
                '<option value="industrial">Industrial</option>' +
                '<option value="government">Government</option>' +
                '<option value="other">Other</option>' +
            '</select>' +
            (isEditing
                ? '<button onclick="finishEditShape(' + i + ')" style="padding:3px 8px;background:#ff9800;color:white;border:none;border-radius:5px;font-size:11px;font-weight:700;cursor:pointer" title="Done editing"><i class="fas fa-check"></i> Done</button>'
                : '<button onclick="startEditShape(' + i + ')" style="padding:3px 8px;background:#e3f2fd;color:#1565c0;border:1px solid #90caf9;border-radius:5px;font-size:11px;cursor:pointer" title="Edit shape"><i class="fas fa-vector-square"></i> Edit</button>'
            ) +
            '<button class="drawn-lot-del" onclick="removeDrawnLot(' + i + ')" title="Remove"><i class="fas fa-times"></i></button>' +
        '</div>';
    }).join('');
    // Restore land type selections
    drawnPolygons.forEach((p, i) => {
        const sel = document.getElementById('drawn-type-' + i);
        if (sel && p.landType) sel.value = p.landType;
    });
}

function startEditShape(idx) {
    // Finish any existing edit first
    if (editShapeIdx !== null) finishEditShape(editShapeIdx);

    editShapeIdx = idx;
    const p = drawnPolygons[idx];
    if (!p) return;

    // Dim the polygon
    p.layer.setStyle({ opacity: 0.4, fillOpacity: 0.1 });

    // Build draggable vertex markers
    editShapeVtxMarkers = [];
    editShapeLayerGroup.clearLayers();

    p.latlngs.forEach(function(pt) {
        var m = L.circleMarker(pt, {
            radius: 8, color: '#fff', fillColor: '#ff9800',
            fillOpacity: 1, weight: 2.5, className: 'divide-vertex'
        }).addTo(editShapeLayerGroup);

        var m = L.circleMarker(pt, {
            radius: 8, color: '#fff', fillColor: '#ff9800',
            fillOpacity: 1, weight: 2.5, className: 'divide-vertex'
        }).addTo(editShapeLayerGroup);

        m.on('mousedown touchstart', function(e) {
            if (_vtxDragging) return;
            _vtxDragging  = m;
            _vtxDidDrag   = false;
            _vtxDragDist  = 0;
            _vtxOnDrag    = function(){ if (editShapeIdx!==null&&drawnPolygons[editShapeIdx]) drawnPolygons[editShapeIdx].layer.setLatLngs(editShapeVtxMarkers.map(function(x){return x.getLatLng();})); };
            _vtxOnDragEnd = rebuildEditShapeDisplay;
            _vtxClampPoly = null;
            map.dragging.disable();
            L.DomEvent.stop(e);
        });
        m.on('contextmenu', function(e) {
            L.DomEvent.stop(e);
            if (editShapeVtxMarkers.length <= 3) return;
            var i2 = editShapeVtxMarkers.indexOf(m);
            if (i2 === -1) return;
            editShapeVtxMarkers.splice(i2, 1);
            editShapeLayerGroup.removeLayer(m);
            rebuildEditShapeDisplay();
        });

        editShapeVtxMarkers.push(m);
    });

    rebuildEditShapeDisplay();
    renderDrawnLotsList();
    map.getContainer().style.cursor = 'crosshair';
    document.getElementById('mapHint').innerHTML = '<i class="fas fa-vector-square" style="color:#ff9800"></i> Drag corners to reshape. Right-click a corner to remove it. Click edge midpoints to add corners. Click <strong>Done</strong> when finished.';
    document.getElementById('mapHint').classList.remove('hide');
}

function rebuildEditShapeDisplay() {
    // Remove old midpoint markers
    editShapeMidMarkers.forEach(function(m) { editShapeLayerGroup.removeLayer(m); });
    editShapeMidMarkers = [];

    var pts = editShapeVtxMarkers.map(function(m) { return m.getLatLng(); });

    // Update the polygon live
    if (editShapeIdx !== null && drawnPolygons[editShapeIdx]) {
        drawnPolygons[editShapeIdx].layer.setLatLngs(pts);
    }

    // Build midpoint markers between each pair of vertices
    pts.forEach(function(pt, i) {
        var next = pts[(i + 1) % pts.length];
        var mid  = L.latLng((pt.lat + next.lat) / 2, (pt.lng + next.lng) / 2);
        var mp   = L.circleMarker(mid, {
            radius: 7, color: '#ff9800', fillColor: '#fff',
            fillOpacity: 1, weight: 2.5, opacity: 1, className: 'divide-vertex'
        }).addTo(editShapeLayerGroup);
        mp._isMidpoint = true;
        (function(insertAfter) {
            var _fired = false;
            mp.on('dblclick', function(e) {
                L.DomEvent.stop(e);
                if (_fired || _vtxDidDrag) return;
                _fired = true;
                var newPt = mp.getLatLng();
                var newM  = L.circleMarker(newPt, {
                    radius: 8, color: '#fff', fillColor: '#ff9800',
                    fillOpacity: 1, weight: 2.5, className: 'divide-vertex'
                }).addTo(editShapeLayerGroup);
                newM.on('mousedown touchstart', function(e2) {
                    if (_vtxDragging) return;
                    _vtxDragging  = newM;
                    _vtxDidDrag   = false;
                    _vtxDragDist  = 0;
                    _vtxOnDrag    = function(){ if (editShapeIdx!==null&&drawnPolygons[editShapeIdx]) drawnPolygons[editShapeIdx].layer.setLatLngs(editShapeVtxMarkers.map(function(x){return x.getLatLng();})); };
                    _vtxOnDragEnd = rebuildEditShapeDisplay;
                    _vtxClampPoly = null;
                    map.dragging.disable();
                    L.DomEvent.stop(e2);
                });
                newM.on('contextmenu', function(e2) {
                    L.DomEvent.stop(e2);
                    if (editShapeVtxMarkers.length <= 3) return;
                    var i3 = editShapeVtxMarkers.indexOf(newM);
                    if (i3 !== -1) editShapeVtxMarkers.splice(i3, 1);
                    editShapeLayerGroup.removeLayer(newM);
                    rebuildEditShapeDisplay();
                });
                editShapeVtxMarkers.splice(insertAfter + 1, 0, newM);
                rebuildEditShapeDisplay();
            });
        })(i);
        editShapeMidMarkers.push(mp);
    });
}

function finishEditShape(idx) {
    if (editShapeIdx === null || !drawnPolygons[idx]) return;

    // Save current land type selection before re-render wipes the DOM
    const selEl = document.getElementById('drawn-type-' + idx);
    if (selEl) drawnPolygons[idx].landType = selEl.value;

    var pts = editShapeVtxMarkers.map(function(m) { return m.getLatLng(); });
    drawnPolygons[idx].latlngs = pts;
    drawnPolygons[idx].areaSqm = polygonAreaSqm(pts);
    drawnPolygons[idx].layer.setLatLngs(pts);
    drawnPolygons[idx].layer.setStyle({ opacity: 1, fillOpacity: 0.3 });

    // Update label position
    drawnLayerGroup.removeLayer(drawnPolygons[idx].labelMarker);
    var center = drawnPolygons[idx].layer.getBounds().getCenter();
    var lbl = L.marker(center, {
        icon: L.divIcon({
            className: '',
            html: '<div style="background:#1a2744;color:white;padding:2px 7px;border-radius:4px;font-size:11px;font-weight:700">' + drawnPolygons[idx].lotNum + '</div>',
            iconAnchor: [12, 8]
        }),
        interactive: false
    }).addTo(drawnLayerGroup);
    drawnPolygons[idx].labelMarker = lbl;

    // Clean up edit markers
    editShapeVtxMarkers.forEach(function(m) { editShapeLayerGroup.removeLayer(m); });
    editShapeMidMarkers.forEach(function(m) { editShapeLayerGroup.removeLayer(m); });
    editShapeVtxMarkers = [];
    editShapeMidMarkers = [];
    editShapeIdx = null;

    map.getContainer().style.cursor = '';
    document.getElementById('mapHint').classList.add('hide');

    renderDrawnLotsList();
}

function updateStep2() {
    const s2 = document.getElementById('step2');
    if (drawnPolygons.length > 0) {
        s2.classList.add('active-step');
        s2.classList.remove('done-step');
        document.getElementById('step3').classList.add('active-step');
    }
}

function removeDrawnLot(index) {
    // If currently editing this lot, cancel the edit first
    if (editShapeIdx === index) finishEditShape(index);
    // Preserve land type selections
    drawnPolygons.forEach((p, i) => {
        const sel = document.getElementById('drawn-type-' + i);
        if (sel) p.landType = sel.value;
    });
    // Remove from map
    drawnLayerGroup.removeLayer(drawnPolygons[index].layer);
    drawnLayerGroup.removeLayer(drawnPolygons[index].labelMarker);
    drawnPolygons.splice(index, 1);
    // Re-number
    drawnPolygons.forEach((p, i) => {
        p.lotNum = i + 1;
        // Update label
        drawnLayerGroup.removeLayer(p.labelMarker);
        const center = p.layer.getBounds().getCenter();
        const lbl = L.marker(center, {
            icon: L.divIcon({ className: '', html: `<div style="background:#1a2744;color:white;padding:2px 7px;border-radius:4px;font-size:11px;font-weight:700">${i+1}</div>`, iconAnchor: [12, 8] }),
            interactive: false
        }).addTo(drawnLayerGroup);
        p.labelMarker = lbl;
    });
    renderDrawnLotsList();
}

// ── Build notes from extra form fields ──
function val(id) { return (document.getElementById(id)?.value || '').trim(); }

// Read municipality — either the select value or the custom text input
function getMuniValue() {
    const sel = document.getElementById('surveyMunicipality');
    if (sel && sel.value === '__custom__') {
        return (document.getElementById('surveyMunicipalityCustom')?.value || '').trim();
    }
    return sel ? sel.value.trim() : '';
}

// Read barangay — either the select value or the custom text input
function getBrgyValue() {
    const sel = document.getElementById('surveyBarangay');
    if (sel && sel.value === '__custom_brgy__') {
        return (document.getElementById('surveyBarangayCustom')?.value || '').trim();
    }
    return sel ? sel.value.trim() : '';
}

// When user types in the custom municipality box, enable barangay only if known
function onCustomMuniInput() {
    // No barangay data for custom municipalities — keep disabled with empty
    const brgySel = document.getElementById('surveyBarangay');
    if (brgySel) {
        brgySel.innerHTML = '<option value="">— Select Barangay —</option>';
        const custom = document.createElement('option');
        custom.value = '__custom_brgy__'; custom.textContent = '— Type custom barangay —';
        brgySel.appendChild(custom);
        brgySel.disabled = false;
    }
}

function buildNotes() {
    return [
        val('surveyNotes'),
        getBrgyValue()             ? 'Brgy: '      + getBrgyValue()           : '',
        val('surveyLocation')      ? 'Loc: '       + val('surveyLocation')    : '',
        val('surveyProvince')      ? 'Province: '  + val('surveyProvince')    : '',
        val('boundaryLine')        ? 'Line: '      + val('boundaryLine')      : '',
        val('boundaryBearing')     ? 'Bearing: '   + val('boundaryBearing')   : '',
        val('boundaryDistance')    ? 'Distance: '  + val('boundaryDistance')  + 'm' : '',
        val('boundaryLotNo')       ? 'Lot ref: '   + val('boundaryLotNo')     : '',
        val('boundaryClaimant')    ? 'Claimant: '  + val('boundaryClaimant')  : '',
    ].filter(Boolean).join(' | ');
}

async function saveLSNDraw() {
    const lsn          = document.getElementById('lsnInput').value.trim();
    const owner        = document.getElementById('originalOwner').value.trim();
    const municipality = getMuniValue();
    const dateRegistered = document.getElementById('surveyDate').value;
    const notes = buildNotes();

    if (!lsn)          { showAlert('error', 'Please enter a Survey Number (LSN).'); return; }
    if (!owner)        { showAlert('error', 'Please enter the original owner name.'); return; }
    if (!municipality) { showAlert('error', 'Please select a municipality/city.'); return; }
    if (drawnPolygons.length === 0) { showAlert('error', 'Draw at least one lot on the map.'); return; }

    // Build lots array — owner assigned later via Edit, use original_owner as default
    const lots = drawnPolygons.map((p, i) => {
        const landType = document.getElementById(`drawn-type-${i}`)?.value || p.landType || 'agricultural';
        return {
            lot_number: p.lotNum,
            owner_name: owner, // use survey owner as default; can be edited per-lot later
            land_type:  landType,
            area:       Math.round(p.areaSqm * 100) / 100,
            polygon:    p.latlngs.map(ll => [ll.lat, ll.lng]),
        };
    });

    // The record's centre is the middle of the lots actually drawn, so it is always where the lots are
    const allLats = drawnPolygons.flatMap(p => p.latlngs.map(ll => ll.lat));
    const allLngs = drawnPolygons.flatMap(p => p.latlngs.map(ll => ll.lng));
    const centerLat = allLats.reduce((a,b)=>a+b,0) / allLats.length;
    const centerLng = allLngs.reduce((a,b)=>a+b,0) / allLngs.length;

    try {
        const res = await apiFetch('/api/surveys', 'POST', {
            lsn, original_owner: owner, municipality, date_registered: dateRegistered, notes,
            center_lat: centerLat, center_lng: centerLng,
            lot_count: lots.length,
            mode: 'draw',
            lots,
        });
        if (res.success) {
            resetDrawMode();
            await loadSurveys();
            showSavedRecord(allSurveys.find(s => s.lsn === lsn), lots.length);
        } else {
            showAlert('error', res.message || 'Failed to save.');
        }
    } catch(e) {
        showAlert('error', e.message);
    }
}

function resetDrawMode() {
    cancelLDCDraw();
    drawnPolygons.forEach(p => { drawnLayerGroup.removeLayer(p.layer); drawnLayerGroup.removeLayer(p.labelMarker); });
    drawnPolygons = [];
    renderDrawnLotsList();
    ['lsnInput','originalOwner','surveyNotes','surveyMunicipality','surveyDate',
     'surveyBarangay','surveyLocation','surveyProvince','centerLat','centerLng',
     'surveyMunicipalityCustom','surveyBarangayCustom',
     'boundaryLine','boundaryBearing','boundaryDistance','boundaryLotNo','boundaryClaimant'
    ].forEach(id => { const el = document.getElementById(id); if (el) el.value=''; });
    // Reset custom input visibility
    const cm = document.getElementById('surveyMunicipalityCustom');
    const cb = document.getElementById('surveyBarangayCustom');
    if (cm) cm.style.display = 'none';
    if (cb) cb.style.display = 'none';
    // Re-populate municipality list (province stays Pangasinan)
    onProvinceChange('Pangasinan');
    document.getElementById('step2').classList.remove('active-step','done-step');
    document.getElementById('step3').classList.remove('active-step','done-step');
    document.getElementById('drawBtnText').textContent = 'Start Drawing Lot';
    if (pickedMarker) { map.removeLayer(pickedMarker); pickedMarker = null; }
    const cw = document.getElementById('coordWarn'); if (cw) cw.style.display = 'none';
}

// ══════════════════════════════════════════════════════════════
// GRID MODE
// ══════════════════════════════════════════════════════════════
// Why a typed coordinate pair cannot be used, or '' when it is fine
function coordProblem(lat, lng) {
    if (lat >= 115 && lat <= 128 && lng >= 4 && lng <= 22) return 'Latitude and longitude look swapped. Latitude comes first (about 15.9), then longitude (about 120.5).';
    if (lat < -90 || lat > 90 || lng < -180 || lng > 180) return 'Latitude must be between -90 and 90 and longitude between -180 and 180.';
    if (lat < 4 || lat > 22 || lng < 115 || lng > 128) return 'These coordinates are outside the Philippines. Check the numbers (Pangasinan is about 15.9, 120.5).';
    return '';
}
let pickingMode  = false;
let pickedMarker = null;

function togglePick() {
    pickingMode = !pickingMode;
    const btn = document.getElementById('pickBtn');
    if (pickingMode) {
        btn.classList.add('active'); btn.innerHTML = '<i class="fas fa-times"></i> Cancel';
        map.getContainer().style.cursor = 'crosshair';
        document.getElementById('mapHint').innerHTML = '<i class="fas fa-crosshairs"></i> Click the map to set the location.';
        document.getElementById('mapHint').classList.remove('hide');
    } else {
        btn.classList.remove('active'); btn.innerHTML = '<i class="fas fa-crosshairs"></i> Pick';
        map.getContainer().style.cursor = '';
        document.getElementById('mapHint').classList.add('hide');
    }
}

map.on('click', function(e) {
    if (divideActive) return;
    if (reshapeLotId !== null) return; // don't pick while reshaping
    if (editShapeIdx !== null) return; // don't pick while editing draw shape
    if (!pickingMode || drawingActive) return;
    const {lat, lng} = e.latlng;
    document.getElementById('centerLat').value = lat.toFixed(7);
    document.getElementById('centerLng').value = lng.toFixed(7);
    if (pickedMarker) map.removeLayer(pickedMarker);
    pickedMarker = L.marker([lat, lng], {
        icon: L.divIcon({ className: '', html: '<div style="background:#1a2744;color:white;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;white-space:nowrap">Location</div>', iconAnchor: [30,10] })
    }).addTo(map);
    const cw = document.getElementById('coordWarn'); if (cw) cw.style.display = 'none';
    togglePick();
});

function updateLotRows() {
    const count = parseInt(document.getElementById('lotCount').value) || 0;
    const area  = parseFloat(document.getElementById('totalArea').value) || 0;
    const container = document.getElementById('lotOwnerRows');
    const display   = document.getElementById('areaPerLotDisplay');

    if (count > 0 && area > 0) {
        const perLot = (area / count).toFixed(2);
        document.getElementById('areaPerLotVal').textContent = Number(perLot).toLocaleString();
        document.getElementById('areaPerLotHa').textContent  = (perLot/10000).toFixed(4);
        display.style.display = 'block';
        // Computed chip
        const chip = document.getElementById('computedChip');
        document.getElementById('computedNum').textContent = count;
        document.getElementById('computedAreaEach').textContent = Number(perLot).toLocaleString();
        document.getElementById('computedTotal').textContent = area.toLocaleString();
        document.getElementById('computedHa').textContent = (area/10000).toFixed(4);
        if (chip) chip.style.display = 'flex';
    } else {
        display.style.display = 'none';
        const chip = document.getElementById('computedChip');
        if (chip) chip.style.display = 'none';
    }

    if (count < 1 || count > 500) {
        container.innerHTML = '<div style="font-size:11.5px;color:#aaa;text-align:center;padding:14px">Enter 1–500 lots</div>';
        return;
    }
    let html = '';
    for (let i = 1; i <= count; i++) {
        html += `<div class="lot-row"><div class="lot-num-label">${i}</div>
            <div style="display:flex;flex-direction:column;gap:4px;flex:1">
                <input type="text" class="form-input" id="owner_${i}" placeholder="Owner" style="font-size:12px">
                <select id="type_${i}" class="form-input" style="font-size:11.5px;padding:5px 7px">
                    <option value="agricultural">Agricultural</option>
                    <option value="residential">Residential</option>
                    <option value="commercial">Commercial</option>
                    <option value="industrial">Industrial</option>
                    <option value="government">Government</option>
                    <option value="other">Other</option>
                </select>
            </div></div>`;
    }
    container.innerHTML = html;
}

async function saveLSNGrid() {
    const lsn          = document.getElementById('lsnInput').value.trim();
    const owner        = document.getElementById('originalOwner').value.trim();
    const municipality = getMuniValue();
    const dateRegistered = document.getElementById('surveyDate').value;
    const notes = buildNotes();
    // The grid is built around the Location entered or picked; without one, around the middle of the map
    const lat   = parseFloat(document.getElementById('centerLat').value);
    const lng   = parseFloat(document.getElementById('centerLng').value);
    if (!isNaN(lat) && !isNaN(lng) && coordProblem(lat, lng)) { showAlert('error', coordProblem(lat, lng)); return; }
    const area  = parseFloat(document.getElementById('totalArea').value);
    const count = parseInt(document.getElementById('lotCount').value);

    if (!lsn)          { showAlert('error', 'Please enter a Survey Number (LSN).'); return; }
    if (!owner)        { showAlert('error', 'Please enter the original owner name.'); return; }
    if (!municipality) { showAlert('error', 'Please select a municipality/city.'); return; }
    if (!area || !count) {
        showAlert('error', 'Please enter total area and number of lots.'); return;
    }
    // If no center picked and no manual lat/lng, use current map center as fallback
    const finalLat = !isNaN(lat) && !isNaN(lng) ? lat : map.getCenter().lat;
    const finalLng = !isNaN(lat) && !isNaN(lng) ? lng : map.getCenter().lng;
    const lots = [];
    for (let i = 1; i <= count; i++) {
        lots.push({
            lot_number: i,
            owner_name: document.getElementById(`owner_${i}`)?.value.trim() || `Owner ${i}`,
            land_type:  document.getElementById(`type_${i}`)?.value || 'agricultural',
        });
    }
    try {
        const res = await apiFetch('/api/surveys', 'POST', {
            lsn, original_owner: owner, municipality, date_registered: dateRegistered, notes,
            total_area: area, center_lat: finalLat, center_lng: finalLng,
            lot_count: count, mode: 'grid', lots,
        });
        if (res.success) {
            resetGridMode();
            await loadSurveys(); // loadSurveys already calls renderSurveyOnMap for all surveys
            showSavedRecord(allSurveys.find(s => s.lsn === lsn), count);
        } else { showAlert('error', res.message || 'Failed.'); }
    } catch(e) { showAlert('error', e.message); }
}

function resetGridMode() {
    ['lsnInput','originalOwner','surveyNotes','surveyMunicipality','surveyDate',
     'surveyBarangay','surveyLocation','surveyProvince','centerLat','centerLng',
     'surveyMunicipalityCustom','surveyBarangayCustom',
     'boundaryLine','boundaryBearing','boundaryDistance','boundaryLotNo','boundaryClaimant',
     'centerLat','centerLng','totalArea','lotCount'
    ].forEach(id => { const el = document.getElementById(id); if (el) el.value=''; });
    const cm2 = document.getElementById('surveyMunicipalityCustom');
    const cb2 = document.getElementById('surveyBarangayCustom');
    if (cm2) cm2.style.display = 'none';
    if (cb2) cb2.style.display = 'none';
    onProvinceChange('Pangasinan');
    document.getElementById('lotOwnerRows').innerHTML = '<div style="font-size:11.5px;color:#aaa;text-align:center;padding:14px">Enter number of lots above</div>';
    document.getElementById('areaPerLotDisplay').style.display = 'none';
    const chip = document.getElementById('computedChip');
    if (chip) chip.style.display = 'none';
    if (pickedMarker) { map.removeLayer(pickedMarker); pickedMarker = null; }
}

// ══════════════════════════════════════════════════════════════
// SURVEY RENDERING (shared)
// ══════════════════════════════════════════════════════════════
function renderSurveyOnMap(survey) {
    if (surveyLayers[survey.id]) {
        Object.values(surveyLayers[survey.id].lots).forEach(ls => ls.forEach(l => map.removeLayer(l)));
        if (surveyLayers[survey.id].boundary) map.removeLayer(surveyLayers[survey.id].boundary);
    }
    surveyLayers[survey.id] = { boundary: null, lots: {} };
    const allCoords = [];

    // Build a set of lot IDs that have children — these are divided regardless of DB flag
    const dividedIds = new Set();
    (survey.lots || []).forEach(l => { if (l.parent_lot_id) dividedIds.add(l.parent_lot_id); });

    (survey.lots || []).forEach(lot => {
        // Handle both JSON string and already-parsed array (from different API responses)
        let polygons;
        if (typeof lot.polygons === 'string') {
            try { polygons = JSON.parse(lot.polygons || '[]'); } catch(e) { polygons = []; }
        } else if (Array.isArray(lot.polygons)) {
            polygons = lot.polygons;
        } else {
            polygons = [];
        }
        surveyLayers[survey.id].lots[lot.id] = [];

        // Divided parent lots now have their own polygon (the remainder after division).
        // They ARE selectable on the map — they represent the remaining area.
        // We show them with a distinct style to indicate they have children.
        const isDivided = lot.is_divided || dividedIds.has(lot.id);
        // No longer skip divided lots — they have their own remaining polygon to display.

        polygons.forEach(poly => {
            if (!poly || poly.length < 3) return;
            // Sub-lots (children of a divided lot) use purple; divided parents use orange dashed; normal = blue
            const isSubLot    = !!lot.parent_lot_id;
            const fillColor   = isDivided ? '#e65100' : (isSubLot ? '#7b1fa2' : '#3a5a9a');
            const borderColor = isDivided ? '#e65100' : (isSubLot ? '#7b1fa2' : '#1a2744');
            const dashArray   = isDivided ? '5,3' : null;
            const fillOp      = isDivided ? 0.15 : 0.3;
            const layer = L.polygon(poly, {
                color: borderColor, fillColor: fillColor, fillOpacity: fillOp,
                weight: 1.5, dashArray: dashArray
            }).addTo(map);
            (function(capturedLot, capturedLayer) {
                capturedLayer.on('click', function() { openLotPopup(capturedLot, capturedLayer); });
            })(lot, layer);

            const center = layer.getBounds().getCenter();
            const label  = L.marker(center, {
                icon: L.divIcon({
                    className: '',
                    html: '<div style="background:' + (isSubLot ? '#7b1fa2' : '#1a2744') + ';color:white;padding:2px 6px;border-radius:3px;font-size:10px;font-weight:700;cursor:pointer">' + lot.lot_number + '</div>',
                    iconAnchor: [10, 8]
                })
            }).addTo(map);
            (function(capturedLot, capturedLayer) {
                label.on('click', function() { openLotPopup(capturedLot, capturedLayer); });
            })(lot, layer);

            surveyLayers[survey.id].lots[lot.id].push(layer, label);
            poly.forEach(c => allCoords.push(Array.isArray(c) ? c : [c.lat, c.lng]));
        });
    });

    if (allCoords.length > 0) {
        const lats   = allCoords.map(c => c[0]);
        const lngs   = allCoords.map(c => c[1]);
        const bounds = [[Math.min(...lats), Math.min(...lngs)], [Math.max(...lats), Math.max(...lngs)]];
        const boundary = L.rectangle(bounds, { color: '#e53935', weight: 2, fill: false, dashArray: '6,4' }).addTo(map);

        const lsnLabel = L.marker([(Math.max(...lats)), (Math.min(...lngs)+Math.max(...lngs))/2], {
            icon: L.divIcon({ className: '', html: `<div style="background:#e53935;color:white;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;cursor:pointer">${survey.lsn}</div>`, iconAnchor: [28,20] })
        }).addTo(map);
        lsnLabel.on('click', () => { if (divideActive) return; if (LR_MODE !== 'record') { location.href = recordUrl(survey.id); return; } map.fitBounds(bounds, {padding:[30,30]}); selectSurvey(survey.id); });

        surveyLayers[survey.id].boundary = boundary;
        surveyLayers[survey.id].lots['_lbl'] = [lsnLabel];
    }
}

// ── Lot popup — opens full detail panel in sidebar ────────────
function openLotPopup(lot, layer) {
    // Never interrupt an active or pending divide
    if (divideActive || divideCurrentLotId) return;

    // Find the survey this lot belongs to
    const survey = allSurveys.find(s => (s.lots||[]).some(l => l.id === lot.id));
    if (!survey) return;
    // In the workspace, a lot is opened on its record's own page
    if (LR_MODE !== 'record') { location.href = recordUrl(survey.id, lot.id); return; }

    // Highlight briefly
    layer.setStyle({ weight: 3, color: '#e65100', fillOpacity: 0.45 });
    setTimeout(() => layer.setStyle({ weight: 1.5, color: '#1a2744', fillColor: '#3a5a9a', fillOpacity: 0.3 }), 3000);

    // Show survey detail with this lot selected/expanded
    showSurveyDetail(survey, lot.id);
    switchTab('surveys');

    setTimeout(() => {
        const lotEl = document.getElementById(`lot-row-${lot.id}`);
        if (lotEl) {
            lotEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            selectLotDetail(lot.id, survey.id);
        }
    }, 200);
}

// ── Edit modal ────────────────────────────────────────────────
// ── Edit Survey modal ─────────────────────────────────────────
let currentEditSurveyId = null;

function openEditSurveyModal(id, lsn, owner, municipality, dateReg, notes) {
    currentEditSurveyId = id;
    document.getElementById('editSurveyId').value = id;
    document.getElementById('editSurveyLsn').value = lsn || '';
    document.getElementById('editSurveyOwner').value = owner || '';
    document.getElementById('editSurveyDate').value = dateReg ? dateReg.split('T')[0] : '';
    document.getElementById('editSurveyNotes').value = notes || '';

    // Parse barangay/zone/location from notes
    const brgyMatch = (notes||'').match(/Brgy[.:]\s*([^|]+)/i);
    const zoneMatch = (notes||'').match(/Zone[.:]\s*([^|]+)/i);
    const locMatch  = (notes||'').match(/Loc[.:]\s*([^|]+)/i);
    document.getElementById('editSurveyZone').value     = zoneMatch ? zoneMatch[1].trim() : '';
    document.getElementById('editSurveyLocation').value = locMatch  ? locMatch[1].trim()  : '';

    // Set municipality
    const muniSel = document.getElementById('editSurveyMunicipality');
    const muniCustom = document.getElementById('editSurveyMunicipalityCustom');
    // Check if municipality is in the list
    const opt = Array.from(muniSel.options).find(o => o.value === municipality);
    if (opt) {
        muniSel.value = municipality;
        muniCustom.style.display = 'none';
        onEditSurveyMuniChange(municipality);
    } else if (municipality) {
        muniSel.value = '__custom__';
        muniCustom.style.display = 'block';
        muniCustom.value = municipality;
    } else {
        muniSel.value = '';
        muniCustom.style.display = 'none';
    }

    // Set barangay
    const brgySel = document.getElementById('editSurveyBarangay');
    const brgyCustom = document.getElementById('editSurveyBarangayCustom');
    const brgyVal = brgyMatch ? brgyMatch[1].trim() : '';
    setTimeout(() => {
        const brgyOpt = Array.from(brgySel.options).find(o => o.value === brgyVal);
        if (brgyOpt) {
            brgySel.value = brgyVal;
            brgyCustom.style.display = 'none';
        } else if (brgyVal) {
            brgySel.value = '__custom_brgy__';
            brgyCustom.style.display = 'block';
            brgyCustom.value = brgyVal;
        }
    }, 100);

    document.getElementById('editSurveyModal').style.display = 'flex';
}

function closeEditSurveyModal() {
    document.getElementById('editSurveyModal').style.display = 'none';
    currentEditSurveyId = null;
}

function onEditSurveyMuniChange(muni) {
    const muniCustom = document.getElementById('editSurveyMunicipalityCustom');
    const brgySel    = document.getElementById('editSurveyBarangay');
    const brgyCustom = document.getElementById('editSurveyBarangayCustom');

    muniCustom.style.display = (muni === '__custom__') ? 'block' : 'none';
    if (muni === '__custom__') { muniCustom.focus(); return; }

    // Populate barangay from locationData
    brgySel.innerHTML = '<option value="">— Select Barangay —</option>';
    brgyCustom.style.display = 'none';
    const brgys = window.locationData?.Pangasinan?.[muni] || [];
    brgys.filter(b => b !== '— Custom —').forEach(b => {
        const o = document.createElement('option');
        o.value = b; o.textContent = b;
        brgySel.appendChild(o);
    });
    const customOpt = document.createElement('option');
    customOpt.value = '__custom_brgy__'; customOpt.textContent = '— Type custom barangay —';
    brgySel.appendChild(customOpt);
    brgySel.disabled = false;
    brgySel.onchange = function() {
        brgyCustom.style.display = (this.value === '__custom_brgy__') ? 'block' : 'none';
        if (this.value === '__custom_brgy__') brgyCustom.focus();
    };
}

async function saveSurveyEdit() {
    const id    = currentEditSurveyId;
    const lsn   = document.getElementById('editSurveyLsn').value.trim();
    const owner = document.getElementById('editSurveyOwner').value.trim();
    if (!lsn || !owner) { showAlert('error', 'LSN and Owner are required.'); return; }

    // Build municipality value
    const muniSel = document.getElementById('editSurveyMunicipality');
    let municipality = muniSel.value === '__custom__'
        ? document.getElementById('editSurveyMunicipalityCustom').value.trim()
        : muniSel.value;

    // Build barangay value
    const brgySel = document.getElementById('editSurveyBarangay');
    let barangay = brgySel.value === '__custom_brgy__'
        ? document.getElementById('editSurveyBarangayCustom').value.trim()
        : (brgySel.value || '');

    const zone     = document.getElementById('editSurveyZone').value.trim();
    const location = document.getElementById('editSurveyLocation').value.trim();
    const dateReg  = document.getElementById('editSurveyDate').value;
    const baseNotes= document.getElementById('editSurveyNotes').value.trim();

    // Rebuild notes with updated fields
    const notesParts = [
        baseNotes,
        zone      ? 'Zone: ' + zone      : '',
        barangay  ? 'Brgy: ' + barangay  : '',
        location  ? 'Loc: '  + location  : '',
        municipality ? 'Province: Pangasinan' : '',
    ].filter(Boolean);
    const notes = notesParts.join(' | ') || null;

    try {
        const res = await apiFetch(`/api/surveys/${id}`, 'PUT', {
            lsn, original_owner: owner, municipality: municipality || null,
            date_registered: dateReg || null, notes,
        });
        if (res.success) {
            closeEditSurveyModal();
            await loadSurveys();
            const updated = allSurveys.find(s => s.id === id);
            if (updated) showSurveyDetail(updated);
            showAlert('success', `Survey "${lsn}" updated.`);
        } else {
            showAlert('error', res.message || 'Failed to save.');
        }
    } catch(e) { showAlert('error', e.message); }
}

// ── Lot detail inline panel ───────────────────────────────────
let currentLotId     = null;
let currentLotSurvey = null;

function selectLotDetail(lotId, surveyId) {
    if (divideActive || divideCurrentLotId) {
        if (lotId !== divideCurrentLotId) {
            showAlert('error', 'Finish or cancel the divide first.');
        }
        return;
    }
    // Divided parent lots are now selectable — they represent the remaining area.
    // Only block if explicitly has no polygon (pure boundary record from old system).
    // We allow clicking divided lots so users can re-divide or view their remaining area.
    if (currentLotId === lotId) {
        currentLotId = null;
        const panel = document.getElementById(`lot-detail-inline-${lotId}`);
        if (panel) panel.innerHTML = '';
        const row = document.getElementById(`lot-row-${lotId}`);
        if (row) row.style.cssText = '';
        return;
    }

    // Collapse any previously open detail
    if (currentLotId) {
        const old = document.getElementById(`lot-detail-inline-${currentLotId}`);
        if (old) old.innerHTML = '';
        const oldRow = document.getElementById(`lot-row-${currentLotId}`);
        if (oldRow) oldRow.style.border = '';
    }

    currentLotId     = lotId;
    currentLotSurvey = allSurveys.find(s => s.id === surveyId);
    const lot        = (currentLotSurvey?.lots || []).find(l => l.id === lotId);
    if (!lot) return;

    // Highlight the lot on the map
    if (surveyLayers[surveyId]?.lots?.[lotId]) {
        surveyLayers[surveyId].lots[lotId].forEach(l => {
            if (l.setStyle) l.setStyle({ weight:3, color:'#e65100', fillOpacity:0.45 });
        });
    }

    const row = document.getElementById(`lot-row-${lotId}`);
    if (row) row.style.cssText = 'border:2px solid #1a2744;background:#f0f4ff;border-radius:8px;cursor:pointer;';

    // Ensure the inline container exists (may need to be inserted after the row)
    let container = document.getElementById(`lot-detail-inline-${lotId}`);
    if (!container) {
        container = document.createElement('div');
        container.id = `lot-detail-inline-${lotId}`;
        row.after(container);
    }

    showLotDetailPanel(lot, container);

    setTimeout(() => container.scrollIntoView({ behavior:'smooth', block:'nearest' }), 100);
}

function showLotDetailPanel(lot, container) {
    const areaHa  = (lot.area / 10000).toFixed(4);
    const ltColor = { agricultural:'#2e7d32', residential:'#1565c0', commercial:'#e65100', industrial:'#6a1b9a', government:'#00838f', other:'#555' };
    const ltBg    = { agricultural:'#e8f5e9', residential:'#e3f2fd', commercial:'#fff3e0', industrial:'#f3e5f5', government:'#e0f7fa', other:'#f5f5f5' };
    const lt      = lot.land_type || 'agricultural';
    const ltLabel = lt.charAt(0).toUpperCase() + lt.slice(1);
    const attTxt  = (lot.attachment_count || 0) + ' file' + (lot.attachment_count !== 1 ? 's' : '');
    const notesRow = lot.notes
        ? '<div class="lot-detail-row"><span class="lot-detail-label">Notes</span><span class="lot-detail-val" style="font-size:11.5px;font-style:italic">' + lot.notes + '</span></div>'
        : '';

    // Status row — sub-lots show which parent they came from; divided lots show sub-lot count
    let statusRow = '';
    if (lot.parent_lot_id) {
        const parentLot = (currentLotSurvey ? currentLotSurvey.lots||[] : []).find(function(l){ return l.id === lot.parent_lot_id; });
        const parentRef = parentLot ? 'Lot ' + parentLot.lot_number : 'Lot #' + lot.parent_lot_id;
        statusRow = '<div class="lot-detail-row"><span class="lot-detail-label">Origin</span><span class="lot-detail-val"><span style="padding:2px 8px;border-radius:6px;font-size:11px;font-weight:600;background:#f3e5f5;color:#7b1fa2;border:1px solid #ce93d8"><i class="fas fa-sitemap" style="margin-right:3px"></i>Sub-lot</span> <span style="font-size:10.5px;color:#aaa">split from ' + parentRef + '</span></span></div>';
    }
    if (lot.is_divided) {
        const survey = currentLotSurvey;
        const childCount = survey ? (survey.lots||[]).filter(l => l.parent_lot_id === lot.id).length : 0;
        statusRow += '<div class="lot-detail-row"><span class="lot-detail-label">Sub-lots</span><span class="lot-detail-val"><span style="padding:2px 8px;border-radius:6px;font-size:11px;font-weight:600;background:#fff3e0;color:#e65100;border:1px solid #ffcc80"><i class="fas fa-cut" style="margin-right:3px"></i>' + childCount + ' sub-lot' + (childCount !== 1 ? 's' : '') + '</span> <span style="font-size:10.5px;color:#aaa">— showing remaining area</span></span></div>';
    }

    const actionBar = isAdmin
        ? '<div class="lot-action-bar">' +
          '<button class="lot-action-btn lat-edit"   onclick="showLotEditForm(' + lot.id + ')"><i class="fas fa-pencil-alt"></i> Edit</button>' +
          '<button class="lot-action-btn lat-attach" onclick="showLotAttachPanel(' + lot.id + ')"><i class="fas fa-paperclip"></i> Attach</button>' +
          '<button class="lot-action-btn" style="background:#f3e5f5;color:#7b1fa2;border:1px solid #ce93d8" onclick="startLotReshape(' + lot.id + ')"><i class="fas fa-vector-square"></i> Reshape</button>' +
          '<button class="lot-action-btn lat-divide" onclick="startInlineDivide(' + lot.id + ')"><i class="fas fa-cut"></i> Divide</button>' +
          '<button class="lot-action-btn" style="background:#ffebee;color:#e53935;border:1px solid #ffcdd2;grid-column:1/-1" onclick="deleteLot(' + lot.id + ',\'' + escJs('Lot ' + lot.lot_number) + '\')"><i class="fas fa-trash"></i> Delete Plot</button>' +
          '</div>'
        : '';

    container.innerHTML =
        '<div class="lot-detail-panel">' +
        '<div class="lot-detail-title">' +
        '<span><i class="fas fa-draw-polygon" style="margin-right:5px;color:#1a2744"></i>Lot ' + lot.lot_number + ' Details</span>' +
        '<button onclick="closeLotDetail(' + lot.id + ')" style="background:none;border:none;color:#bbb;cursor:pointer;font-size:13px;padding:2px 4px"><i class="fas fa-times"></i></button>' +
        '</div>' +
        '<div class="lot-detail-row"><span class="lot-detail-label">Owner</span><span class="lot-detail-val">' + lot.owner_name + '</span></div>' +
        '<div class="lot-detail-row"><span class="lot-detail-label">Area</span><span class="lot-detail-val">' + Number(lot.area).toLocaleString() + ' sqm \u00b7 ' + areaHa + ' ha</span></div>' +
        '<div class="lot-detail-row"><span class="lot-detail-label">Land Type</span><span class="lot-detail-val"><span style="padding:2px 8px;border-radius:6px;font-size:11px;font-weight:600;background:' + (ltBg[lt]||'#f5f5f5') + ';color:' + (ltColor[lt]||'#555') + '">' + ltLabel + '</span></span></div>' +
        statusRow +
        notesRow +
        '<div class="lot-detail-row"><span class="lot-detail-label">Attachments</span><span class="lot-detail-val">' + attTxt + '</span></div>' +
        actionBar +
        '<div id="lot-subpanel-' + lot.id + '"></div>' +
        '</div>';

    loadLotAttachments(lot.id);
}

function closeLotDetail(lotId) {
    // Cancel any active reshape
    if (reshapeLotId === lotId) cancelLotReshape();
    // Reset map style
    if (currentLotSurvey && surveyLayers[currentLotSurvey.id]?.lots?.[lotId]) {
        surveyLayers[currentLotSurvey.id].lots[lotId].forEach(l => {
            if (l.setStyle) l.setStyle({ weight:1.5, color:'#1a2744', fillColor:'#3a5a9a', fillOpacity:0.3 });
        });
    }
    // Cancel any active divide
    if (divideActive) cancelInlineDivide(lotId);

    const container = document.getElementById(`lot-detail-inline-${lotId}`);
    if (container) container.innerHTML = '';
    const row = document.getElementById(`lot-row-${lotId}`);
    if (row) row.style.cssText = 'cursor:pointer;';
    currentLotId = null;
}

// ── Edit Plot inline form ─────────────────────────────────────
function buildLandTypeOptions(currentType) {
    const types = ['agricultural','residential','commercial','industrial','government','other'];
    return types.map(function(t) {
        const sel = (currentType || 'agricultural') === t ? 'selected' : '';
        const lbl = t.charAt(0).toUpperCase() + t.slice(1);
        return '<option value="' + t + '" ' + sel + '>' + lbl + '</option>';
    }).join('');
}

function showLotEditForm(lotId) {
    const survey = currentLotSurvey;
    const lot    = (survey?.lots||[]).find(l => l.id === lotId);
    if (!lot) return;
    const sub = document.getElementById('lot-subpanel-' + lotId);
    const opts = buildLandTypeOptions(lot.land_type);
    sub.innerHTML =
        '<div class="lot-edit-form" style="margin-top:8px">' +
        '<div style="font-size:12px;font-weight:700;color:#1a2744;margin-bottom:8px"><i class="fas fa-pencil-alt" style="margin-right:5px"></i>Edit Plot Info</div>' +
        '<div class="form-row"><label class="form-label">Owner Name <span style="color:#e53935">*</span></label>' +
        '<input type="text" id="lot-edit-owner-' + lotId + '" class="form-input" value="' + escJs(lot.owner_name) + '" placeholder="Owner name"></div>' +
        '<div class="form-row"><label class="form-label">Land Type</label>' +
        '<select id="lot-edit-type-' + lotId + '" class="form-input" style="font-size:12px;padding:6px 8px">' + opts + '</select></div>' +
        '<div class="form-row"><label class="form-label">Notes</label>' +
        '<input type="text" id="lot-edit-notes-' + lotId + '" class="form-input" value="' + escJs(lot.notes || '') + '" placeholder="Optional"></div>' +
        '<div style="display:flex;gap:8px;margin-top:8px">' +
        '<button onclick="document.getElementById(\'lot-subpanel-' + lotId + '\').innerHTML=\'\'" style="flex:1;padding:7px;background:#f5f5f5;color:#555;border:none;border-radius:7px;cursor:pointer;font-size:12px">Cancel</button>' +
        '<button onclick="saveLotInlineEdit(' + lotId + ')" style="flex:1;padding:7px;background:#1a2744;color:white;border:none;border-radius:7px;cursor:pointer;font-size:12px;font-weight:700">Save</button>' +
        '</div></div>';
}

async function saveLotInlineEdit(lotId) {
    const owner = document.getElementById(`lot-edit-owner-${lotId}`)?.value.trim();
    const lt    = document.getElementById(`lot-edit-type-${lotId}`)?.value;
    const notes = document.getElementById(`lot-edit-notes-${lotId}`)?.value.trim();
    if (!owner) { showAlert('error','Owner name is required.'); return; }
    try {
        const survey = currentLotSurvey;
        const lot    = (survey?.lots||[]).find(l => l.id === lotId);
        const res    = await apiFetch(`/api/lots/${lotId}`, 'PUT', {
            lot_number: lot?.lot_number, owner_name: owner, land_type: lt, notes,
        });
        if (res.success) {
            showAlert('success','Plot updated.');
            await loadSurveys();
            const updated = allSurveys.find(s => s.id === survey.id);
            if (updated) showSurveyDetail(updated, lotId);
        }
    } catch(e) { showAlert('error', e.message); }
}

// ── Attachment panel inline ───────────────────────────────────
function showLotAttachPanel(lotId) {
    const sub = document.getElementById('lot-subpanel-' + lotId);
    sub.innerHTML =
        '<div class="lot-edit-form" style="margin-top:8px">' +
        '<div style="font-size:12px;font-weight:700;color:#2e7d32;margin-bottom:8px"><i class="fas fa-paperclip" style="margin-right:5px"></i>Attachments</div>' +
        '<div class="attach-list" id="lotAttachList"></div>' +
        '<div class="attach-drop" id="lotAttachDrop" style="margin-top:8px"' +
        ' onclick="document.getElementById(\'lotAttachInput\').click()"' +
        ' ondragover="event.preventDefault();this.classList.add(\'dragover\')"' +
        ' ondragleave="this.classList.remove(\'dragover\')"' +
        ' ondrop="handleLotAttachDrop(event)">' +
        '<div class="attach-drop-text"><i class="fas fa-cloud-upload-alt" style="margin-right:5px"></i>Click or drag to attach</div>' +
        '</div>' +
        '<input type="file" id="lotAttachInput" multiple style="display:none"' +
        ' accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.gif,.webp,.bmp"' +
        ' onchange="uploadLotAttachments(this.files)">' +
        '<button onclick="document.getElementById(\'lot-subpanel-' + lotId + '\').innerHTML=\'\'" style="width:100%;margin-top:8px;padding:7px;background:#f5f5f5;color:#555;border:none;border-radius:7px;cursor:pointer;font-size:12px">Done</button>' +
        '</div>';
    currentLotId = lotId;
    loadLotAttachments(lotId);
}

// ══════════════════════════════════════════════════════════════
// RESHAPE EXISTING LOT
// ══════════════════════════════════════════════════════════════
let reshapeLotId       = null;
let reshapeVtxMarkers  = [];
let reshapeMidMarkers  = [];
let reshapeLayerGroup  = L.layerGroup().addTo(map);
let reshapeOrigLayer   = null;
let reshapeBoundary    = [];  // original polygon — vertices must stay inside this

function startLotReshape(lotId) {
    // Block during divide
    if (divideActive || divideCurrentLotId) {
        showAlert('error', 'Finish or cancel the divide first.'); return;
    }
    // Cancel any previous reshape
    if (reshapeLotId !== null) cancelLotReshape();

    const survey = currentLotSurvey;
    const lot    = (survey ? survey.lots || [] : []).find(l => l.id === lotId);
    if (!lot) return;

    // Parse polygons
    var polygons = [];
    if (Array.isArray(lot.polygons)) polygons = lot.polygons;
    else { try { polygons = JSON.parse(lot.polygons || '[]'); } catch(e) {} }
    if (!polygons.length || polygons[0].length < 3) {
        showAlert('error', 'This lot has no drawn polygon to reshape.');
        return;
    }

    reshapeLotId = lotId;
    var pts = polygons[0].map(function(c) {
        return Array.isArray(c) ? L.latLng(c[0], c[1]) : L.latLng(c.lat, c.lng);
    });

    // Allowed reshape boundary:
    // For sub-lots: the parent's original polygon (can't go outside parent boundary)
    // For normal lots: the lot's own polygon
    var boundary = pts.slice();
    if (lot.parent_lot_id && survey) {
        var parentLot = (survey.lots || []).find(function(l) { return l.id === lot.parent_lot_id; });
        if (parentLot) {
            var parentPolys = Array.isArray(parentLot.polygons) ? parentLot.polygons : [];
            try { if (!parentPolys.length) parentPolys = JSON.parse(parentLot.polygons || '[]'); } catch(e) {}
            if (parentPolys.length && parentPolys[0].length >= 3) {
                boundary = parentPolys[0].map(function(c) {
                    return Array.isArray(c) ? L.latLng(c[0], c[1]) : L.latLng(c.lat, c.lng);
                });
            }
        }
    }
    reshapeBoundary = boundary;

    // Dim the original map layer
    if (surveyLayers[survey.id] && surveyLayers[survey.id].lots[lotId]) {
        surveyLayers[survey.id].lots[lotId].forEach(function(l) {
            if (l.setStyle) l.setStyle({ opacity: 0.25, fillOpacity: 0.05 });
        });
    }

    // Build editable polygon on separate layer group
    reshapeLayerGroup.clearLayers();
    reshapeVtxMarkers = [];
    reshapeMidMarkers = [];

    // Show the allowed boundary as a dashed orange outline
    if (reshapeBoundary.length >= 3) {
        L.polygon(reshapeBoundary, {
            color: '#ff9800', weight: 1.5, fill: false, dashArray: '5,4', opacity: 0.7
        }).addTo(reshapeLayerGroup);
    }

    // For sub-lots: show sibling polygons as semi-transparent red so user avoids them
    if (lot.parent_lot_id && survey) {
        (survey.lots || []).filter(function(l) {
            return l.parent_lot_id === lot.parent_lot_id && l.id !== lotId && !l.is_divided;
        }).forEach(function(sib) {
            var sp = Array.isArray(sib.polygons) ? sib.polygons : [];
            try { if (!sp.length) sp = JSON.parse(sib.polygons || '[]'); } catch(e) {}
            if (sp.length && sp[0].length >= 3) {
                var sibPts = sp[0].map(function(c) { return Array.isArray(c) ? L.latLng(c[0],c[1]) : L.latLng(c.lat,c.lng); });
                L.polygon(sibPts, {
                    color: '#e53935', weight: 1, fillColor: '#e53935', fillOpacity: 0.15, dashArray: '3,3'
                }).addTo(reshapeLayerGroup);
            }
        });
    }

    var editPoly = L.polygon(pts, {
        color: '#7b1fa2', fillColor: '#7b1fa2', fillOpacity: 0.2, weight: 2
    }).addTo(reshapeLayerGroup);
    reshapeOrigLayer = editPoly;

    pts.forEach(function(pt) {
        _addReshapeVertex(pt);
    });

    _rebuildReshapeDisplay();

    // Show panel inside subpanel
    var sub = document.getElementById('lot-subpanel-' + lotId);
    if (sub) {
        sub.innerHTML =
            '<div class="lot-edit-form" style="margin-top:8px;background:#f3e5f5;border:1.5px solid #ce93d8;border-radius:8px;padding:10px 12px">' +
            '<div style="font-size:12px;font-weight:700;color:#7b1fa2;margin-bottom:6px"><i class="fas fa-vector-square" style="margin-right:5px"></i>Reshaping Lot ' + lot.lot_number + '</div>' +
            '<div style="font-size:11px;color:#555;margin-bottom:8px">' +
            '<b>Drag</b> corners to move · <b>Right-click</b> a corner to remove it · <b>Double-click midpoint dots</b> to add corners' +
            '</div>' +
            '<div id="reshape-area-' + lotId + '" style="font-size:11px;color:#7b1fa2;font-weight:600;margin-bottom:8px">' +
            Math.round(polygonAreaSqm(pts)).toLocaleString() + ' sqm' +
            '</div>' +
            '<div style="display:flex;gap:8px">' +
            '<button onclick="cancelLotReshape()" style="flex:1;padding:7px;background:#f5f5f5;color:#555;border:none;border-radius:7px;cursor:pointer;font-size:12px">Cancel</button>' +
            '<button onclick="saveLotReshape(' + lotId + ')" style="flex:1;padding:7px;background:#7b1fa2;color:white;border:none;border-radius:7px;cursor:pointer;font-size:12px;font-weight:700"><i class="fas fa-save" style="margin-right:5px"></i>Save Shape</button>' +
            '</div></div>';
    }

    map.getContainer().style.cursor = 'crosshair';
    document.getElementById('mapHint').innerHTML =
        '<i class="fas fa-vector-square" style="color:#7b1fa2"></i> Drag corners · Right-click to remove · Click midpoints to add · <strong>Save Shape</strong> when done.';
    document.getElementById('mapHint').classList.remove('hide');

    try { map.fitBounds(editPoly.getBounds(), { padding: [60, 60] }); } catch(e) {}
}

function _addReshapeVertex(pt) {
    var m = L.circleMarker(pt, {
        radius: 8, color: '#fff', fillColor: '#7b1fa2',
        fillOpacity: 1, weight: 2.5, className: 'divide-vertex'
    }).addTo(reshapeLayerGroup);
    m.on('mousedown touchstart', function(e) {
        if (_vtxDragging) return;
        _vtxDragging  = m;
        _vtxDidDrag   = false;
        _vtxDragDist  = 0;
        _vtxOnDrag    = function(){ if (reshapeOrigLayer) reshapeOrigLayer.setLatLngs(reshapeVtxMarkers.map(function(x){return x.getLatLng();})); };
        _vtxOnDragEnd = _rebuildReshapeDisplay;
        _vtxClampPoly = reshapeBoundary.length ? reshapeBoundary : null;
        map.dragging.disable();
        L.DomEvent.stop(e);
    });
    m.on('contextmenu', function(e) {
        L.DomEvent.stop(e);
        if (reshapeVtxMarkers.length <= 3) return;
        var idx = reshapeVtxMarkers.indexOf(m);
        if (idx === -1) return;
        reshapeVtxMarkers.splice(idx, 1);
        reshapeLayerGroup.removeLayer(m);
        _rebuildReshapeDisplay();
    });
    reshapeVtxMarkers.push(m);
    return m;
}

function _rebuildReshapeDisplay() {
    // Remove old midpoints
    reshapeMidMarkers.forEach(function(m) { reshapeLayerGroup.removeLayer(m); });
    reshapeMidMarkers = [];

    var pts = reshapeVtxMarkers.map(function(m) { return m.getLatLng(); });

    // Update the editable polygon
    if (reshapeOrigLayer) reshapeOrigLayer.setLatLngs(pts);

    // Update area label
    if (reshapeLotId !== null) {
        var areaEl = document.getElementById('reshape-area-' + reshapeLotId);
        if (areaEl && pts.length >= 3) {
            areaEl.textContent = Math.round(polygonAreaSqm(pts)).toLocaleString() + ' sqm · ' + (polygonAreaSqm(pts)/10000).toFixed(4) + ' ha';
        }
    }

    // Build midpoint markers on every edge
    pts.forEach(function(pt, i) {
        var next = pts[(i + 1) % pts.length];
        var mid  = L.latLng((pt.lat + next.lat) / 2, (pt.lng + next.lng) / 2);
        var mp   = L.circleMarker(mid, {
            radius: 7, color: '#7b1fa2', fillColor: '#fff',
            fillOpacity: 1, weight: 2.5, opacity: 1, className: 'divide-vertex'
        }).addTo(reshapeLayerGroup);
        mp._isMidpoint = true;
        (function(insertAfter) {
            var _fired = false;
            mp.on('dblclick', function(e) {
                L.DomEvent.stop(e);
                if (_fired || _vtxDidDrag) return;
                _fired = true;
                var newM = _addReshapeVertex(mp.getLatLng());
                // Move to correct position: splice after insertAfter
                var curIdx = reshapeVtxMarkers.indexOf(newM);
                reshapeVtxMarkers.splice(curIdx, 1);
                reshapeVtxMarkers.splice(insertAfter + 1, 0, newM);
                _rebuildReshapeDisplay();
            });
        })(i);
        reshapeMidMarkers.push(mp);
    });
}

function cancelLotReshape() {
    if (reshapeLotId === null) return;
    reshapeLayerGroup.clearLayers();
    reshapeVtxMarkers = [];
    reshapeMidMarkers = [];
    reshapeOrigLayer  = null;
    reshapeBoundary   = [];

    // Restore original layer style
    if (currentLotSurvey && surveyLayers[currentLotSurvey.id]) {
        Object.values(surveyLayers[currentLotSurvey.id].lots).forEach(function(layers) {
            layers.forEach(function(l) { if (l.setStyle) l.setStyle({ opacity:1, fillOpacity:0.3 }); });
        });
    }

    var sub = document.getElementById('lot-subpanel-' + reshapeLotId);
    if (sub) sub.innerHTML = '';

    reshapeLotId = null;
    map.getContainer().style.cursor = '';
    document.getElementById('mapHint').classList.add('hide');
}

async function saveLotReshape(lotId) {
    var pts = reshapeVtxMarkers.map(function(m) { return m.getLatLng(); });
    if (pts.length < 3) { showAlert('error', 'Need at least 3 corners.'); return; }

    var area = polygonAreaSqm(pts);
    var polygon = pts.map(function(p) { return [p.lat, p.lng]; });

    var btn = document.querySelector('#lot-subpanel-' + lotId + ' button[onclick*="saveLotReshape"]');
    if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }

    try {
        var survey = currentLotSurvey;
        var lot    = (survey ? survey.lots || [] : []).find(function(l) { return l.id === lotId; });
        var res    = await apiFetch('/api/lots/' + lotId, 'PUT', {
            lot_number: lot ? lot.lot_number : 1,
            owner_name: lot ? lot.owner_name : '',
            land_type:  lot ? lot.land_type  : 'agricultural',
            notes:      lot ? lot.notes      : '',
            polygon:    polygon,
            area:       Math.round(area * 100) / 100,
        });
        if (res.success) {
            cancelLotReshape();
            await loadSurveys();
            var updated = allSurveys.find(function(s) { return s.id === (survey ? survey.id : 0); });
            if (updated) showSurveyDetail(updated, lotId);
            showAlert('success', 'Lot shape saved.');
        } else {
            showAlert('error', res.message || 'Failed to save.');
            if (btn) { btn.disabled = false; btn.textContent = 'Save Shape'; }
        }
    } catch(e) {
        showAlert('error', e.message);
        if (btn) { btn.disabled = false; btn.textContent = 'Save Shape'; }
    }
}

function pointInPolygon(point, polygon) {
    // Ray-casting algorithm
    let inside = false;
    const x = point.lng, y = point.lat;
    for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
        const xi = polygon[i].lng, yi = polygon[i].lat;
        const xj = polygon[j].lng, yj = polygon[j].lat;
        if (((yi > y) !== (yj > y)) && (x < (xj - xi) * (y - yi) / (yj - yi) + xi)) {
            inside = !inside;
        }
    }
    return inside;
}

function clampToPolygon(point, boundary) {
    if (pointInPolygon(point, boundary)) return point;
    // Find nearest point on the boundary edge
    let nearest = boundary[0];
    let minDist = Infinity;
    for (let i = 0; i < boundary.length; i++) {
        const a = boundary[i];
        const b = boundary[(i + 1) % boundary.length];
        // Project point onto segment ab
        const dx = b.lng - a.lng, dy = b.lat - a.lat;
        const len2 = dx * dx + dy * dy;
        const t = len2 === 0 ? 0 : Math.max(0, Math.min(1,
            ((point.lng - a.lng) * dx + (point.lat - a.lat) * dy) / len2));
        const proj = L.latLng(a.lat + t * dy, a.lng + t * dx);
        const d = Math.hypot(proj.lat - point.lat, proj.lng - point.lng);
        if (d < minDist) { minDist = d; nearest = proj; }
    }
    return nearest;
}

// ══════════════════════════════════════════════════════════════
// DIVIDE PLOT — N-way simultaneous edit
// ══════════════════════════════════════════════════════════════
// State variables
let divideOriginalLatlngs = [];   // LatLng[] of the lot being divided
let divideActive          = false;
let divideCurrentLotId    = null;
let divideTotalParts      = 2;
let divideActiveSublotIdx = null; // which part (1..N-1) the user is editing (-1 = none, 0 = reserved for A)
let divideBoundaryLayer   = null; // orange dashed outline of original lot
let dividePartLayers      = [];   // L.polygon for each part [0=partA-remainder, 1..N-1=editable]
let dividePartMarkers     = [];   // vertex LatLng[] for editable parts [index matches dividePartLayers]
let dividePartMidpts      = [];   // midpoint markers arrays
let dividePartVtxMarkers  = [];   // draggable vertex marker objects
let divideEditMarkers     = [];   // legacy alias kept for closeLotDetail cleanup

// Part A is index 0 (remainder, auto-fills).  Parts 1..N-1 are user-shaped.
const DIVIDE_COLORS  = ['#1a2744','#e53935','#2e7d32','#7b1fa2','#e65100','#00838f','#c62828','#1565c0','#558b2f','#4527a0'];
const DIVIDE_LABELS  = ['1','2','3','4','5','6','7','8','9','10'];

function setDivideMode(active) {
    divideActive = active;
    map.getContainer().style.cursor = active ? 'default' : '';
}

// ── Split helpers ─────────────────────────────────────────────
function polyBounds(pts) {
    var lats = pts.map(function(p){return p.lat;}), lngs = pts.map(function(p){return p.lng;});
    return { minLat:Math.min.apply(null,lats), maxLat:Math.max.apply(null,lats),
             minLng:Math.min.apply(null,lngs), maxLng:Math.max.apply(null,lngs) };
}

function slicePolygonVertical(pts, lngCut) {
    var left=[], right=[], n=pts.length;
    for (var i=0;i<n;i++) {
        var a=pts[i], b=pts[(i+1)%n];
        var aLeft = a.lng <= lngCut, bLeft = b.lng <= lngCut;
        if (aLeft) left.push(L.latLng(a.lat,a.lng)); else right.push(L.latLng(a.lat,a.lng));
        if (aLeft !== bLeft) {
            var t=(lngCut-a.lng)/(b.lng-a.lng), lat=a.lat+t*(b.lat-a.lat);
            left.push(L.latLng(lat,lngCut)); right.push(L.latLng(lat,lngCut));
        }
    }
    if (left.length<3)  left  = pts.slice();
    if (right.length<3) right = pts.slice();
    return [left, right];
}

// Find the vertical cut lng that gives leftFraction of the total area on the left side
function findEqualAreaCut(pts, leftFraction) {
    var bb = polyBounds(pts);
    var totalArea = polygonAreaSqm(pts);
    var target = totalArea * leftFraction;
    var lo = bb.minLng, hi = bb.maxLng;
    for (var i = 0; i < 40; i++) {
        var mid = (lo + hi) / 2;
        var pair = slicePolygonVertical(pts, mid);
        var leftArea = pair[0].length >= 3 ? polygonAreaSqm(pair[0]) : 0;
        if (leftArea < target) lo = mid; else hi = mid;
        if (hi - lo < 1e-9) break;
    }
    return (lo + hi) / 2;
}

// Split polygon into N roughly equal-AREA parts
function splitIntoN(pts, n) {
    if (n <= 1) return [pts];
    var parts = [], current = pts.slice();
    for (var i = 1; i < n; i++) {
        // We want 1/remaining fraction of current area on the left
        var fraction = 1 / (n - i + 1);
        var cut = findEqualAreaCut(current, fraction);
        var pair = slicePolygonVertical(current, cut);
        parts.push(pair[0]);
        current = pair[1];
    }
    parts.push(current);
    return parts;
}

// ── Shared vertex drag state (one listener for all markers) ──────
var _vtxDragging    = null;
var _vtxOnDrag      = null;   // called every mousemove (polygon update only)
var _vtxOnDragEnd   = null;   // called once on mouseup (full rebuild with midpoints)
var _vtxClampPoly   = null;
var _vtxDidDrag     = false;
var _vtxDragDist    = 0;

map.on('mousemove touchmove', function(e) {
    if (!_vtxDragging) return;
    _vtxDragDist++;
    if (_vtxDragDist > 2) _vtxDidDrag = true;
    var pt = _vtxClampPoly && _vtxClampPoly.length ? clampToPolygon(e.latlng, _vtxClampPoly) : e.latlng;
    _vtxDragging.setLatLng(pt);
    if (_vtxOnDrag) _vtxOnDrag();
});
map.on('mouseup touchend', function() {
    if (_vtxDragging) {
        var endCb = _vtxOnDragEnd;
        _vtxDragging = null; _vtxOnDrag = null; _vtxOnDragEnd = null; _vtxClampPoly = null;
        map.dragging.enable();
        // Run full rebuild (adds midpoints) after drag ends
        if (endCb) endCb();
        setTimeout(function(){ _vtxDidDrag = false; _vtxDragDist = 0; }, 100);
    }
});

// ── Vertex dragging ───────────────────────────────────────────
// partIdxOrCallback: integer = divide mode (uses divideMarkerLG), function = reshape/editShape (uses map)
function makeDraggableVertex(latlng, color, markerArray, partIdxOrCallback, clampPoly) {
    var isDivide = typeof partIdxOrCallback === 'number';
    var target   = isDivide ? divideMarkerLG : map;
    var marker = L.circleMarker(latlng, {
        radius:8, color:'#fff', fillColor:color, fillOpacity:1, weight:2.5, className:'divide-vertex'
    }).addTo(target);
    marker.on('mousedown touchstart', function(e){
        if (_vtxDragging) return;
        _vtxDragging  = marker;
        _vtxDidDrag   = false;
        _vtxDragDist  = 0;
        // During drag: update polygon shape only (no midpoint rebuild)
        _vtxOnDrag    = typeof partIdxOrCallback === 'number'
            ? function(){ updatePartPolygon(partIdxOrCallback); }
            : partIdxOrCallback;
        // After drag ends: do full rebuild including midpoints
        _vtxOnDragEnd = typeof partIdxOrCallback === 'number'
            ? function(){ rebuildPartDisplay(partIdxOrCallback); rebuildPartA_silent(); }
            : null;
        // Clamp to allowed zone — for divide parts, clamp to original boundary only
        _vtxClampPoly = typeof partIdxOrCallback === 'number'
            ? (divideOriginalLatlngs.length ? divideOriginalLatlngs : null)
            : (clampPoly !== undefined ? clampPoly : null);
        map.dragging.disable();
        L.DomEvent.stop(e);
    });
    marker.on('click', function(e){ if (_vtxDidDrag) L.DomEvent.stop(e); });
    marker.on('contextmenu', function(e){
        L.DomEvent.stop(e);
        var idx=markerArray.indexOf(marker);
        if (idx===-1||markerArray.length<=3) return;
        markerArray.splice(idx,1); target.removeLayer(marker);
        if (typeof partIdxOrCallback === 'number') {
            rebuildPartDisplay(partIdxOrCallback); rebuildPartA_silent();
        } else if (typeof partIdxOrCallback === 'function') {
            partIdxOrCallback();
        }
    });
    return marker;
}

function makeMidpointMarker(pt, color, markerArray, insertAfterIdx, onInsert) {
    var m = L.circleMarker(pt, {
        radius: 7, color: color, fillColor: '#fff',
        fillOpacity: 1, weight: 2.5, opacity: 1, className: 'divide-vertex',
        interactive: true
    }).addTo(divideMarkerLG);
    m._isMidpoint = true;
    var _fired = false;
    // Double-click to add a vertex (single click only drags existing vertices)
    m.on('dblclick', function(e) {
        L.DomEvent.stop(e);
        if (_fired || _vtxDidDrag) return;
        _fired = true;
        onInsert(m.getLatLng(), insertAfterIdx);
    });
    return m;
}

// ── Update polygon shape only (called during drag — no midpoint rebuild) ──
function updatePartPolygon(partIdx) {
    var vMarkers = dividePartVtxMarkers[partIdx];
    if (!vMarkers) return;
    var pts = vMarkers.map(function(m){ return m.getLatLng(); });
    if (dividePartLayers[partIdx]) dividePartLayers[partIdx].setLatLngs(pts);
    rebuildPartA_silent();
}
// ── Full rebuild: polygon + midpoints (called after drag ends or vertex added/removed) ──
function rebuildPartDisplay(partIdx) {
    var color    = DIVIDE_COLORS[partIdx % DIVIDE_COLORS.length];
    var vMarkers = dividePartVtxMarkers[partIdx];
    var mMarkers = dividePartMidpts[partIdx];
    if (!vMarkers) return;
    if (!mMarkers) { dividePartMidpts[partIdx] = []; mMarkers = dividePartMidpts[partIdx]; }
    var pts = vMarkers.map(function(m){ return m.getLatLng(); });

    if (dividePartLayers[partIdx]) dividePartLayers[partIdx].setLatLngs(pts);

    // Remove ALL old midpoints from map
    mMarkers.forEach(function(m){ divideMarkerLG.removeLayer(m); });
    mMarkers.length = 0;

    // Only draw midpoints for the active part
    if (divideActiveSublotIdx === partIdx) {
        pts.forEach(function(pt, i){
            var next = pts[(i+1) % pts.length];
            var mid  = L.latLng((pt.lat+next.lat)/2, (pt.lng+next.lng)/2);
            var mp   = makeMidpointMarker(mid, color, vMarkers, i, function(insertPt, afterIdx){
                // Insert new vertex
                var newM = makeDraggableVertex(insertPt, color, vMarkers, partIdx);
                vMarkers.splice(afterIdx+1, 0, newM);
                rebuildPartDisplay(partIdx);
                rebuildPartA_silent();
            });
            mMarkers.push(mp);
        });
    }

    rebuildPartA_silent();
}

// Recompute Part 1 polygon WITHOUT re-rendering the panel (preserves owner inputs)
function rebuildPartA_silent() {
    var otherParts = [];
    for (var i=1; i<divideTotalParts; i++) {
        if (dividePartVtxMarkers[i] && dividePartVtxMarkers[i].length>=3) {
            otherParts.push(dividePartVtxMarkers[i].map(function(m){ return m.getLatLng(); }));
        }
    }
    var apts = computePartA(divideOriginalLatlngs, otherParts);
    if (dividePartLayers[0]) dividePartLayers[0].setLatLngs(apts);
    dividePartMarkers[0] = apts;
    // Update area labels in-place without rebuilding the whole panel
    updateDivideAreaLabels();
}

function computePartA(originalPts, otherParts) {
    if (!otherParts.length) return originalPts.slice();
    // Sutherland-Hodgman based polygon difference: subtract each other part from the original.
    var result = originalPts.slice();
    otherParts.forEach(function(clip) {
        if (clip.length < 3) return;
        var r = polyDiff(result, clip);
        if (r && r.length >= 3) result = r;
    });
    return result.length >= 3 ? result : originalPts.slice();
}

// Polygon difference A minus B.
// Uses Sutherland-Hodgman per edge of B: for each edge of B keep parts of A that are OUTSIDE.
// Works correctly for convex B; stable approximation for concave B.
function polyDiff(subject, clip) {
    if (!subject.length || clip.length < 3) return subject.slice();

    // Quick checks
    var anyInside  = subject.some(function(p) { return pointInPolygon(p, clip); });
    var anyOutside = subject.some(function(p) { return !pointInPolygon(p, clip); });
    if (!anyInside)  return subject.slice(); // entirely outside — nothing removed
    if (!anyOutside) return [];              // entirely inside — everything removed

    var m = clip.length;
    var output = subject.slice();

    for (var j = 0; j < m; j++) {
        if (output.length < 3) break;
        var input  = output.slice();
        output     = [];
        var edgeA  = clip[j];
        var edgeB  = clip[(j + 1) % m];

        for (var i = 0; i < input.length; i++) {
            var curr = input[i];
            var prev = input[(i + input.length - 1) % input.length];

            var currOut = isOutsideEdge(curr, edgeA, edgeB, clip);
            var prevOut = isOutsideEdge(prev, edgeA, edgeB, clip);

            if (currOut) {
                if (!prevOut) {
                    // prev inside → curr outside: add entry intersection
                    var ix = segmentIntersectPt(prev, curr, edgeA, edgeB);
                    if (ix) output.push(ix);
                }
                output.push(curr);
            } else if (prevOut) {
                // prev outside → curr inside: add exit intersection
                var ix = segmentIntersectPt(prev, curr, edgeA, edgeB);
                if (ix) output.push(ix);
            }
        }
    }

    return output.length >= 3 ? output : subject.slice();
}

// Is point P on the OUTSIDE of directed edge A→B relative to the clip polygon centroid?
function isOutsideEdge(p, a, b, clip) {
    var cross = (b.lat - a.lat) * (p.lng - a.lng) - (b.lng - a.lng) * (p.lat - a.lat);
    var cLat  = clip.reduce(function(s,v){return s+v.lat;},0) / clip.length;
    var cLng  = clip.reduce(function(s,v){return s+v.lng;},0) / clip.length;
    var centCross = (b.lat - a.lat) * (cLng - a.lng) - (b.lng - a.lng) * (cLat - a.lat);
    return (cross >= 0) !== (centCross >= 0);
}

// Segment intersection point (or null)
function segmentIntersectPt(p1, p2, p3, p4) {
    var d1lat = p2.lat - p1.lat, d1lng = p2.lng - p1.lng;
    var d2lat = p4.lat - p3.lat, d2lng = p4.lng - p3.lng;
    var denom = d1lat * d2lng - d1lng * d2lat;
    if (Math.abs(denom) < 1e-12) return null;
    var t = ((p3.lat - p1.lat) * d2lng - (p3.lng - p1.lng) * d2lat) / denom;
    var u = ((p3.lat - p1.lat) * d1lng - (p3.lng - p1.lng) * d1lat) / denom;
    if (t >= -1e-9 && t <= 1+1e-9 && u >= -1e-9 && u <= 1+1e-9) {
        return L.latLng(p1.lat + t * d1lat, p1.lng + t * d1lng);
    }
    return null;
}

// Update only the area text spans without rebuilding the whole panel
function updateDivideAreaLabels() {
    for (var i=0; i<divideTotalParts; i++) {
        var el = document.getElementById('divide-area-label-'+i);
        if (!el) continue;
        var pts;
        if (i===0) {
            pts = dividePartMarkers[0] || divideOriginalLatlngs;
        } else {
            pts = (dividePartVtxMarkers[i]||[]).map(function(m){ return m.getLatLng(); });
        }
        var area = pts.length>=3 ? polygonAreaSqm(pts) : 0;
        el.textContent = area>0 ? Math.round(area).toLocaleString()+' sqm · '+(area/10000).toFixed(4)+' ha' : '—';
    }
}

function updateDivideAreas() { updateDivideAreaLabels(); }

// ── Select a part to edit ─────────────────────────────────────
function selectDividePart(partIdx) {
    if (partIdx===0) return;
    var prev = divideActiveSublotIdx;
    divideActiveSublotIdx = partIdx;

    // Update polygon styles
    for (var i=0; i<divideTotalParts; i++) {
        if (!dividePartLayers[i]) continue;
        var c=DIVIDE_COLORS[i%DIVIDE_COLORS.length], isActive=(i===partIdx);
        dividePartLayers[i].setStyle({ color:c, weight:isActive?2.5:1.5, fillOpacity:isActive?0.35:0.15, dashArray:i===0?'4,3':null });
    }

    // Hide handles on previously active part, store its current positions
    if (prev!==null && prev!==partIdx && prev>0) {
        var prevMarkers = dividePartVtxMarkers[prev] || [];
        // Save current positions back to dividePartMarkers
        dividePartMarkers[prev] = prevMarkers.map(function(m){ return m.getLatLng(); });
        prevMarkers.forEach(function(m){ map.removeLayer(m); });
        (dividePartMidpts[prev]||[]).forEach(function(m){ map.removeLayer(m); });
        dividePartVtxMarkers[prev] = [];
        dividePartMidpts[prev]     = [];
    }

    // Build handles for newly active part
    var arr = [], color = DIVIDE_COLORS[partIdx%DIVIDE_COLORS.length];
    var pts  = dividePartMarkers[partIdx] || [];
    // If this part hasn't been edited yet (still has the raw slice vertices from splitIntoN),
    // convert it to exactly 4 movable corner vertices for immediate usability
    if (pts.length > 4 || pts.length < 3) {
        pts = getInitialFourVertices(pts, divideOriginalLatlngs);
        dividePartMarkers[partIdx] = pts;
    }
    pts.forEach(function(pt){
        var m = makeDraggableVertex(pt, color, arr, partIdx);
        arr.push(m);
    });
    dividePartVtxMarkers[partIdx] = arr;
    dividePartMidpts[partIdx]     = [];
    rebuildPartDisplay(partIdx);

    // Update Edit button labels without full panel rebuild
    for (var j=1; j<divideTotalParts; j++) {
        var btn = document.getElementById('divide-edit-btn-'+j);
        if (!btn) continue;
        var c2 = DIVIDE_COLORS[j%DIVIDE_COLORS.length];
        if (j===partIdx) {
            btn.textContent='✏ Editing'; btn.style.background=c2; btn.style.color='white'; btn.style.borderColor=c2;
        } else {
            btn.textContent='✏ Edit'; btn.style.background='#f5f5f5'; btn.style.color='#555'; btn.style.borderColor='#ddd';
        }
    }
}

// ── Render the divide panel (called once, then only labels update) ──
function renderDividePanel(lotId) {
    var sub = document.getElementById('lot-subpanel-'+lotId);
    if (!sub) return;

    var originalOwner = (((currentLotSurvey?currentLotSurvey.lots||[]:[]).find(function(l){return l.id===lotId;})||{}).owner_name||'');

    var partsHtml = '';
    for (var i=0; i<divideTotalParts; i++) {
        var c     = DIVIDE_COLORS[i%DIVIDE_COLORS.length];
        var label = 'Plot '+DIVIDE_LABELS[i];
        var isA   = (i===0);
        var isActive = (divideActiveSublotIdx===i);

        var editBtnHtml = isA
            ? '<span style="font-size:10px;color:#aaa;font-style:italic">auto-fills</span>'
            : '<button id="divide-edit-btn-'+i+'" onclick="selectDividePart('+i+')" style="font-size:10.5px;padding:3px 9px;background:'+(isActive?c:'#f5f5f5')+';color:'+(isActive?'white':'#555')+';border:1px solid '+(isActive?c:'#ddd')+';border-radius:5px;cursor:pointer">'+(isActive?'✏ Editing':'✏ Edit')+'</button>';

        partsHtml +=
            '<div style="padding:8px 10px;border:1.5px solid '+c+';border-radius:8px;background:white;margin-bottom:6px">' +
            '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:3px">' +
            '<span style="font-size:12px;font-weight:700;color:'+c+'">'+label+'</span>' +
            editBtnHtml +
            '</div>' +
            '<div id="divide-area-label-'+i+'" style="font-size:10.5px;color:#888;margin-bottom:4px">—</div>' +
            '<input type="text" id="divide-owner-'+i+'" class="form-input" placeholder="Owner name for '+label+'" style="font-size:11.5px"'+(isA?' value="'+originalOwner.replace(/"/g,'&quot;')+'"':'')+'>'+
            '</div>';
    }

    sub.innerHTML =
        '<div class="divide-panel">' +
        '<div class="divide-panel-title"><i class="fas fa-cut" style="margin-right:6px"></i>Dividing into '+divideTotalParts+' Plots</div>' +
        '<div style="font-size:11px;color:#555;background:#f5f5f5;border-radius:7px;padding:7px 10px;margin-bottom:10px;line-height:1.6">' +
        '<span style="color:#1a2744;font-weight:700">● Filled circle</span> = corner — <strong>drag</strong> to reshape<br>' +
        '<span style="color:#1a2744;font-weight:700">○ Hollow circle</span> = midpoint — <strong>double-click</strong> to add corner here<br>' +
        '<span style="color:#555">Right-click a corner to remove it (min 3)</span>' +
        '</div>' +
        '<div style="margin-bottom:10px">'+partsHtml+'</div>' +
        '<div style="font-size:10.5px;color:#e53935;margin-bottom:8px"><i class="fas fa-exclamation-triangle" style="margin-right:3px"></i>Plot 1 auto-fills unclaimed area. Plots stay inside the original boundary.</div>' +
        '<div style="display:flex;gap:8px">' +
        '<button onclick="cancelInlineDivide('+lotId+')" style="flex:1;padding:7px;background:#f5f5f5;color:#555;border:none;border-radius:7px;cursor:pointer;font-size:12px">Cancel</button>' +
        '<button onclick="saveInlineDivide('+lotId+')" style="flex:1;padding:7px;background:#1a3d1a;color:white;border:none;border-radius:7px;cursor:pointer;font-size:12px;font-weight:700"><i class="fas fa-save" style="margin-right:5px"></i>Save Division</button>' +
        '</div></div>';

    updateDivideAreaLabels();
}

// updateDividePanel kept as alias — only updates labels now, never rebuilds HTML
function updateDividePanel() { updateDivideAreaLabels(); }

// ── Entry point ───────────────────────────────────────────────
function startInlineDivide(lotId) {
    var survey = currentLotSurvey;
    var lot    = (survey?survey.lots||[]:[]).find(function(l){ return l.id===lotId; });
    if (!lot) return;
    divideCurrentLotId = lotId;

    // ── Fetch fresh lot data from server to avoid stale polygon cache ──
    // This guarantees we always divide within the CURRENT saved polygon,
    // not an outdated version from a previous loadSurveys call.
    apiFetch('/api/lots/' + lotId + '/polygon', 'GET').then(function(res) {
        var freshPolygons = res.polygons || [];
        if (!freshPolygons.length || freshPolygons[0].length < 3) {
            var sub0 = document.getElementById('lot-subpanel-'+lotId);
            if (sub0) sub0.innerHTML = '<div style="padding:10px 12px;background:#fff3e0;border:1.5px solid #ffcc80;border-radius:8px;font-size:12px;color:#e65100"><i class="fas fa-exclamation-triangle" style="margin-right:6px"></i>This lot has no drawn polygon. Only lots drawn on the map can be divided.</div>';
            divideCurrentLotId=null;
            return;
        }

        divideOriginalLatlngs = freshPolygons[0].map(function(c){
            return Array.isArray(c)?L.latLng(c[0],c[1]):L.latLng(c.lat,c.lng);
        });

        // Get existing children to show as blocked zones on the map
        var existingChildren = (survey.lots||[]).filter(function(l){
            return l.parent_lot_id === lotId && !l.is_divided;
        });

        var sub     = document.getElementById('lot-subpanel-'+lotId);
        var inputId = 'divide-count-input-'+lotId;
        var errorId = 'divide-count-error-'+lotId;

        var alreadyDividedNotice = '';
        if (lot.is_divided && existingChildren.length > 0) {
            alreadyDividedNotice = '<div style="padding:7px 10px;background:#fff3e0;border:1px solid #ffcc80;border-radius:7px;font-size:11.5px;color:#e65100;margin-bottom:10px">' +
                '<i class="fas fa-info-circle" style="margin-right:5px"></i>' +
                'This lot was already divided into <strong>' + existingChildren.length + ' sub-lot' + (existingChildren.length>1?'s':'') + '</strong>. ' +
                'The orange dashed boundary shows the available remaining area only.' +
                '</div>';
        } else if (lot.parent_lot_id) {
            alreadyDividedNotice = '<div style="padding:7px 10px;background:#f3e5f5;border:1px solid #ce93d8;border-radius:7px;font-size:11.5px;color:#7b1fa2;margin-bottom:10px">' +
                '<i class="fas fa-info-circle" style="margin-right:5px"></i>' +
                'Sub-lot — division is limited to its current boundary (<strong>' + Math.round(res.area||0).toLocaleString() + ' sqm</strong>).' +
                '</div>';
        }

        sub.innerHTML =
            '<div class="divide-panel">'+
            '<div class="divide-panel-title"><i class="fas fa-cut" style="margin-right:6px"></i>Divide Plot</div>'+
            alreadyDividedNotice +
            '<p style="font-size:12px;color:#555;margin-bottom:12px">How many parts do you want to divide this lot into?</p>'+
            '<div style="display:flex;align-items:center;gap:10px;margin-bottom:6px">'+
            '<label style="font-size:12px;font-weight:600;color:#333;white-space:nowrap">Number of parts:</label>'+
            '<input type="number" id="'+inputId+'" min="2" max="10" value="2" style="width:70px;padding:7px 10px;border:2px solid #1a2744;border-radius:8px;font-size:16px;font-weight:700;text-align:center;color:#1a2744;outline:none">'+
            '</div>'+
            '<div id="'+errorId+'" style="font-size:11.5px;color:#e53935;margin-bottom:8px;display:none"><i class="fas fa-exclamation-circle" style="margin-right:4px"></i>Enter a number between 2 and 10.</div>'+
            '<div style="display:flex;gap:8px;margin-top:10px">'+
            '<button onclick="cancelInlineDivide('+lotId+')" style="flex:1;padding:8px;background:#f5f5f5;color:#555;border:none;border-radius:7px;cursor:pointer;font-size:12px">Cancel</button>'+
            '<button onclick="confirmDivideCount('+lotId+')" style="flex:1;padding:8px;background:#1a2744;color:white;border:none;border-radius:7px;cursor:pointer;font-size:12px;font-weight:700"><i class="fas fa-cut" style="margin-right:5px"></i>Start Dividing</button>'+
            '</div></div>';

        setTimeout(function(){ var inp=document.getElementById(inputId); if(inp){inp.focus();inp.select();} },50);

    }).catch(function(e) {
        // Fallback: use cached polygon if fetch fails
        var polygons = [];
        if (Array.isArray(lot.polygons)) polygons = lot.polygons;
        else { try { polygons=JSON.parse(lot.polygons||'[]'); } catch(err){} }
        if (!polygons.length || polygons[0].length<3) {
            divideCurrentLotId=null;
            showAlert('error', 'Could not load lot polygon. Try refreshing.');
            return;
        }
        divideOriginalLatlngs = polygons[0].map(function(c){
            return Array.isArray(c)?L.latLng(c[0],c[1]):L.latLng(c.lat,c.lng);
        });
        // Show count input (simplified fallback)
        var sub = document.getElementById('lot-subpanel-'+lotId);
        var inputId = 'divide-count-input-'+lotId;
        sub.innerHTML = '<div class="divide-panel"><div class="divide-panel-title"><i class="fas fa-cut" style="margin-right:6px"></i>Divide Plot</div><div style="display:flex;align-items:center;gap:10px;margin-bottom:6px"><label style="font-size:12px;font-weight:600;color:#333">Number of parts:</label><input type="number" id="'+inputId+'" min="2" max="10" value="2" style="width:70px;padding:7px 10px;border:2px solid #1a2744;border-radius:8px;font-size:16px;font-weight:700;text-align:center;color:#1a2744;outline:none"></div><div style="display:flex;gap:8px;margin-top:10px"><button onclick="cancelInlineDivide('+lotId+')" style="flex:1;padding:8px;background:#f5f5f5;color:#555;border:none;border-radius:7px;cursor:pointer;font-size:12px">Cancel</button><button onclick="confirmDivideCount('+lotId+')" style="flex:1;padding:8px;background:#1a2744;color:white;border:none;border-radius:7px;cursor:pointer;font-size:12px;font-weight:700">Start Dividing</button></div></div>';
        setTimeout(function(){ var inp=document.getElementById(inputId); if(inp){inp.focus();inp.select();} },50);
    });
}

function confirmDivideCount(lotId) {
    var inp=document.getElementById('divide-count-input-'+lotId);
    var errEl=document.getElementById('divide-count-error-'+lotId);
    var count=inp?parseInt(inp.value):NaN;
    if (isNaN(count)||count<2||count>10) { if(errEl)errEl.style.display='block'; if(inp)inp.focus(); return; }
    if (errEl) errEl.style.display='none';
    startDivideWithCount(lotId, count);
}

// Generate exactly 4 corner vertices from a polygon slice, clamped to the original boundary.
// Returns the 4 corners of the slice's bounding box, each projected onto the nearest
// point inside the original boundary.
function getInitialFourVertices(slicePts, originalPts) {
    if (!slicePts || slicePts.length < 3) {
        // Fallback: use 4 corners of original bounding box
        slicePts = originalPts;
    }
    var bb = polyBounds(slicePts);
    var latPad = (bb.maxLat - bb.minLat) * 0.05;
    var lngPad = (bb.maxLng - bb.minLng) * 0.05;
    // 4 corners: TL, TR, BR, BL
    var candidates = [
        L.latLng(bb.maxLat - latPad, bb.minLng + lngPad),
        L.latLng(bb.maxLat - latPad, bb.maxLng - lngPad),
        L.latLng(bb.minLat + latPad, bb.maxLng - lngPad),
        L.latLng(bb.minLat + latPad, bb.minLng + lngPad),
    ];
    // Clamp each corner to stay inside the original polygon boundary
    return candidates.map(function(pt) {
        return clampToPolygon(pt, originalPts);
    });
}

// ── Divide by cut lines ───────────────────────────────────────
// The plot is split into N strips by N-1 straight cut lines across it, so the parts never
// overlap and always add up to the whole plot. Drag a cut handle on the map, or type a plot's
// area, to change the sizes. Plot 1 keeps this lot (and its files); Plots 2..N become new sub-lots.
var divideAxis       = 'lng';   // 'lng' = cut lines run north–south (plots side by side), 'lat' = east–west (stacked)
var divideCuts       = [];      // N-1 cut positions along the axis, increasing
var divideParts      = [];      // LatLng[] for each plot, in plot order
var divideCutLines   = [];
var divideCutHandles = [];
var divideWholeArea  = 0;

function dvAxis(p) { return divideAxis === 'lng' ? p.lng : p.lat; }
function dvSlice(pts, cut) {
    var low = [], high = [], n = pts.length;
    for (var i = 0; i < n; i++) {
        var a = pts[i], b = pts[(i + 1) % n], av = dvAxis(a), bv = dvAxis(b);
        var aLow = av <= cut, bLow = bv <= cut;
        (aLow ? low : high).push(L.latLng(a.lat, a.lng));
        if (aLow !== bLow) {
            var t = (cut - av) / (bv - av);
            var ip = L.latLng(a.lat + t * (b.lat - a.lat), a.lng + t * (b.lng - a.lng));
            low.push(ip); high.push(L.latLng(ip.lat, ip.lng));
        }
    }
    return [low.length >= 3 ? low : [], high.length >= 3 ? high : []];
}
function dvRange(pts) { var v = pts.map(dvAxis); return [Math.min.apply(null, v), Math.max.apply(null, v)]; }
// Cut position that leaves `area` sqm on the low side of the whole plot
function dvCutForArea(area) {
    var r = dvRange(divideOriginalLatlngs), lo = r[0], hi = r[1];
    for (var i = 0; i < 50; i++) {
        var mid = (lo + hi) / 2, s = dvSlice(divideOriginalLatlngs, mid)[0];
        if ((s.length ? polygonAreaSqm(s) : 0) < area) lo = mid; else hi = mid;
    }
    return (lo + hi) / 2;
}
function dvBuildParts() {
    var parts = [], rest = divideOriginalLatlngs.slice();
    divideCuts.forEach(function (cut) { var s = dvSlice(rest, cut); parts.push(s[0]); rest = s[1]; });
    parts.push(rest);
    divideParts = parts;
}
function dvSetEqual() {
    var n = divideTotalParts;
    divideCuts = [];
    for (var k = 1; k < n; k++) divideCuts.push(dvCutForArea(divideWholeArea * k / n));
}
// Where a cut line crosses the plot: [start, end] of the line, used to draw it and place its handle
function dvCutSegment(cut) {
    var xs = [], pts = divideOriginalLatlngs, n = pts.length;
    for (var i = 0; i < n; i++) {
        var a = pts[i], b = pts[(i + 1) % n], av = dvAxis(a), bv = dvAxis(b);
        if ((av <= cut) !== (bv <= cut)) {
            var t = (cut - av) / (bv - av);
            xs.push(L.latLng(a.lat + t * (b.lat - a.lat), a.lng + t * (b.lng - a.lng)));
        }
    }
    if (xs.length < 2) return null;
    var other = function (p) { return divideAxis === 'lng' ? p.lat : p.lng; };
    xs.sort(function (p, q) { return other(p) - other(q); });
    return [xs[0], xs[xs.length - 1]];
}

function dvDraw() {
    dvBuildParts();
    dividePartLayers.forEach(function (l) { if (l) map.removeLayer(l); });
    dividePartLayers = divideParts.map(function (pts, i) {
        var col = DIVIDE_COLORS[i % DIVIDE_COLORS.length];
        if (pts.length < 3) return null;
        var layer = L.polygon(pts, { color: col, weight: 2, fillColor: col, fillOpacity: 0.28, interactive: false }).addTo(map);
        layer.bindTooltip('Plot ' + (i + 1), { permanent: true, direction: 'center', className: 'divide-part-label' });
        return layer;
    });
    divideCutLines.forEach(function (l) { divideMarkerLG.removeLayer(l); });
    divideCutLines = divideCuts.map(function (cut) {
        var seg = dvCutSegment(cut);
        return seg ? L.polyline(seg, { color: '#ffffff', weight: 3, dashArray: '6,5' }).addTo(divideMarkerLG) : null;
    }).filter(Boolean);
    divideCutHandles.forEach(function (h, k) {
        var seg = dvCutSegment(divideCuts[k]);
        if (seg && !h._dragging) h.setLatLng(L.latLng((seg[0].lat + seg[1].lat) / 2, (seg[0].lng + seg[1].lng) / 2));
    });
    dvUpdatePanel();
}

function dvMakeHandles() {
    divideCutHandles.forEach(function (h) { divideMarkerLG.removeLayer(h); });
    divideCutHandles = divideCuts.map(function (cut, k) {
        var seg = dvCutSegment(cut) || [divideOriginalLatlngs[0], divideOriginalLatlngs[0]];
        var icon = L.divIcon({ className: '', iconSize: [26, 26], iconAnchor: [13, 13],
            html: '<div title="Drag to move this cut" style="width:26px;height:26px;border-radius:50%;background:#1a2744;border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.4);color:#fff;font-size:12px;display:flex;align-items:center;justify-content:center;cursor:grab">'
                + (divideAxis === 'lng' ? '&#8596;' : '&#8597;') + '</div>' });
        var h = L.marker(L.latLng((seg[0].lat + seg[1].lat) / 2, (seg[0].lng + seg[1].lng) / 2), { icon: icon, draggable: true, zIndexOffset: 1000 }).addTo(divideMarkerLG);
        h.on('dragstart', function () { h._dragging = true; });
        h.on('drag', function () {
            var r = dvRange(divideOriginalLatlngs), eps = (r[1] - r[0]) * 0.01;
            var lo = k > 0 ? divideCuts[k - 1] + eps : r[0] + eps;
            var hi = k < divideCuts.length - 1 ? divideCuts[k + 1] - eps : r[1] - eps;
            divideCuts[k] = Math.min(hi, Math.max(lo, dvAxis(h.getLatLng())));
            dvDraw();
        });
        h.on('dragend', function () { h._dragging = false; dvDraw(); });
        return h;
    });
}

function dvPanelHtml(lotId) {
    var lot = ((currentLotSurvey ? currentLotSurvey.lots || [] : []).find(function (l) { return l.id === lotId; }) || {});
    var rows = '';
    for (var i = 0; i < divideTotalParts; i++) {
        var col = DIVIDE_COLORS[i % DIVIDE_COLORS.length];
        rows += '<div style="display:grid;grid-template-columns:48px 1fr 78px;gap:6px;align-items:center;padding:6px 8px;border:1.5px solid ' + col + ';border-radius:8px;background:#fff;margin-bottom:5px">'
            + '<span style="font-size:12px;font-weight:800;color:' + col + '">Plot ' + (i + 1) + '</span>'
            + '<input type="text" id="divide-owner-' + i + '" class="form-input" placeholder="Owner name" style="font-size:11.5px;padding:5px 7px"' + (i === 0 ? ' value="' + escHtml(lot.owner_name || '') + '"' : '') + '>'
            + (i === 0
                ? '<span id="divide-area-' + i + '" title="Plot 1 takes whatever is left" style="font-size:11.5px;color:#555;text-align:right">—</span>'
                : '<input type="number" id="divide-area-' + i + '" min="1" step="any" class="form-input" title="Area in sqm" style="font-size:11.5px;padding:5px 7px;text-align:right" onchange="dvAreaTyped(' + i + ')">')
            + '</div>';
    }
    var seg = function (axis, label, icon) {
        var on = divideAxis === axis;
        return '<button type="button" onclick="dvSetAxis(\'' + axis + '\')" style="flex:1;padding:6px;border:1.5px solid #1a2744;border-radius:6px;font-size:11.5px;font-weight:700;cursor:pointer;background:' + (on ? '#1a2744' : '#fff') + ';color:' + (on ? '#fff' : '#1a2744') + '"><i class="fas ' + icon + '"></i> ' + label + '</button>';
    };
    return '<div class="divide-panel">'
        + '<div class="divide-panel-title"><i class="fas fa-cut" style="margin-right:6px"></i>Dividing into ' + divideTotalParts + ' plots</div>'
        + '<div style="font-size:11px;color:#555;background:#f5f5f5;border-radius:7px;padding:7px 10px;margin-bottom:8px;line-height:1.55">'
        + 'Drag a <b>&#8596; cut handle</b> on the map, or type an area (sqm), to size the plots. Plot 1 takes what is left and keeps this lot\'s files.</div>'
        + '<div style="display:flex;gap:6px;margin-bottom:8px">' + seg('lng', 'Side by side', 'fa-grip-lines-vertical') + seg('lat', 'Stacked', 'fa-grip-lines') + '</div>'
        + '<div style="display:grid;grid-template-columns:48px 1fr 78px;gap:6px;font-size:10px;color:#999;font-weight:700;text-transform:uppercase;padding:0 8px 3px"><span></span><span>Owner</span><span style="text-align:right">Area (sqm)</span></div>'
        + rows
        + '<div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;color:#666;margin:6px 2px 8px"><span id="divide-total">—</span>'
        + '<button type="button" onclick="dvEqual()" style="font-size:11px;padding:3px 9px;border:1px solid #ddd;background:#f5f5f5;border-radius:5px;cursor:pointer">Equal sizes</button></div>'
        + '<div id="divide-error" style="display:none;font-size:11.5px;color:#c62828;background:#ffebee;border-radius:6px;padding:6px 8px;margin-bottom:8px"></div>'
        + '<div style="display:flex;gap:8px">'
        + '<button onclick="cancelInlineDivide(' + lotId + ')" style="flex:1;padding:7px;background:#f5f5f5;color:#555;border:none;border-radius:7px;cursor:pointer;font-size:12px">Cancel</button>'
        + '<button id="divide-save-btn" onclick="saveInlineDivide(' + lotId + ')" style="flex:1;padding:7px;background:#1a3d1a;color:white;border:none;border-radius:7px;cursor:pointer;font-size:12px;font-weight:700"><i class="fas fa-save" style="margin-right:5px"></i>Save Division</button>'
        + '</div></div>';
}

function dvUpdatePanel() {
    var total = 0;
    divideParts.forEach(function (pts, i) {
        var a = pts.length >= 3 ? polygonAreaSqm(pts) : 0;
        total += a;
        var el = document.getElementById('divide-area-' + i);
        if (!el) return;
        if (i === 0) el.textContent = Math.round(a).toLocaleString() + ' (rest)';
        else if (document.activeElement !== el) el.value = Math.round(a);
    });
    var t = document.getElementById('divide-total');
    if (t) t.textContent = 'Total ' + Math.round(total).toLocaleString() + ' of ' + Math.round(divideWholeArea).toLocaleString() + ' sqm';
}

function dvError(msg) {
    var e = document.getElementById('divide-error');
    if (e) { e.textContent = msg || ''; e.style.display = msg ? 'block' : 'none'; }
}

// A plot's area was typed: move the cuts so Plots 2..N get the typed sizes and Plot 1 the rest
function dvAreaTyped(idx) {
    var areas = [];
    for (var i = 1; i < divideTotalParts; i++) {
        var v = parseFloat((document.getElementById('divide-area-' + i) || {}).value);
        if (isNaN(v) || v <= 0) { dvError('Enter an area above 0 for Plot ' + (i + 1) + '.'); return; }
        areas.push(v);
    }
    var others = areas.reduce(function (s, v) { return s + v; }, 0);
    var rest = divideWholeArea - others;
    if (rest < 1) { dvError('Plots 2 – ' + divideTotalParts + ' add up to ' + Math.round(others).toLocaleString() + ' sqm, which leaves nothing for Plot 1 (the land is ' + Math.round(divideWholeArea).toLocaleString() + ' sqm).'); return; }
    dvError('');
    var cum = rest;
    divideCuts = [];
    for (var k = 0; k < areas.length; k++) { divideCuts.push(dvCutForArea(cum)); cum += areas[k]; }
    dvDraw();
}

function dvEqual() { dvError(''); dvSetEqual(); dvMakeHandles(); dvDraw(); }
function dvSetAxis(axis) {
    if (axis === divideAxis) return;
    divideAxis = axis;
    var sub = document.getElementById('lot-subpanel-' + divideCurrentLotId);
    var owners = [];
    for (var i = 0; i < divideTotalParts; i++) owners.push((document.getElementById('divide-owner-' + i) || {}).value || '');
    if (sub) sub.innerHTML = dvPanelHtml(divideCurrentLotId);
    owners.forEach(function (o, i) { var el = document.getElementById('divide-owner-' + i); if (el) el.value = o; });
    dvEqual();
}

function startDivideWithCount(lotId, count) {
    divideTotalParts      = count;
    divideActiveSublotIdx = null;
    cleanupDivideLayers();
    setDivideMode(true);

    divideBoundaryLayer = L.polygon(divideOriginalLatlngs, { color: '#ff9800', weight: 2.5, fill: false, dashArray: '6,4' }).addTo(map);
    try { map.fitBounds(L.polygon(divideOriginalLatlngs).getBounds(), { padding: [50, 50] }); } catch (e) {}

    // Sub-lots already divided off this lot are shown as claimed land
    var survey = currentLotSurvey;
    (survey ? (survey.lots || []) : []).filter(function (l) { return l.parent_lot_id === divideCurrentLotId && !l.is_divided; }).forEach(function (child) {
        var cp = Array.isArray(child.polygons) ? child.polygons : [];
        try { if (!cp.length) cp = JSON.parse(child.polygons || '[]'); } catch (e) {}
        if (cp.length && cp[0].length >= 3) {
            var pts = cp[0].map(function (c) { return Array.isArray(c) ? L.latLng(c[0], c[1]) : L.latLng(c.lat, c.lng); });
            L.polygon(pts, { color: '#e53935', fillColor: '#e53935', fillOpacity: 0.25, weight: 2, dashArray: '4,3', interactive: false }).addTo(divideMarkerLG)
                .bindTooltip('Already divided off: Lot ' + child.lot_number, { sticky: true });
        }
    });

    // Cut across the plot's longer side
    var bb = polyBounds(divideOriginalLatlngs);
    var midLat = (bb.minLat + bb.maxLat) / 2;
    var widthM  = (bb.maxLng - bb.minLng) * 111320 * Math.cos(midLat * Math.PI / 180);
    var heightM = (bb.maxLat - bb.minLat) * 110540;
    divideAxis = widthM >= heightM ? 'lng' : 'lat';
    divideWholeArea = polygonAreaSqm(divideOriginalLatlngs);

    var sub = document.getElementById('lot-subpanel-' + lotId);
    if (sub) sub.innerHTML = dvPanelHtml(lotId);
    dvSetEqual();
    dvMakeHandles();
    dvDraw();
}

function cleanupDivideLayers() {
    if (divideBoundaryLayer) { map.removeLayer(divideBoundaryLayer); divideBoundaryLayer = null; }
    dividePartLayers.forEach(function (l) { if (l) map.removeLayer(l); });
    divideMarkerLG.clearLayers();
    dividePartLayers = []; dividePartMarkers = []; dividePartVtxMarkers = []; dividePartMidpts = [];
    divideEditMarkers = []; divideCutLines = []; divideCutHandles = []; divideParts = []; divideCuts = [];
}

function cancelInlineDivide(lotId) {
    setDivideMode(false);
    cleanupDivideLayers();
    divideActiveSublotIdx = null;
    divideOriginalLatlngs = [];
    var id = lotId || divideCurrentLotId;
    var sub = document.getElementById('lot-subpanel-' + id);
    if (sub) sub.innerHTML = '';
    divideCurrentLotId = null;
}

async function saveInlineDivide(lotId) {
    dvError('');
    var parts = [];
    for (var i = 0; i < divideTotalParts; i++) {
        var inp = document.getElementById('divide-owner-' + i);
        var owner = inp ? inp.value.trim() : '';
        if (!owner) { dvError('Enter an owner name for Plot ' + (i + 1) + '.'); if (inp) inp.focus(); return; }
        var pts = divideParts[i] || [];
        var area = pts.length >= 3 ? polygonAreaSqm(pts) : 0;
        if (pts.length < 3 || area < 1) { dvError('Plot ' + (i + 1) + ' has no area. Move the cut lines or type the areas again.'); return; }
        parts.push({ owner: owner, polygon: pts.map(function (p) { return [p.lat, p.lng]; }), area: Math.round(area * 100) / 100 });
    }
    var btn = document.getElementById('divide-save-btn');
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…'; }
    try {
        var res = await apiFetch('/api/lots/' + lotId + '/divide', 'POST', { parts: parts });
        if (res.success) {
            cancelInlineDivide(lotId);
            await loadSurveys();
            var survey = allSurveys.find(function (s) { return (s.lots || []).some(function (l) { return l.id === lotId; }); });
            if (survey) { showSurveyDetail(survey); switchTab('surveys'); }
            showAlert('success', 'Plot divided into ' + parts.length + ' plots.');
            return;
        }
        dvError(res.message || 'Could not save the division.');
    } catch (e) {
        dvError(e.message);
    }
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-save" style="margin-right:5px"></i>Save Division'; }
}

function confirmInlineDivide(lotId) { /* no-op */ }

// Keep old names as no-ops so nothing crashes if called somewhere
function openEditModal(lotId, lotNum, ownerName, notes) { selectLotDetail(lotId, currentLotSurvey?.id); }
function closeEditModal() { if (currentLotId) closeLotDetail(currentLotId); }

// ── Load & render all surveys ─────────────────────────────────
async function loadSurveys() {
    try {
        const res = await apiFetch('/api/surveys', 'GET');
        allSurveys = LR_MODE === 'record' ? res.filter(s => s.id === RECORD_ID) : res;
        Object.values(surveyLayers).forEach(s => {
            Object.values(s.lots).forEach(ls => ls.forEach(l => map.removeLayer(l)));
            if (s.boundary) map.removeLayer(s.boundary);
        });
        surveyLayers = {};
        allSurveys.forEach(s => renderSurveyOnMap(s));
        if (LR_MODE !== 'record') renderSurveyList(allSurveys);
        renderStats(allSurveys);
        if (LR_MODE === 'record') {
            const rec = allSurveys[0];
            if (!rec) { document.getElementById('surveyList').innerHTML = '<div style="padding:26px;text-align:center;color:#c62828">This land record no longer exists. <a href="/land-records">Back to the list</a></div>'; return; }
            if (!(currentLotId && currentLotSurvey)) {
                const fit = !window._recordFitted; window._recordFitted = true;
            // Keep the page title in step with edits
            const t = document.getElementById('recTitle'), st = document.getElementById('recSub');
            if (t) t.textContent = rec.lsn;
            if (st) st.textContent = rec.original_owner + (rec.municipality ? ' · ' + rec.municipality : '');
            document.title = rec.lsn + ' — Land Records';
                if (fit && surveyLayers[rec.id]?.boundary) map.fitBounds(surveyLayers[rec.id].boundary.getBounds(), { padding: [40, 40] });
                showSurveyDetail(rec, RECORD_LOT && fit ? RECORD_LOT : null);
                if (RECORD_LOT && fit) setTimeout(() => selectLotDetail(RECORD_LOT, rec.id), 120);
            }
        }
        // Restore selected lot detail if one was open before reload
        if (currentLotId && currentLotSurvey) {
            const restoredSurvey = allSurveys.find(s => s.id === currentLotSurvey.id);
            if (restoredSurvey) {
                const restoredLotId = currentLotId;
                currentLotId = null; // reset so selectLotDetail doesn't toggle off
                currentLotSurvey = null;
                setTimeout(function() {
                    showSurveyDetail(restoredSurvey, restoredLotId);
                    selectLotDetail(restoredLotId, restoredSurvey.id);
                }, 50);
            }
        }
    } catch(e) { console.error('Load surveys failed:', e.message); }
}

function renderSurveyList(surveys) {
    const c = document.getElementById('surveyList');
    if (!surveys.length) { c.innerHTML = '<div style="text-align:center;color:#aaa;padding:26px;font-size:12.5px">No surveys yet. Use the LDC tab to add one.</div>'; return; }
    c.innerHTML = surveys.map(s => `
        <div class="lsn-item" onclick="selectSurvey(${s.id})" id="lsn-item-${s.id}">
            <div class="lsn-item-title">${s.lsn}</div>
            <div class="lsn-item-sub">${s.original_owner}</div>
            <div class="lsn-item-badges">
                <span class="badge">${s.lot_count} lots</span>
                <span class="badge">${Number(s.total_area).toLocaleString()} sqm</span>
                <span class="badge">${(s.total_area/10000).toFixed(3)} ha</span>
            </div>
        </div>`).join('');
}

function filterSurveys(q) {
    const filtered = allSurveys.filter(s =>
        s.lsn.toLowerCase().includes(q.toLowerCase()) ||
        s.original_owner.toLowerCase().includes(q.toLowerCase()) ||
        (s.municipality || '').toLowerCase().includes(q.toLowerCase()) ||
        (s.lots||[]).some(l => l.owner_name.toLowerCase().includes(q.toLowerCase())) ||
        // Also match if a pinned barangay name in the same municipality matches
        cachedDbPins.some(p =>
            p.name.toLowerCase().includes(q.toLowerCase()) &&
            (!s.municipality || p.municipality === s.municipality)
        )
    );
    renderSurveyList(filtered);

    // Also highlight/dim map markers based on filter
    if (q.trim()) {
        const matchIds = new Set(filtered.map(s => s.id));
        Object.entries(surveyLayers).forEach(([id, layers]) => {
            const matched = matchIds.has(parseInt(id));
            const opacity = matched ? 0.3 : 0.05;
            const weight  = matched ? 1.5 : 0.5;
            layers.lots && Object.values(layers.lots).forEach(ll =>
                ll.forEach && ll.forEach(l => {
                    if (l.setStyle) l.setStyle({ fillOpacity: opacity, weight });
                })
            );
            if (layers.boundary) layers.boundary.setStyle({ opacity: matched ? 0.7 : 0.1 });
        });
    } else {
        // Reset all to normal
        Object.values(surveyLayers).forEach(layers => {
            layers.lots && Object.values(layers.lots).forEach(ll =>
                ll.forEach && ll.forEach(l => {
                    if (l.setStyle) l.setStyle({ fillOpacity: 0.3, weight: 1.5 });
                })
            );
            if (layers.boundary) layers.boundary.setStyle({ opacity: 0.7 });
        });
    }
}

function selectSurvey(id) {
    if (LR_MODE !== 'record') { location.href = recordUrl(id); return; }
    if (divideActive || divideCurrentLotId) { showAlert('error', 'Finish or cancel the divide before selecting another survey.'); return; }
    document.querySelectorAll('.lsn-item').forEach(el => el.classList.remove('selected'));
    const el = document.getElementById(`lsn-item-${id}`);
    if (el) el.classList.add('selected');
    const layers = surveyLayers[id];
    if (layers?.boundary) map.fitBounds(layers.boundary.getBounds(), { padding: [40,40] });
    const survey = allSurveys.find(s => s.id === id);
    if (survey) showSurveyDetail(survey);
    switchTab('surveys');
}

function showSurveyDetail(survey, selectedLotId = null) {
    // If a divide is in progress on a lot in this survey, don't re-render (would wipe the divide panel)
    if (divideCurrentLotId && (survey.lots||[]).some(l => l.id === divideCurrentLotId)) return;

    const c = document.getElementById('surveyList');
    const areaPerLot = (survey.total_area / survey.lot_count).toFixed(2);

    // Build lot rows without nested backticks
    // Group: show divided parents as headers with children indented under them
    const lots = survey.lots || [];
    const topLevel  = lots.filter(function(l) { return !l.parent_lot_id; });
    const childMap  = {};
    lots.forEach(function(l) { if (l.parent_lot_id) { (childMap[l.parent_lot_id] = childMap[l.parent_lot_id]||[]).push(l); } });

    function makeLotRow(lot, indent) {
        const isSelected = lot.id === selectedLotId;
        const areaHa = (lot.area / 10000).toFixed(4);
        const ltTag  = lot.land_type ? ' \u00b7 ' + lot.land_type : '';
        const attBadge = lot.attachment_count > 0
            ? '<span style="font-size:9.5px;background:#e8edf5;color:#1a2744;border-radius:8px;padding:2px 6px"><i class="fas fa-paperclip"></i> ' + lot.attachment_count + '</span>'
            : '';
        const isSubLot = !!lot.parent_lot_id;
        const numBg    = lot.is_divided ? '#e65100' : (isSubLot ? '#7b1fa2' : '#1a2744');
        const selStyle = isSelected ? 'border:2px solid #1a2744;background:#f0f4ff;border-radius:8px;' : '';
        const indentStyle = indent ? 'margin-left:14px;border-left:3px solid #e0e0e0;padding-left:4px;' : '';
        const inlineContainer = isSelected ? '<div id="lot-detail-inline-' + lot.id + '"></div>' : '';

        // Divided parent lots are now selectable (they have their own remaining polygon).
        // Show them with a visual indicator that they have sub-lots.
        if (lot.is_divided || childMap[lot.id]) {
            var children = childMap[lot.id] || [];
            var childCount = children.length;
            var selStyle2 = isSelected ? 'border:2px solid #e65100;background:#fff8f0;border-radius:8px;' : '';
            var inlineContainer2 = isSelected ? '<div id="lot-detail-inline-' + lot.id + '"></div>' : '';
            var childRows = children.map(function(c) { return makeLotRow(c, true); }).join('');
            return '<div class="lot-list-item" id="lot-row-' + lot.id + '" onclick="selectLotDetail(' + lot.id + ',' + survey.id + ')" style="cursor:pointer;' + selStyle2 + indentStyle + '">' +
                '<div style="display:flex;align-items:center;justify-content:space-between;width:100%;gap:6px">' +
                '<div style="display:flex;align-items:center;gap:6px;min-width:0">' +
                '<span style="background:#e65100;color:white;padding:2px 7px;border-radius:4px;font-size:10px;font-weight:700">Lot ' + lot.lot_number + '</span>' +
                '<div style="min-width:0">' +
                '<div class="lot-list-owner">' + lot.owner_name + '</div>' +
                '<div style="font-size:10.5px;color:#aaa">' + Number(lot.area).toLocaleString() + ' sqm \u00b7 ' + (lot.area/10000).toFixed(4) + ' ha' + (lot.land_type ? ' \u00b7 ' + lot.land_type : '') + '</div>' +
                '</div></div>' +
                '<div style="display:flex;gap:4px;flex-shrink:0;align-items:center">' +
                '<span style="font-size:9px;background:#fff3e0;color:#e65100;border-radius:8px;padding:1px 6px;border:1px solid #ffcc80"><i class="fas fa-cut"></i> ' + childCount + ' sub-lots</span>' +
                '<i class="fas fa-chevron-right" style="font-size:10px;color:#ccc"></i>' +
                '</div></div></div>' + inlineContainer2 +
                (childRows ? '<div style="margin-top:3px">' + childRows + '</div>' : '');
        }

        return '<div class="lot-list-item" id="lot-row-' + lot.id + '" onclick="selectLotDetail(' + lot.id + ',' + survey.id + ')" style="cursor:pointer;' + selStyle + indentStyle + '">' +
            '<div style="display:flex;align-items:center;justify-content:space-between;width:100%;gap:6px">' +
            '<div style="display:flex;align-items:center;gap:6px;min-width:0">' +
            '<span class="lot-list-num" style="background:' + numBg + ';color:white;padding:2px 7px;border-radius:4px;font-size:10px;font-weight:700">Lot ' + lot.lot_number + '</span>' +
            '<div style="min-width:0">' +
            '<div class="lot-list-owner">' + lot.owner_name + '</div>' +
            '<div style="font-size:10.5px;color:#aaa">' + Number(lot.area).toLocaleString() + ' sqm \u00b7 ' + areaHa + ' ha' + ltTag + '</div>' +
            '</div></div>' +
            '<div style="display:flex;gap:4px;flex-shrink:0;align-items:center">' + attBadge +
            '<i class="fas fa-chevron-right" style="font-size:10px;color:#ccc"></i>' +
            '</div></div></div>' + inlineContainer;
    }

    const lotRows = topLevel.map(function(lot) { return makeLotRow(lot, false); }).join('');

    // Survey-level attach drop removed — attachments are per-lot via the Attach button

    const muniRow  = survey.municipality ? '<div class="stat-row"><span class="stat-lbl">Municipality</span><span class="stat-val">' + survey.municipality + '</span></div>' : '';
    const dateRow  = survey.date_registered ? '<div class="stat-row"><span class="stat-lbl">Date Registered</span><span class="stat-val">' + survey.date_registered + '</span></div>' : '';

    const delBtn   = isAdmin
        ? '<button class="btn-secondary" style="margin-top:10px;background:#ffebee;color:#e53935;border:1px solid #ffcdd2" onclick="deleteSurvey(' + survey.id + ',\'' + escJs(survey.lsn) + '\')"><i class="fas fa-trash" style="margin-right:5px"></i>Delete Entire Survey</button>'
        : '';

    c.innerHTML =
        '<div style="display:flex;align-items:center;gap:8px;margin-bottom:10px">' +
        '<button onclick="if(divideActive||divideCurrentLotId){showAlert(\'error\',\'Finish or cancel the divide first.\');return;}location.href=\'/land-records\'" title="Back to all land records" style="background:#f0f0f0;border:none;border-radius:6px;padding:4px 9px;cursor:pointer;font-size:12px"><i class="fas fa-arrow-left"></i></button>' +
        '<div style="font-size:13px;font-weight:700;color:#1a2744;flex:1">' + survey.lsn + '</div>' +
        (isAdmin ? '<button onclick="openEditSurveyModal(' + survey.id + ',\'' + escJs(survey.lsn) + '\',\'' + escJs(survey.original_owner || '') + '\',\'' + escJs(survey.municipality || '') + '\',\'' + escJs((survey.date_registered || '').slice(0, 10)) + '\',\'' + escJs(survey.notes || '') + '\')" title="Edit this record\'s information" style="background:#1a2744;color:white;border:none;border-radius:6px;padding:5px 10px;cursor:pointer;font-size:11.5px;font-weight:700"><i class="fas fa-pen" style="margin-right:4px"></i>Edit details</button>' : '') +
        '</div>' +
        (survey.notes ? '<div style="font-size:12px;color:#666;background:#fafafa;border-radius:6px;padding:6px 9px;margin-bottom:8px;white-space:pre-wrap">' + survey.notes.replace(/</g, '&lt;') + '</div>' : '') +
        '<div class="ldc-section" style="margin-bottom:8px">' +
        '<div class="stat-row"><span class="stat-lbl">Owner</span><span class="stat-val">' + survey.original_owner + '</span></div>' +
        muniRow + dateRow +
        '<div class="stat-row"><span class="stat-lbl">Total Area</span><span class="stat-val">' + Number(survey.total_area).toLocaleString() + ' sqm</span></div>' +
        '<div class="stat-row"><span class="stat-lbl">Hectares</span><span class="stat-val">' + (survey.total_area/10000).toFixed(4) + ' ha</span></div>' +
        '<div class="stat-row"><span class="stat-lbl">Lots</span><span class="stat-val">' + survey.lot_count + '</span></div>' +
        '<div class="stat-row"><span class="stat-lbl">Area/Lot</span><span class="stat-val">' + Number(areaPerLot).toLocaleString() + ' sqm</span></div>' +
        '</div>' +
        '<div style="font-size:11px;font-weight:700;color:#aaa;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:6px">Lots</div>' +
        '<div id="lotListContainer">' + lotRows + '</div>' +
        delBtn;
}

async function deleteSurvey(id, lsn) {
    if (!confirm(`Delete the entire survey "${lsn}" including all its lots and attachments? This cannot be undone.`)) return;
    const res = await apiFetch(`/api/surveys/${id}`, 'DELETE');
    if (res.success) {
        if (LR_MODE === 'record') { location.href = '/land-records?deleted=' + encodeURIComponent(lsn); return; }
        await loadSurveys();
        showAlert('success', `Survey "${lsn}" deleted.`);
    }
}

async function deleteLot(lotId, label) {
    const survey  = currentLotSurvey;
    const lot     = (survey ? survey.lots || [] : []).find(l => l.id === lotId);
    const hasChildren = survey ? (survey.lots||[]).some(l => l.parent_lot_id === lotId) : false;
    const childCount  = hasChildren ? (survey.lots||[]).filter(l => l.parent_lot_id === lotId).length : 0;

    let msg = `Delete ${label} from survey "${survey ? survey.lsn : ''}"?`;
    if (hasChildren) {
        msg = `Delete ${label} and its ${childCount} sub-plot${childCount !== 1 ? 's' : ''}? All divided parts will also be removed.`;
    }
    msg += '\n\nIf this is the last plot, the survey itself will also be deleted.';

    if (!confirm(msg)) return;

    try {
        const res = await apiFetch(`/api/lots/${lotId}`, 'DELETE');
        if (res.success) {
            closeLotDetail(lotId);
            if (res.survey_deleted) {
                showAlert('success', `${label} deleted — survey had no remaining plots and was also removed.`);
                if (LR_MODE === 'record') { location.href = '/land-records?deleted=' + encodeURIComponent(label); return; }
                await loadSurveys();
                renderSurveyList(allSurveys);
            } else {
                showAlert('success', `${label} deleted.`);
                await loadSurveys();
                // Show updated survey detail
                const updated = allSurveys.find(s => s.id === survey.id);
                if (updated) showSurveyDetail(updated);
            }
        } else {
            showAlert('error', res.message || 'Failed to delete.');
        }
    } catch(e) {
        showAlert('error', e.message);
    }
}

function renderStats(surveys) {
    const total     = surveys.length;
    const totalLots = surveys.reduce(function(s,v){ return s+v.lot_count; }, 0);
    const totalArea = surveys.reduce(function(s,v){ return s+parseFloat(v.total_area); }, 0);
    const perSurvey = surveys.map(function(s) {
        return '<div class="stat-row" style="cursor:pointer" onclick="selectSurvey(' + s.id + ');switchTab(\'surveys\')">' +
               '<span class="stat-lbl">' + s.lsn + '</span>' +
               '<span class="stat-val">' + s.lot_count + ' lots \u00b7 ' + (s.total_area/10000).toFixed(2) + 'ha</span>' +
               '</div>';
    }).join('');

    document.getElementById('statsPanel').innerHTML =
        '<div class="stat-highlight">' +
        '<div><div class="stat-highlight-lbl">Total Surveys</div><div class="stat-highlight-val">' + total + '</div></div>' +
        '<div style="text-align:right"><div class="stat-highlight-lbl">Total Lots</div><div class="stat-highlight-val">' + totalLots.toLocaleString() + '</div></div>' +
        '</div>' +
        '<div class="ldc-section">' +
        '<div class="ldc-section-title"><i class="fas fa-ruler-combined"></i> Area</div>' +
        '<div class="stat-row"><span class="stat-lbl">Total (sqm)</span><span class="stat-val">' + Math.round(totalArea).toLocaleString() + '</span></div>' +
        '<div class="stat-row"><span class="stat-lbl">Total (ha)</span><span class="stat-val">' + (totalArea/10000).toFixed(4) + '</span></div>' +
        '<div class="stat-row"><span class="stat-lbl">Avg lots/survey</span><span class="stat-val">' + (total>0?(totalLots/total).toFixed(1):0) + '</span></div>' +
        '<div class="stat-row"><span class="stat-lbl">Avg area/lot</span><span class="stat-val">' + (total>0?Math.round(totalArea/(totalLots||1)).toLocaleString():0) + ' sqm</span></div>' +
        '</div>' +
        '<div class="ldc-section">' +
        '<div class="ldc-section-title"><i class="fas fa-list"></i> Per Survey</div>' +
        perSurvey +
        '</div>';
}

function switchTab(name) {
    // Only block tab switching if actively drawing or divide is in progress on surveys tab
    // Do NOT block LDC, Pins, Stats access - only block leaving surveys mid-divide
    if ((divideActive || divideCurrentLotId) && name !== 'surveys') {
        if (confirm('You are in the middle of a division. Cancel it and switch tabs?')) {
            const lotId = divideCurrentLotId;
            if (lotId) cancelInlineDivide(lotId);
        } else {
            return;
        }
    }
    ['ldc','surveys','pins','stats'].forEach((n,i) => {
        document.querySelectorAll('.tab-btn')[i].classList.toggle('active', n===name);
    });
    document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
    document.getElementById(`tab-${name}`).classList.add('active');
    if (name === 'pins') { renderProvinceList(); loadProvinceFilters(); }
}

function showAlert(type, msg) {
    const el = document.getElementById('ldcAlert');
    el.innerHTML = `<div class="alert alert-${type}">${msg}</div>`;
    setTimeout(() => el.innerHTML='', 5000);
}

function escHtml(s) { return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function escJs(s) { return String(s||'').replace(/\\/g,'\\\\').replace(/'/g,"\\'").replace(/"/g,'\\"'); }

async function apiFetch(url, method='GET', body=null) {
    const opts = { method, headers:{ 'Content-Type':'application/json', 'X-CSRF-TOKEN':CSRF, 'Accept':'application/json' } };
    if (body) opts.body = JSON.stringify(body);
    const res  = await fetch(url, opts);
    const data = await res.json();
    if (!res.ok) {
        const msgs = data.errors ? Object.values(data.errors).flat() : [data.message || `Error ${res.status}`];
        throw new Error(msgs.join('\n'));
    }
    return data;
}

// ══════════════════════════════════════════════════════════════
// OVERLAP DETECTION
// ══════════════════════════════════════════════════════════════
async function checkPolygonOverlap(polygon, excludeLotId = null) {
    try {
        const res = await apiFetch('/api/check-overlap', 'POST', {
            polygon,
            exclude_lot: excludeLotId,
        });
        return res.overlaps || [];
    } catch (e) {
        console.warn('Overlap check failed:', e.message);
        return [];
    }
}

function showOverlapWarning(overlaps) {
    const w = document.getElementById('overlapWarning');
    const d = document.getElementById('overlapDetails');
    if (overlaps.length === 0) {
        w.style.display = 'none';
        return;
    }
    w.style.display = 'block';
    d.innerHTML = overlaps.map(o =>
        `<div>• Lot ${o.lot_number} (${o.lsn}) — ${o.owner}</div>`
    ).join('');
}

// Wrap finishCurrentPolygon — check overlap BEFORE committing, block if overlap
const _origFinish = finishCurrentPolygon;
let _overlapChecking = false;
finishCurrentPolygon = async function() {
    if (_overlapChecking) return;
    _overlapChecking = true;
    // Snapshot points before async (drawingActive is already false from finishCurrentPolygon sync flow)
    const coords = currentPoints.map(function(ll) { return [ll.lat, ll.lng]; });
    if (coords.length < 3) { _overlapChecking = false; return; }

    // Temporarily pause drawing so user can't add more points
    const wasDrawing = drawingActive;
    drawingActive = false;

    const overlaps = await checkPolygonOverlap(coords);

    if (overlaps.length > 0) {
        const overlapMsg = overlaps.map(function(o) { return 'Lot ' + o.lot_number + ' (' + o.lsn + ')'; }).join(', ');
        cancelLDCDraw();
        document.getElementById('overlapWarning').style.display = 'none';
        showAlert('error', '<strong>Overlap detected!</strong> Cannot draw here — overlaps with: ' + overlapMsg + '. Drawing cancelled. Please redraw in a non-overlapping area.');
        _overlapChecking = false;
        return;
    }

    _origFinish();
    _overlapChecking = false;
};

// ADD LOT TO EXISTING SURVEY
// ══════════════════════════════════════════════════════════════
let addLotDrawing    = false;
let addLotPoints     = [];
let addLotPreviewLG  = L.layerGroup().addTo(map);
let addLotFinalLayer = null;
let addLotFinalCoords= null;
let addLotSurveyId   = null;
let addLotSurveyBoundaryLayer = null; // highlight the survey boundary while adding

// ── Set the 3-state draw UI ───────────────────────────────────
function setAddLotCtrlState(state) {
    // state: 'idle' | 'drawing' | 'drawn'
    document.getElementById('addLotCtrlIdle').style.display    = state === 'idle'    ? 'block' : 'none';
    document.getElementById('addLotCtrlDrawing').style.display = state === 'drawing' ? 'grid'  : 'none';
    document.getElementById('addLotCtrlDrawn').style.display   = state === 'drawn'   ? 'block' : 'none';
}

function openAddLotModal(surveyId) {
    addLotSurveyId     = surveyId;
    addLotPoints       = [];
    addLotFinalLayer   = null;
    addLotFinalCoords  = null;
    addLotPreviewLG.clearLayers();
    // Remove old boundary highlight
    if (addLotSurveyBoundaryLayer) { map.removeLayer(addLotSurveyBoundaryLayer); addLotSurveyBoundaryLayer = null; }

    document.getElementById('addLotSurveyId').value = surveyId;
    document.getElementById('addLotOwner').value    = '';
    document.getElementById('addLotNotes').value    = '';
    if (document.getElementById('addLotType')) document.getElementById('addLotType').value = 'agricultural';
    document.getElementById('addLotStatus').innerHTML =
        '<i class="fas fa-info-circle" style="color:#1a2744;margin-right:5px"></i>Click <strong>Start Drawing</strong> to trace the new lot on the map.<div id="addLotAreaDisplay" style="display:none;margin-top:4px;color:#2e7d32;font-weight:600"></div>';
    document.getElementById('addLotOverlapWarning').style.display = 'none';
    setAddLotCtrlState('idle');
    document.getElementById('addLotModal').style.display = 'flex';

    // Highlight the survey boundary on the map so user knows where to draw
    const survey = allSurveys.find(s => s.id === surveyId);
    if (survey && surveyLayers[surveyId]) {
        // Collect all lot polygons for this survey to show boundary
        const allPts = [];
        Object.values(surveyLayers[surveyId].lots || {}).forEach(layers => {
            layers.forEach(layer => {
                if (layer.getLatLngs) {
                    const pts = layer.getLatLngs();
                    (Array.isArray(pts[0]) ? pts[0] : pts).forEach(p => allPts.push(p));
                }
            });
        });
        if (allPts.length > 2) {
            const lats = allPts.map(p => p.lat), lngs = allPts.map(p => p.lng);
            const bounds = [[Math.min(...lats),Math.min(...lngs)],[Math.max(...lats),Math.max(...lngs)]];
            addLotSurveyBoundaryLayer = L.rectangle(bounds, {
                color: '#ff9800', weight: 2.5, fill: false, dashArray: '8,4', opacity: 0.8
            }).addTo(map);
        }
    }
}

function closeAddLotModal() {
    addLotDrawing = false;
    addLotPoints  = [];
    addLotPreviewLG.clearLayers();
    if (addLotFinalLayer) { map.removeLayer(addLotFinalLayer); addLotFinalLayer = null; }
    if (addLotSurveyBoundaryLayer) { map.removeLayer(addLotSurveyBoundaryLayer); addLotSurveyBoundaryLayer = null; }
    map.doubleClickZoom.enable();
    map.getContainer().style.cursor = '';
    hideFloatingBar();
    activeDrawModal = null;
    setAddLotCtrlState('idle');
    document.getElementById('addLotModal').style.display = 'none';
}

function startAddLotDraw() {
    addLotDrawing = true;
    addLotPoints  = [];
    if (addLotFinalLayer) { map.removeLayer(addLotFinalLayer); addLotFinalLayer = null; }
    addLotFinalCoords = null;
    addLotPreviewLG.clearLayers();
    map.doubleClickZoom.disable();
    map.getContainer().style.cursor = 'crosshair';
    collapseModalOverlay('addLotModal');
    showFloatingBar('Drawing sub-lot — click points on map', '#a5d6a7');
    setAddLotCtrlState('drawing');
    document.getElementById('addLotOverlapWarning').style.display = 'none';
}

function eraseAddLotDraw() {
    // Clear everything and go back to idle — keep modal open
    addLotDrawing = false;
    addLotPoints  = [];
    addLotPreviewLG.clearLayers();
    if (addLotFinalLayer) { map.removeLayer(addLotFinalLayer); addLotFinalLayer = null; }
    addLotFinalCoords = null;
    map.doubleClickZoom.enable();
    map.getContainer().style.cursor = '';
    hideFloatingBar();
    restoreModalOverlay('addLotModal');
    setAddLotCtrlState('idle');
    document.getElementById('addLotOverlapWarning').style.display = 'none';
    document.getElementById('addLotStatus').innerHTML =
        '<i class="fas fa-info-circle" style="color:#1a2744;margin-right:5px"></i>Drawing erased. Click <strong>Start Drawing</strong> to try again.<div id="addLotAreaDisplay" style="display:none"></div>';
}

function finishAddLotDraw() {
    // Programmatically finish drawing — same as double-click
    if (addLotPoints.length < 3) {
        document.getElementById('addLotStatus').innerHTML =
            '<i class="fas fa-exclamation-circle" style="color:#e53935;margin-right:5px"></i>Need at least 3 points to form a lot.';
        return;
    }
    // Trigger the finish logic directly
    const fakeEvent = { latlng: null };
    finishAddLotPolygon();
}

async function finishAddLotPolygon() {
    addLotDrawing = false;
    map.doubleClickZoom.enable();
    map.getContainer().style.cursor = '';
    addLotPreviewLG.clearLayers();

    const latlngs = [...addLotPoints];
    const coords  = latlngs.map(ll => [ll.lat, ll.lng]);

    // Check overlap with other lots
    const overlaps = await checkPolygonOverlap(coords);
    if (overlaps.length > 0) {
        const msg = overlaps.map(o => `Lot ${o.lot_number} (${o.lsn})`).join(', ');
        document.getElementById('addLotOverlapWarning').style.display = 'block';
        document.getElementById('addLotOverlapMsg').textContent = `Overlaps existing lot(s): ${msg}. Erase and redraw.`;
        hideFloatingBar();
        restoreModalOverlay('addLotModal');
        setAddLotCtrlState('idle');
        return;
    }

    // Draw the completed polygon
    addLotFinalCoords = coords;
    const area = polygonAreaSqm(latlngs);
    addLotFinalLayer = L.polygon(latlngs, { color:'#2e7d32', fillColor:'#2e7d32', fillOpacity:0.3, weight:2.5 }).addTo(map);

    hideFloatingBar();
    restoreModalOverlay('addLotModal');
    setAddLotCtrlState('drawn');

    document.getElementById('addLotOverlapWarning').style.display = 'none';
    document.getElementById('addLotStatus').innerHTML =
        `<i class="fas fa-check-circle" style="color:#2e7d32;margin-right:5px"></i>Lot drawn — <strong>${Math.round(area).toLocaleString()} sqm</strong> (${(area/10000).toFixed(4)} ha). Fill in owner and save.`;
}

function undoAddLotPoint() {
    if (addLotPoints.length === 0) return;
    addLotPoints.pop();
    addLotPreviewLG.clearLayers();
    if (addLotPoints.length > 0) {
        addLotPoints.forEach(p => L.circleMarker(p, { radius:4, color:'#2e7d32', fillColor:'#2e7d32', fillOpacity:1 }).addTo(addLotPreviewLG));
        if (addLotPoints.length >= 2) L.polyline(addLotPoints, { color:'#2e7d32', dashArray:'5,4' }).addTo(addLotPreviewLG);
        if (addLotPoints.length >= 3) L.polyline([addLotPoints[addLotPoints.length-1], addLotPoints[0]], { color:'#2e7d32', dashArray:'3,4', opacity:0.5 }).addTo(addLotPreviewLG);
    }
}

// ── // ── Unified floating-bar cancel / undo ────────────────────────
function cancelCurrentDraw() {
    if (addLotDrawing)  { cancelAddLotDraw(); return; }
    if (drawingActive)  { cancelLDCDraw();    return; }
}

function undoCurrentDraw() {
    if (addLotDrawing)  { undoAddLotPoint();  return; }
    if (drawingActive)  { undoLastPoint();    return; }
}

// Hook into map click/dblclick for add-lot mode
map.on('click', function(e) {
    if (divideActive) return;
    if (!addLotDrawing || drawingActive) return;
    addLotPoints.push(e.latlng);
    // Preview
    addLotPreviewLG.clearLayers();
    addLotPoints.forEach(p => L.circleMarker(p, { radius:4, color:'#2e7d32', fillColor:'#2e7d32', fillOpacity:1 }).addTo(addLotPreviewLG));
    if (addLotPoints.length >= 2) L.polyline(addLotPoints, { color:'#2e7d32', dashArray:'5,4' }).addTo(addLotPreviewLG);
    if (addLotPoints.length >= 3) L.polyline([addLotPoints[addLotPoints.length-1], addLotPoints[0]], { color:'#2e7d32', dashArray:'3,4', opacity:0.5 }).addTo(addLotPreviewLG);
});

map.on('dblclick', async function(e) {
    if (divideActive) return;
    if (!addLotDrawing) return;
    if (addLotPoints.length > 0) addLotPoints.pop();
    if (addLotPoints.length < 3) {
        document.getElementById('addLotStatus').innerHTML =
            '<i class="fas fa-exclamation-circle" style="color:#e53935;margin-right:5px"></i>Need at least 3 points.';
        return;
    }
    L.DomEvent.stop(e);
    await finishAddLotPolygon();
});

async function saveAddLot() {
    const owner    = document.getElementById('addLotOwner').value.trim();
    const notes    = document.getElementById('addLotNotes').value.trim();
    const landType = document.getElementById('addLotType')?.value || 'agricultural';

    if (!owner) {
        document.getElementById('addLotStatus').innerHTML =
            '<i class="fas fa-exclamation-circle" style="color:#e53935;margin-right:5px"></i>Please enter an owner name.';
        return;
    }
    if (!addLotFinalCoords) {
        document.getElementById('addLotStatus').innerHTML =
            '<i class="fas fa-exclamation-circle" style="color:#e53935;margin-right:5px"></i>Please draw the lot on the map first.';
        return;
    }

    // Final overlap check before saving
    const checkOverlaps = await checkPolygonOverlap(addLotFinalCoords);
    if (checkOverlaps.length > 0) {
        document.getElementById('addLotOverlapWarning').style.display = 'block';
        document.getElementById('addLotOverlapMsg').textContent = 'Still overlaps existing lots. Please erase and redraw.';
        return;
    }

    const area = polygonAreaSqm(addLotPoints.length >= 3 ? addLotPoints : addLotFinalCoords.map(c => ({lat:c[0],lng:c[1]})));
    const btn  = document.getElementById('addLotSaveBtn');
    btn.disabled = true;
    btn.textContent = 'Saving…';

    try {
        const res = await apiFetch(`/api/surveys/${addLotSurveyId}/add-lot`, 'POST', {
            owner_name: owner,
            land_type:  landType,
            polygon:    addLotFinalCoords,
            area:       Math.round(area * 100) / 100,
            notes,
        });
        if (res.success) {
            closeAddLotModal();
            await loadSurveys();
            showAlert('success', `Sub-lot added to survey with area ${Math.round(area).toLocaleString()} sqm.`);
            const updated = allSurveys.find(s => s.id === addLotSurveyId);
            if (updated) { showSurveyDetail(updated); switchTab('surveys'); }
        } else {
            showAlert('error', res.message || 'Failed to save lot.');
        }
    } catch (e) {
        showAlert('error', 'Error: ' + e.message);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Save Sub-lot';
    }
}

// ══════════════════════════════════════════════════════════════
// DIVIDE LOT (legacy modal stubs — actual logic is in startInlineDivide above)
// ══════════════════════════════════════════════════════════════
let dividePreviewLG  = L.layerGroup().addTo(map);
let divideMarkerLG   = L.layerGroup().addTo(map); // vertex + midpoint markers for divide

function openDivideLotModal(lotId) { startInlineDivide(lotId); }
function closeDivideLotModal()     { /* no-op */ }

// ── Floating bar / modal-collapse helpers ─────────────────────
function showFloatingBar(msg, color) {
    var h = document.getElementById('mapHint');
    if (h) {
        h.innerHTML = '<i class="fas fa-draw-polygon"></i> ' + msg + ' — Double-click to finish.';
        h.classList.remove('hide');
        if (color) h.style.background = color;
    }
}
function hideFloatingBar() {
    var h = document.getElementById('mapHint');
    if (h) { h.classList.add('hide'); h.style.background = ''; }
}
function collapseModalOverlay(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) return;
    modal.setAttribute('data-orig-bg', modal.style.background || '');
    modal.style.background    = 'transparent';
    modal.style.pointerEvents = 'none';
    var inner = modal.firstElementChild;
    if (inner) {
        inner.setAttribute('data-orig-inner', inner.style.cssText || '');
        inner.style.cssText = 'pointer-events:all;position:fixed;top:10px;right:10px;padding:8px 12px;border-radius:10px;background:white;box-shadow:0 4px 20px rgba(0,0,0,0.25);display:flex;gap:8px;align-items:center;width:auto;z-index:10001';
        Array.from(inner.children).forEach(function(c) {
            if (c.id !== 'addLotDrawControls') { c.setAttribute('data-hidden','1'); c.style.display = 'none'; }
        });
    }
}
function restoreModalOverlay(modalId) {
    var modal = document.getElementById(modalId);
    if (!modal) return;
    var origBg = modal.getAttribute('data-orig-bg');
    if (origBg !== null) modal.style.background = origBg;
    modal.style.pointerEvents = '';
    var inner = modal.firstElementChild;
    if (inner) {
        var origInner = inner.getAttribute('data-orig-inner');
        if (origInner !== null) inner.style.cssText = origInner;
        Array.from(inner.children).forEach(function(c) {
            if (c.getAttribute('data-hidden') === '1') { c.removeAttribute('data-hidden'); c.style.display = ''; }
        });
    }
}

// ── cancelAddLotDraw ──────────────────────────────────────────
function cancelAddLotDraw() {
    addLotDrawing = false;
    addLotPoints  = [];
    addLotPreviewLG.clearLayers();
    if (addLotFinalLayer) { map.removeLayer(addLotFinalLayer); addLotFinalLayer = null; }
    map.doubleClickZoom.enable();
    map.getContainer().style.cursor = '';
    hideFloatingBar();
    restoreModalOverlay('addLotModal');
    setAddLotCtrlState('idle');
}


// ══════════════════════════════════════════════════════════════
// ATTACHMENTS (surveys & lots)
// ══════════════════════════════════════════════════════════════

const ATTACH_ICONS = {
    pdf: 'fa-file-pdf',
    image: 'fa-file-image',
    doc: 'fa-file-word',
    xls: 'fa-file-excel',
    file: 'fa-file',
};

function attachIcon(fileType) {
    return ATTACH_ICONS[fileType] || 'fa-file';
}

function renderAttachList(listEl, countEl, attachments) {
    if (countEl) countEl.textContent = attachments.length;
    if (!listEl) return;
    if (attachments.length === 0) {
        listEl.innerHTML = '<div style="font-size:11.5px;color:#bbb;padding:6px 2px">No attachments yet.</div>';
        return;
    }
    listEl.innerHTML = attachments.map(function(a) {
        const isImg = a.mime_type && a.mime_type.startsWith('image/');
        const imgPreview = isImg
            ? '<a href="/api/attachments/' + a.id + '/download" target="_blank" style="display:block;margin-bottom:4px">' +
              '<img src="/api/attachments/' + a.id + '/download" alt="' + escJs(a.name) + '"' +
              ' style="max-width:100%;max-height:120px;border-radius:6px;border:1px solid #e0e0e0;cursor:pointer"' +
              ' onerror="this.style.display=\'none\'"></a>'
            : '';
        const remarksHtml = a.remarks
            ? '<div style="font-size:10.5px;color:' + (a.needs_correction ? '#e53935' : '#888') + ';font-style:italic">' +
              '<i class="fas fa-' + (a.needs_correction ? 'exclamation-triangle' : 'comment') + '" style="margin-right:3px"></i>' +
              a.remarks + '</div>'
            : '';
        const remarkBtn = isAdmin
            ? '<button class="attach-btn" title="Add remark" onclick="editAttachRemark(' + a.id + ',\'' + escJs(a.remarks||'') + '\',' + a.needs_correction + ')"><i class="fas fa-comment' + (a.remarks ? '-dots' : '') + '"></i></button>'
            : '';
        const delBtn = isAdmin
            ? '<button class="attach-btn del" title="Delete" onclick="deleteAttachment(' + a.id + ')"><i class="fas fa-times"></i></button>'
            : '';
        const borderStyle = a.needs_correction ? 'border-left:3px solid #e53935;background:#fff8f8' : '';
        return '<div class="attach-item" id="att-' + a.id + '" style="' + borderStyle + '">' +
            imgPreview +
            '<div style="display:flex;align-items:center;gap:7px;width:100%">' +
            '<i class="fas ' + attachIcon(a.file_type) + ' attach-icon ' + a.file_type + '" style="flex-shrink:0"></i>' +
            '<div style="flex:1;min-width:0">' +
            '<div class="attach-name" title="' + escJs(a.name) + '" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">' + a.name + '</div>' +
            remarksHtml +
            '</div>' +
            '<span class="attach-meta" style="flex-shrink:0">' + a.size_label + '</span>' +
            '<a href="/api/attachments/' + a.id + '/download" target="_blank" class="attach-btn" title="Download/View"><i class="fas fa-' + (isImg ? 'eye' : 'download') + '"></i></a>' +
            remarkBtn + delBtn +
            '</div></div>';
    }).join('');
}

// ── Survey-level attachments ──────────────────────────────────
let currentSurveyId = null;

async function loadSurveyAttachments(surveyId) {
    currentSurveyId = surveyId;
    try {
        const res = await apiFetch(`/api/surveys/${surveyId}/attachments`);
        renderAttachList(
            document.getElementById('surveyAttachList'),
            document.getElementById('surveyAttachCount'),
            res.attachments
        );
    } catch(e) {
        const el = document.getElementById('surveyAttachList');
        if (el) el.innerHTML = '<div class="attach-uploading" style="color:#e53935">Failed to load.</div>';
    }
}

function handleSurveyAttachDrop(e) {
    e.preventDefault();
    document.getElementById('surveyAttachDrop')?.classList.remove('dragover');
    uploadSurveyAttachments(e.dataTransfer.files);
}

async function uploadSurveyAttachments(files) {
    if (!currentSurveyId || !files || files.length === 0) return;
    const listEl  = document.getElementById('surveyAttachList');
    const countEl = document.getElementById('surveyAttachCount');
    if (listEl) listEl.innerHTML += '<div class="attach-uploading"><i class="fas fa-spinner fa-spin"></i> Uploading…</div>';

    for (const file of Array.from(files)) {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('_token', CSRF);
        try {
            await fetch(`/api/surveys/${currentSurveyId}/attachments`, { method: 'POST', body: fd });
        } catch(e) { /* continue */ }
    }
    // Reset input
    const inp = document.getElementById('surveyAttachInput');
    if (inp) inp.value = '';
    await loadSurveyAttachments(currentSurveyId);
}

// ── Lot-level attachments ─────────────────────────────────────
// currentLotId declared above in lot detail section

async function loadLotAttachments(lotId) {
    currentLotId = lotId;
    try {
        const res = await apiFetch(`/api/lots/${lotId}/attachments`);
        renderAttachList(
            document.getElementById('lotAttachList'),
            document.getElementById('lotAttachCount'),
            res.attachments
        );
    } catch(e) {
        const el = document.getElementById('lotAttachList');
        if (el) el.innerHTML = '<div class="attach-uploading" style="color:#e53935">Failed to load.</div>';
    }
}

function handleLotAttachDrop(e) {
    e.preventDefault();
    document.getElementById('lotAttachDrop')?.classList.remove('dragover');
    uploadLotAttachments(e.dataTransfer.files);
}

async function uploadLotAttachments(files) {
    if (!currentLotId || !files || files.length === 0) return;
    const listEl  = document.getElementById('lotAttachList');
    const countEl = document.getElementById('lotAttachCount');
    if (listEl) listEl.innerHTML += '<div class="attach-uploading"><i class="fas fa-spinner fa-spin"></i> Uploading…</div>';

    for (const file of Array.from(files)) {
        const fd = new FormData();
        fd.append('file', file);
        fd.append('_token', CSRF);
        try {
            await fetch(`/api/lots/${currentLotId}/attachments`, { method: 'POST', body: fd });
        } catch(e) { /* continue */ }
    }
    const inp = document.getElementById('lotAttachInput');
    if (inp) inp.value = '';
    await loadLotAttachments(currentLotId);
}

// ── Delete an attachment ──────────────────────────────────────
async function deleteAttachment(id) {
    if (!confirm('Delete this attachment?')) return;
    try {
        await apiFetch(`/api/attachments/${id}`, 'DELETE');
        document.getElementById(`att-${id}`)?.remove();
        // Refresh counts
        if (currentLotId)    loadLotAttachments(currentLotId);
        if (currentSurveyId) loadSurveyAttachments(currentSurveyId);
    } catch(e) { alert('Could not delete: ' + e.message); }
}

// ══════════════════════════════════════════════════════════════
// PROVINCE FILTER & CUSTOM BARANGAY PINS
// ══════════════════════════════════════════════════════════════

// ── localStorage key ─────────────────────────────────────────
const CUSTOM_PINS_KEY = 'darland_custom_pins';

// ── DB-backed pin functions (falls back to localStorage for offline) ──
async function loadCustomPinsFromDB() {
    try {
        const res = await apiFetch('/api/pins', 'GET');
        return (res.pins || []).map(p => ({
            id:           'db_' + p.id,
            dbId:         p.id,
            name:         p.name,
            municipality: p.municipality,
            province:     p.province || 'Pangasinan',
            pinType:      p.pin_type || 'barangay',
            lat:          parseFloat(p.lat),
            lng:          parseFloat(p.lng),
        }));
    } catch(e) {
        // Fallback to localStorage if DB not available
        try { return JSON.parse(localStorage.getItem(CUSTOM_PINS_KEY) || '[]'); } catch(x) { return []; }
    }
}

function loadCustomPins() {
    try { return JSON.parse(localStorage.getItem(CUSTOM_PINS_KEY) || '[]'); } catch(e) { return []; }
}
function saveCustomPins(pins) {
    localStorage.setItem(CUSTOM_PINS_KEY, JSON.stringify(pins));
}

// ── Custom pin layer ──────────────────────────────────────────
let customPinsLayer = L.layerGroup().addTo(map);
let customPinMarkers = []; // [{id, name, municipality, province, lat, lng, marker}]

function addCustomPinToMap(pin) {
    const isOther = (pin.pinType === 'other');
    const pinColor = isOther ? '#ff9800' : '#e53935';
    const pinLabel = isOther ? '📍' : pin.name.charAt(0).toUpperCase();
    const typeLabel = isOther ? 'Other Location' : 'Barangay';

    const marker = L.marker([pin.lat, pin.lng], {
        icon: L.divIcon({
            className: '',
            html: `<div class="brgy-pin-marker" style="background:${pinColor}"><span>${pin.name.charAt(0).toUpperCase()}</span></div>`,
            iconSize: [20, 20],
            iconAnchor: [10, 20],
            popupAnchor: [0, -22],
        })
    });
    const delBtn = isAdmin
        ? '<button onclick="deleteCustomPin(\'' + pin.id + '\')" style="margin-top:8px;width:100%;padding:5px;background:#ffebee;color:#e53935;border:1px solid #ffcdd2;border-radius:5px;font-size:11.5px;cursor:pointer;font-weight:600"><i class=\'fas fa-trash\'></i> Remove Pin</button>'
        : '';
    marker.bindPopup(
        '<div class="muni-popup-name"><i class="fas fa-map-pin" style="color:' + pinColor + ';font-size:11px;margin-right:4px"></i>' + pin.name + '</div>' +
        '<div class="muni-popup-type">' + typeLabel + ' \u00b7 ' + pin.municipality + '</div>' +
        '<div style="font-size:11px;color:#888;margin-top:3px">Pangasinan</div>' +
        '<div style="font-size:11px;color:#aaa;margin-top:2px">Lat: ' + pin.lat.toFixed(5) + ', Lng: ' + pin.lng.toFixed(5) + '</div>' +
        delBtn
    );
    marker.addTo(customPinsLayer);
    customPinMarkers.push({ ...pin, marker });
}

function initCustomPins() {
    // Load from DB first, fall back to localStorage
    loadCustomPinsFromDB().then(function(pins) {
        cachedDbPins = pins; // cache for province list
        customPinsLayer.clearLayers();
        customPinMarkers = [];
        pins.forEach(p => addCustomPinToMap(p));
        renderProvinceList();
    });
}

async function deleteCustomPin(id) {
    // Try DB delete first
    if (id && id.startsWith('db_')) {
        const dbId = id.replace('db_', '');
        try {
            await apiFetch('/api/pins/' + dbId, 'DELETE');
        } catch(e) { console.warn('DB delete failed:', e.message); }
    } else {
        // Legacy localStorage delete
        let pins = loadCustomPins();
        pins = pins.filter(p => p.id !== id);
        saveCustomPins(pins);
    }
    map.closePopup();
    initCustomPins();
    renderProvinceList();
}

// ── Populate datalist with municipality suggestions ───────────
function populateMuniDatalist() {
    const dl = document.getElementById('muniSuggestions');
    if (!dl) return;
    pangasinanMunis.forEach(m => {
        const opt = document.createElement('option');
        opt.value = m.name;
        dl.appendChild(opt);
    });
}

// ── Auto-detect nearest municipality from coordinates ─────────
function findNearestMunicipality(lat, lng) {
    if (!pangasinanMunis.length) return null;
    let nearest = null;
    let minDist = Infinity;
    pangasinanMunis.forEach(m => {
        const dlat = m.lat - lat;
        const dlng = m.lng - lng;
        const dist = Math.sqrt(dlat*dlat + dlng*dlng);
        if (dist < minDist) { minDist = dist; nearest = { ...m, dist }; }
    });
    return (minDist < 0.22) ? nearest : null;
}

// ── Pin type toggle ───────────────────────────────────────────
function onPinTypeChange(type) {
    document.getElementById('addPinType').value = type;
    const isBarangay = (type === 'barangay');

    const brgyLbl  = document.getElementById('addPinTypeBarangayLabel');
    const otherLbl = document.getElementById('addPinTypeOtherLabel');
    if (brgyLbl) {
        brgyLbl.style.borderColor  = isBarangay ? '#e53935' : '#ddd';
        brgyLbl.style.background   = isBarangay ? '#ffeaea' : '#f5f5f5';
        brgyLbl.style.color        = isBarangay ? '#c62828' : '#888';
    }
    if (otherLbl) {
        otherLbl.style.borderColor = !isBarangay ? '#ff9800' : '#ddd';
        otherLbl.style.background  = !isBarangay ? '#fff3e0' : '#f5f5f5';
        otherLbl.style.color       = !isBarangay ? '#e65100' : '#888';
    }

    const savePinBtn = document.getElementById('savePinBtn');
    if (savePinBtn) savePinBtn.style.background = isBarangay ? '#e53935' : '#ff9800';

    const brgyRow  = document.getElementById('addPinBarangayRow');
    const otherRow = document.getElementById('addPinOtherRow');
    if (brgyRow)  brgyRow.style.display  = isBarangay ? 'block' : 'none';
    if (otherRow) otherRow.style.display = isBarangay ? 'none'  : 'block';
}

// ── Municipality selected in Add Pin modal ───────────────────
function onAddPinMunicipalityChange(muni) {
    // Auto-detect hint
    const hint = document.getElementById('addPinAutoMuniHint');
    if (hint) hint.style.display = 'none';

    // Clear barangay suggestion box
    const box = document.getElementById('addPinBrgySuggestions');
    if (box) box.style.display = 'none';
    const inp = document.getElementById('addPinBarangayName');
    if (inp) inp.value = '';

    // Show/hide rows based on pin type
    const pinType    = document.getElementById('addPinType')?.value || 'barangay';
    const isBarangay = (pinType === 'barangay');
    const brgyRow  = document.getElementById('addPinBarangayRow');
    const otherRow = document.getElementById('addPinOtherRow');
    if (brgyRow)  brgyRow.style.display  = isBarangay ? 'block' : 'none';
    if (otherRow) otherRow.style.display = isBarangay ? 'none'  : 'block';
}

// ── Populate barangay select from locationData ───────────────
function populateAddPinBarangaySelect(muni) {
    const sel = document.getElementById('addPinBarangay');
    sel.innerHTML = '<option value="">— Select Barangay —</option>';
    document.getElementById('addPinCustomRow').style.display = 'none';

    // Load from hardcoded list first
    const brgys = (locationData?.Pangasinan?.[muni] || []);
    const realBrgys = brgys.filter(b => b !== '— Custom —');
    realBrgys.forEach(b => {
        const o = document.createElement('option');
        o.value = b; o.textContent = b;
        sel.appendChild(o);
    });

    // Also load any DB barangays for this municipality
    apiFetch('/api/barangays?municipality=' + encodeURIComponent(muni)).then(res => {
        (res.barangays || []).forEach(brgy => {
            // Only add if not already in the list
            const exists = Array.from(sel.options).some(o => o.value === brgy.name);
            if (!exists && brgy.name) {
                const o = document.createElement('option');
                o.value = brgy.name; o.textContent = brgy.name + ' ★'; // ★ marks DB-saved
                sel.appendChild(o);
            }
        });
    }).catch(() => {});

    // Always add a "Custom / not in list" option
    const custom = document.createElement('option');
    custom.value = '__custom__';
    custom.textContent = '— Not in list? Type custom name —';
    sel.appendChild(custom);
}

// ── Barangay select change ────────────────────────────────────
function onAddPinBarangayChange(val) {
    const customRow = document.getElementById('addPinCustomRow');
    const customLbl = document.getElementById('addPinCustomLabel');
    if (val === '__custom__') {
        customRow.style.display = 'block';
        customLbl.textContent   = 'Custom Barangay Name *';
        document.getElementById('addPinCustomName').value = '';
        document.getElementById('addPinCustomName').focus();
    } else {
        customRow.style.display = 'none';
    }
}

// ── Province list rendering ───────────────────────────────────
// DB pins cache — refreshed when initCustomPins runs
let cachedDbPins = [];

function buildProvinceData(query = '', muniFilter = '', brgyFilter = '') {
    const q = query.trim().toLowerCase();
    const mf = muniFilter.trim().toLowerCase();
    const bf = brgyFilter.trim().toLowerCase();

    // Gather all items: built-in municipalities + DB pins + legacy localStorage pins
    const localPins  = loadCustomPins().filter(p => !p.id.startsWith('db_'));
    const allItems    = [];

    // Built-in Pangasinan municipalities
    pangasinanMunis.forEach(m => {
        allItems.push({
            id:         'builtin_' + m.name,
            name:       m.name,
            province:   'Pangasinan',
            type:       m.type,       // 'City' or 'Municipality'
            lat:        m.lat,
            lng:        m.lng,
            isCustom:   false,
        });
    });

    // Custom barangay pins — from DB cache + legacy localStorage
    // Only include pins that have valid coordinates (no pin = no map marker = exclude from list)
    const allCustomPins = [...cachedDbPins, ...localPins];
    allCustomPins.forEach(p => {
        // Skip entries with missing or invalid coordinates — these are barangay-table entries
        // saved without a map pin. They appear in dropdowns but not the province list.
        if (!p.lat || !p.lng || isNaN(p.lat) || isNaN(p.lng)) return;
        allItems.push({
            id:         p.id,
            name:       p.name,
            province:   p.province || 'Pangasinan',
            type:       p.pinType === 'other' ? 'Other' : 'Barangay',
            pinType:    p.pinType || 'barangay',
            lat:        p.lat,
            lng:        p.lng,
            municipality: p.municipality,
            isCustom:   true,
        });
    });

    // Filter — apply text query AND municipality/barangay filters
    const filtered = allItems.filter(function(i) {
        const matchQ  = !q  || i.name.toLowerCase().includes(q) || (i.municipality||'').toLowerCase().includes(q)
            // Also match if any survey in this municipality matches the query
            || allSurveys.some(s => (s.municipality||'').toLowerCase() === (i.municipality||'').toLowerCase() &&
                (s.lsn.toLowerCase().includes(q) || s.original_owner.toLowerCase().includes(q)));
        const matchMF = !mf || (i.municipality||'').toLowerCase() === mf || i.name.toLowerCase() === mf;
        const matchBF = !bf || i.name.toLowerCase() === bf;
        return matchQ && matchMF && matchBF;
    });

    // Group by province
    const groups = {};
    filtered.forEach(item => {
        const prov = item.province || 'Unknown';
        if (!groups[prov]) groups[prov] = [];
        groups[prov].push(item);
    });

    // Sort items within each group: Cities first, then Municipalities, then Barangays
    const typeOrder = { 'City': 0, 'Municipality': 1, 'Barangay': 2 };
    Object.keys(groups).forEach(prov => {
        groups[prov].sort((a,b) => (typeOrder[a.type] ?? 3) - (typeOrder[b.type] ?? 3) || a.name.localeCompare(b.name));
    });

    return groups;
}

function renderProvinceList(query = '', muniFilter = '', brgyFilter = '') {
    const container = document.getElementById('provinceGroupList');
    if (!container) return;

    // Sync filter dropdowns if called without filter args
    if (!muniFilter) muniFilter = document.getElementById('pinFilterMuni')?.value || '';
    if (!brgyFilter) brgyFilter = document.getElementById('pinFilterBrgy')?.value || '';
    const groups = buildProvinceData(query, muniFilter, brgyFilter);
    const provinceNames = Object.keys(groups).sort();

    if (provinceNames.length === 0) {
        container.innerHTML = '<div class="pins-empty"><i class="fas fa-search" style="font-size:20px;margin-bottom:8px;display:block"></i>No results found</div>';
        return;
    }

    container.innerHTML = provinceNames.map(function(prov) {
        const items = groups[prov];
        const total = items.length;
        const itemsHtml = items.map(function(item) {
            const pinColor = item.type === 'Barangay' ? '#e53935' : item.pinType === 'other' ? '#ff9800' : item.type === 'City' ? '#2e7d32' : '#1a2744';
            const iconCls  = item.isCustom ? 'fa-map-pin' : 'fa-map-marker-alt';
            const badgeCls = item.pinType === 'other' ? 'other' : item.type.toLowerCase();
            const badgeTxt = item.pinType === 'other' ? 'Other' : item.type;
            const muniSub  = (item.municipality && item.type === 'Barangay')
                ? '<span style="font-size:10px;color:#aaa;display:block;margin-top:1px">' + item.municipality + '</span>'
                : '';
            const delBtn = (item.isCustom && isAdmin)
                ? '<button class="pi-del" onclick="event.stopPropagation();deleteCustomPin(\'' + item.id + '\')" title="Remove pin"><i class="fas fa-times"></i></button>'
                : '';
            return '<div class="province-item" onclick="flyToPin(' + item.lat + ',' + item.lng + ',\'' + escJs(item.name) + '\')">' +
                '<i class="fas ' + iconCls + ' pi-icon" style="color:' + pinColor + '"></i>' +
                '<span class="pi-name">' + item.name + muniSub + '</span>' +
                '<span class="pi-badge ' + badgeCls + '">' + badgeTxt + '</span>' +
                delBtn + '</div>';
        }).join('');
        const pgId = 'pgroup-' + prov.replace(/\s/g, '_');
        return '<div class="province-group" id="' + pgId + '">' +
            '<div class="province-group-header" onclick="toggleProvinceGroup(this)">' +
            '<span><i class="fas fa-map" style="margin-right:6px;font-size:10px"></i>' + prov + '</span>' +
            '<span class="pg-count">' + total + '</span>' +
            '<i class="fas fa-chevron-down pg-arrow" style="margin-left:6px"></i>' +
            '</div>' +
            '<div class="province-group-items">' + itemsHtml + '</div>' +
            '</div>';
    }).join('');
}

function filterProvinceList(query) {
    const muni = document.getElementById('pinFilterMuni')?.value || '';
    const brgy = document.getElementById('pinFilterBrgy')?.value || '';
    renderProvinceList(query, muni, brgy);
}

function toggleProvinceGroup(headerEl) {
    headerEl.parentElement.classList.toggle('collapsed');
    headerEl.classList.toggle('collapsed');
}

function flyToPin(lat, lng, name) {
    map.flyTo([lat, lng], 15, { duration: 1.2 });
    // Also open the matching marker popup
    const mm = muniMarkers.find(x => x.name === name);
    if (mm) setTimeout(() => mm.marker.openPopup(), 1200);
    const cm = customPinMarkers.find(x => x.name === name);
    if (cm) setTimeout(() => cm.marker.openPopup(), 1200);
}

// ── Pin Mode (admin only) ─────────────────────────────────────
let pinModeActive = false;
let pendingPinLatLng = null;

function togglePinMode() {
    pinModeActive = !pinModeActive;
    const btn  = document.getElementById('pinModeBtn');
    const hint = document.getElementById('pinAddHint');
    if (!btn) return;
    if (pinModeActive) {
        btn.classList.add('active');
        document.getElementById('pinModeBtnText').textContent = 'Cancel Pin';
        map.getContainer().style.cursor = 'crosshair';
        if (hint) { hint.style.display = 'block'; }
    } else {
        btn.classList.remove('active');
        document.getElementById('pinModeBtnText').textContent = 'Add Pin';
        map.getContainer().style.cursor = '';
        if (hint) { hint.style.display = 'none'; }
    }
}

// Hook into map click for pin placement
map.on('click', function(e) {
    if (divideActive) return;
    if (!pinModeActive || drawingActive || addLotDrawing) return;
    pendingPinLatLng = e.latlng;

    // Auto-detect nearest municipality
    const nearestMuni = findNearestMunicipality(e.latlng.lat, e.latlng.lng);

    document.getElementById('addPinCoords').textContent =
        `Lat: ${e.latlng.lat.toFixed(6)} · Lng: ${e.latlng.lng.toFixed(6)}`;

    // Reset modal to clean state
    document.getElementById('addPinTypeBarangay').checked = true;
    document.getElementById('addPinType').value = 'barangay';
    onPinTypeChange('barangay');

    // Auto-fill municipality if detected
    const muniSel = document.getElementById('addPinMunicipality');
    if (nearestMuni) {
        muniSel.value = nearestMuni.name;
        onAddPinMunicipalityChange(nearestMuni.name);
        const hint = document.getElementById('addPinAutoMuniHint');
        hint.querySelector('span').textContent =
            'Auto-detected: ' + nearestMuni.name + ' (' + (nearestMuni.dist * 111.32).toFixed(1) + ' km)';
        hint.style.display = 'block';
    } else {
        muniSel.value = '';
        document.getElementById('addPinAutoMuniHint').style.display = 'none';
    }

    // Reset name fields
    const brgyInp = document.getElementById('addPinBarangayName');
    if (brgyInp) brgyInp.value = '';
    const otherInp = document.getElementById('addPinOtherName');
    if (otherInp) otherInp.value = '';
    const sugBox = document.getElementById('addPinBrgySuggestions');
    if (sugBox) sugBox.style.display = 'none';

    document.getElementById('addPinOverlay').classList.add('show');
    // Focus the barangay name field for fast entry
    setTimeout(function() {
        const inp = document.getElementById('addPinBarangayName');
        if (inp) inp.focus();
    }, 150);
    togglePinMode(); // exit pin mode cursor
});

// Escape key cancels pin mode
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && pinModeActive) togglePinMode();
});

function cancelAddPin() {
    document.getElementById('addPinOverlay').classList.remove('show');
    pendingPinLatLng = null;
}

async function saveAddPin() {
    const pinType    = document.getElementById('addPinType').value;
    const isBarangay = (pinType === 'barangay');
    const muni       = document.getElementById('addPinMunicipality').value.trim();

    if (!muni) { showAlert('error', 'Please select a municipality/city first.'); return; }

    let name = '';
    if (isBarangay) {
        name = (document.getElementById('addPinBarangayName')?.value || '').trim();
    } else {
        name = (document.getElementById('addPinOtherName')?.value || '').trim();
    }

    if (!name) {
        showAlert('error', isBarangay ? 'Please enter the barangay name.' : 'Please enter a location name.');
        return;
    }
    if (!pendingPinLatLng) return;

    // Save to DB
    const pinData = {
        name,
        municipality: muni,
        province:     'Pangasinan',
        pin_type:     pinType,
        lat:          pendingPinLatLng.lat,
        lng:          pendingPinLatLng.lng,
    };

    const btn = document.getElementById('savePinBtn');
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving…'; }

    try {
        const res = await apiFetch('/api/pins', 'POST', pinData);
        if (res.success) {
            const dbPin = {
                id:           'db_' + res.pin.id,
                dbId:         res.pin.id,
                name:         res.pin.name,
                municipality: res.pin.municipality,
                province:     res.pin.province || 'Pangasinan',
                pinType:      res.pin.pin_type || 'barangay',
                lat:          parseFloat(res.pin.lat),
                lng:          parseFloat(res.pin.lng),
            };
            cachedDbPins.push(dbPin);
            addCustomPinToMap(dbPin);
            cancelAddPin();
            renderProvinceList(document.getElementById('provinceSearch')?.value || '');
            loadProvinceFilters();
            showAlert('success', (isBarangay ? 'Barangay' : 'Pin') + ' "' + name + '" saved to ' + muni + '.');
            switchTab('pins');
        } else {
            showAlert('error', res.message || 'Failed to save pin.');
        }
    } catch(e) {
        showAlert('error', 'Failed to save pin: ' + e.message);
    } finally {
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-map-pin"></i> Save Pin'; }
    }
}

// ── Suggest barangays as user types ──────────────────────────
function suggestBarangays(query) {
    const box  = document.getElementById('addPinBrgySuggestions');
    if (!box) return;
    if (!query || query.length < 2) { box.style.display = 'none'; return; }

    const muni = document.getElementById('addPinMunicipality').value;
    const q    = query.toLowerCase();

    // Combine hardcoded + DB barangays
    const hardcoded = window.locationData?.Pangasinan?.[muni] || [];
    const dbBrgys   = cachedDbPins.filter(p => p.pinType === 'barangay' && (!muni || p.municipality === muni)).map(p => p.name);
    const all       = [...new Set([...hardcoded.filter(b => b !== '— Custom —'), ...dbBrgys])];
    const matches   = all.filter(b => b.toLowerCase().includes(q));

    if (matches.length === 0) { box.style.display = 'none'; return; }

    box.style.display = 'block';
    box.innerHTML = matches.slice(0, 8).map(function(b) {
        return '<div onclick="selectBrgySuggestion(\'' + escJs(b) + '\')" ' +
            'style="padding:7px 12px;cursor:pointer;font-size:12.5px;border-bottom:1px solid #f5f5f5" ' +
            'onmouseover="this.style.background=\'#f0f4ff\'" onmouseout="this.style.background=\'white\'">' +
            b + '</div>';
    }).join('');
}

function selectBrgySuggestion(name) {
    const inp = document.getElementById('addPinBarangayName');
    if (inp) inp.value = name;
    const box = document.getElementById('addPinBrgySuggestions');
    if (box) box.style.display = 'none';
}

// ── Load municipality/barangay filters for Pins tab ──────────
function loadProvinceFilters() {
    const muniSel = document.getElementById('pinFilterMuni');
    const brgySel = document.getElementById('pinFilterBrgy');
    if (!muniSel) return;

    // Build unique municipality list from built-in + DB pins
    const munis = new Set();
    pangasinanMunis.forEach(m => munis.add(m.name));
    cachedDbPins.forEach(p => { if (p.municipality) munis.add(p.municipality); });

    const prevMuni = muniSel.value;
    muniSel.innerHTML = '<option value="">All Municipalities</option>';
    Array.from(munis).sort().forEach(function(m) {
        const o = document.createElement('option');
        o.value = m; o.textContent = m;
        if (m === prevMuni) o.selected = true;
        muniSel.appendChild(o);
    });

    updateBrgyFilter(muniSel.value);
}

function updateBrgyFilter(muni) {
    const brgySel = document.getElementById('pinFilterBrgy');
    if (!brgySel) return;
    brgySel.innerHTML = '<option value="">All Barangays</option>';
    if (!muni) return;

    const brgys = new Set();
    (window.locationData?.Pangasinan?.[muni] || []).filter(b => b !== '— Custom —').forEach(b => brgys.add(b));
    cachedDbPins.filter(p => p.municipality === muni && p.pinType === 'barangay').forEach(p => brgys.add(p.name));

    Array.from(brgys).sort().forEach(function(b) {
        const o = document.createElement('option');
        o.value = b; o.textContent = b;
        brgySel.appendChild(o);
    });
}

function applyPinFilters() {
    const muni = document.getElementById('pinFilterMuni')?.value || '';
    const brgy = document.getElementById('pinFilterBrgy')?.value || '';
    const q    = document.getElementById('provinceSearch')?.value || '';
    updateBrgyFilter(muni);
    renderProvinceList(q, muni, brgy);
}

function clearPinFilters() {
    const muniSel = document.getElementById('pinFilterMuni');
    const brgySel = document.getElementById('pinFilterBrgy');
    const search  = document.getElementById('provinceSearch');
    if (muniSel) muniSel.value = '';
    if (brgySel) brgySel.innerHTML = '<option value="">All Barangays</option>';
    if (search)  search.value = '';
    renderProvinceList('', '', '');
}

// ── Edit attachment remark ────────────────────────────────────
async function editAttachRemark(id, currentRemark, needsCorrection) {
    const remark = prompt('Remarks for this attachment (leave blank to clear):\n(Check "Needs correction" to flag it)', currentRemark || '');
    if (remark === null) return; // cancelled
    const needsCorr = confirm('Flag this attachment as "Needs Correction"?\n(OK = Yes flag, Cancel = No)');
    try {
        const res = await apiFetch(`/api/attachments/${id}/remarks`, 'PATCH', {
            remarks: remark.trim() || null,
            needs_correction: needsCorr,
        });
        if (res.success) {
            // Refresh whichever list this attachment belongs to
            if (currentSurveyId) loadSurveyAttachments(currentSurveyId);
            if (currentLotId)    loadLotAttachments(currentLotId);
        }
    } catch(e) { alert('Error: ' + e.message); }
}

// ── Boot: init custom pins & datalist ────────────────────────

// ══════════════════════════════════════════════════════════════
// CASCADING LOCATION DROPDOWNS (Province → Municipality → Barangay)
// ══════════════════════════════════════════════════════════════
const locationData = {
    'Pangasinan': {
        'Alaminos City':   ['Barangay Lucap','Barangay Poblacion','Barangay Patar','Barangay San Antonio','Barangay Telbang','Barangay Victoria','— Custom —'],
        'Dagupan City':    ['Barangay Bonuan Binloc','Barangay Bonuan Gueset','Barangay Calmay','Barangay Lucao','Barangay Poblacion','Barangay Pogo Chico','— Custom —'],
        'San Carlos City': ['Barangay Abanon','Barangay Balaya','Barangay Bolingit','Barangay Poblacion','Barangay Roxas','— Custom —'],
        'Urdaneta City':   ['Barangay Bayaoas','Barangay Bolaoen','Barangay Cabaruan','Barangay Catablan','Barangay Nancalobasaan','Barangay Poblacion','Barangay San Vicente','Barangay Tablang','— Custom —'],
        'Agno':            ['Barangay Allabon','Barangay Aloleng','Barangay Bangan-Oda','Barangay Banog Norte','Barangay Banog Sur','Barangay Poblacion','— Custom —'],
        'Aguilar':         ['Barangay Bayambang','Barangay Capandanan','Barangay Domalandan','Barangay Maasin','Barangay Poblacion','— Custom —'],
        'Alcala':          ['Barangay Alos','Barangay Ambalangan-Dalin','Barangay Baleyadaan','Barangay Poblacion','Barangay Tagudin','— Custom —'],
        'Anda':            ['Barangay Awile','Barangay Bituag','Barangay Cabungan','Barangay Calungbuyan','Barangay Poblacion','— Custom —'],
        'Asingan':         ['Barangay Bobonan','Barangay Cabalitian','Barangay Macalong','Barangay Poblacion','Barangay San Vicente','— Custom —'],
        'Balungao':        ['Barangay Artacho','Barangay Cablong','Barangay Manaois','Barangay Poblacion','— Custom —'],
        'Bani':            ['Barangay Ambabaay','Barangay Apolong','Barangay Banog Norte','Barangay Poblacion','— Custom —'],
        'Basista':         ['Barangay Bayambang','Barangay Cabilaoan','Barangay Poblacion','— Custom —'],
        'Bautista':        ['Barangay Artacho','Barangay Baluyot','Barangay Bongar','Barangay Poblacion','— Custom —'],
        'Bayambang':       ['Barangay Barangobong','Barangay Caoayan','Barangay Mapandan','Barangay Poblacion','Barangay San Fabian','— Custom —'],
        'Binalonan':       ['Barangay Balangobong','Barangay Bued','Barangay Bugallon','Barangay Calomboyan','Barangay Poblacion','— Custom —'],
        'Binmaley':        ['Barangay Alilan','Barangay Amandiego','Barangay Baybay Lopez','Barangay Poblacion','— Custom —'],
        'Bolinao':         ['Barangay Arnedo','Barangay Balingasay','Barangay Binabalian','Barangay Poblacion','Barangay Santiago','— Custom —'],
        'Bugallon':        ['Barangay Ampid','Barangay Bacabac','Barangay Bancal','Barangay Poblacion','— Custom —'],
        'Burgos':          ['Barangay Bosnit','Barangay Cato','Barangay Laoac','Barangay Poblacion','— Custom —'],
        'Calasiao':        ['Barangay Ambonao','Barangay Ambuetel','Barangay Banaoang','Barangay Bued','Barangay Buenlag','Barangay Poblacion','— Custom —'],
        'Dagupan City':    ['Barangay Bonuan Binloc','Barangay Bonuan Gueset','Barangay Calmay','Barangay Lucao','Barangay Poblacion','— Custom —'],
        'Dasol':           ['Barangay Allabon','Barangay Banog','Barangay Burgos','Barangay Poblacion','— Custom —'],
        'Infanta':         ['Barangay Batang','Barangay Beleng-Beléng','Barangay Bolaoen','Barangay Poblacion','— Custom —'],
        'Labrador':        ['Barangay Anonang Norte','Barangay Anonang Sur','Barangay Panacol','Barangay Poblacion','— Custom —'],
        'Laoac':           ['Barangay Baluyot','Barangay Bautista','Barangay Bobonan','Barangay Poblacion','— Custom —'],
        'Lingayen':        ['Barangay Aliwekwek','Barangay Baay','Barangay Balangobong','Barangay Balococ','Barangay Poblacion','— Custom —'],
        'Mabini':          ['Barangay Barlo','Barangay Calaocan','Barangay Nangalisan','Barangay Poblacion','— Custom —'],
        'Malasiqui':       ['Barangay Amamperez','Barangay Binday','Barangay Bolaoen','Barangay Boyambong','Barangay Poblacion','— Custom —'],
        'Manaoag':         ['Barangay Artacho','Barangay Bantog','Barangay Calaocan','Barangay Poblacion','Barangay Villaflor','— Custom —'],
        'Mangaldan':       ['Barangay Alitaya','Barangay Amansabina','Barangay Anolid','Barangay Barangobong','Barangay Poblacion','— Custom —'],
        'Mangatarem':      ['Barangay Bacabac','Barangay Balayang','Barangay Balut','Barangay Bancagan','Barangay Poblacion','— Custom —'],
        'Mapandan':        ['Barangay Amanoaoac','Barangay Aporao','Barangay Arellano','Barangay Poblacion','— Custom —'],
        'Natividad':       ['Barangay Barangobong','Barangay Cabalitaan','Barangay Mabini','Barangay Poblacion','— Custom —'],
        'Pozorrubio':      ['Barangay Alipangpang','Barangay Alos','Barangay Ambalangan','Barangay Barangobong','Barangay Poblacion','— Custom —'],
        'Rosales':         ['Barangay Acop','Barangay Bakbakeng','Barangay Balobooc','Barangay Bantayan','Barangay Poblacion','— Custom —'],
        'San Fabian':      ['Barangay Acao','Barangay Anonang','Barangay Aramat','Barangay Bandera','Barangay Poblacion','— Custom —'],
        'San Jacinto':     ['Barangay Basing','Barangay Estanza','Barangay Poblacion','Barangay Talogtog','— Custom —'],
        'San Manuel':      ['Barangay Aglipay','Barangay Bantog','Barangay Basing','Barangay Calaocan','Barangay Poblacion','— Custom —'],
        'San Nicolas':     ['Barangay Bacabac','Barangay Balangobong','Barangay Cabalitian','Barangay Poblacion','— Custom —'],
        'Santa Barbara':   ['Barangay Alibago','Barangay Bobonan','Barangay Poblacion','Barangay San Nicolas','— Custom —'],
        'Santa Maria':     ['Barangay Balungao','Barangay Bantog','Barangay Calomboyan','Barangay Poblacion','— Custom —'],
        'Santo Tomas':     ['Barangay Arellano','Barangay Bantog','Barangay Calomboyan','Barangay Poblacion','— Custom —'],
        'Sison':           ['Barangay Agno','Barangay Artacho','Barangay Bobonan','Barangay Poblacion','— Custom —'],
        'Sual':            ['Barangay Baquioen','Barangay Baybay Natividad','Barangay Baybay Pangalo','Barangay Poblacion','— Custom —'],
        'Tayug':           ['Barangay Agno','Barangay Artacho','Barangay Balungao','Barangay Poblacion','— Custom —'],
        'Umingan':         ['Barangay Artacho','Barangay Balangobong','Barangay Cabalitian','Barangay Poblacion','Barangay San Antonio','— Custom —'],
        'Urbiztondo':      ['Barangay Anonang','Barangay Aramal','Barangay Banaybanay','Barangay Poblacion','— Custom —'],
        'Villasis':        ['Barangay Barangobong','Barangay Baritao','Barangay Nancalobasaan','Barangay Poblacion','— Custom —'],
    }
};

function onProvinceChange(province) {
    const muniSel = document.getElementById('surveyMunicipality');
    const brgySel = document.getElementById('surveyBarangay');
    if (!muniSel) return;

    muniSel.innerHTML = '<option value="">— Select Municipality —</option>';
    brgySel.innerHTML = '<option value="">— Select Barangay —</option>';
    brgySel.disabled = true;

    if (!province || !locationData[province]) {
        muniSel.disabled = true;
        return;
    }

    muniSel.disabled = false;
    const munis = Object.keys(locationData[province]).sort();
    munis.forEach(m => {
        const o = document.createElement('option');
        o.value = m; o.textContent = m;
        muniSel.appendChild(o);
    });
    // Custom option
    const custom = document.createElement('option');
    custom.value = '__custom__'; custom.textContent = '— Type custom municipality —';
    muniSel.appendChild(custom);

    // Show/hide the custom municipality text input
    const customInput = document.getElementById('surveyMunicipalityCustom');
    if (customInput) customInput.style.display = 'none';
}

function onMunicipalityChange(muni) {
    const brgySel = document.getElementById('surveyBarangay');
    const customMuniInput = document.getElementById('surveyMunicipalityCustom');

    brgySel.innerHTML = '<option value="">— Select Barangay —</option>';
    brgySel.disabled = true;

    // Show/hide custom municipality text input
    if (customMuniInput) {
        customMuniInput.style.display = (muni === '__custom__') ? 'block' : 'none';
        if (muni === '__custom__') {
            customMuniInput.focus();
            return;
        }
    }

    const province = document.getElementById('surveyProvince').value;

    // 1. Add hardcoded barangays (skip the built-in '— Custom —' marker)
    if (province && locationData[province] && locationData[province][muni]) {
        brgySel.disabled = false;
        locationData[province][muni].forEach(b => {
            if (b === '— Custom —') return; // skip — we add this last manually
            const o = document.createElement('option');
            o.value = b; o.textContent = b;
            brgySel.appendChild(o);
        });
    }

    // 2. Add pinned barangays from cachedDbPins immediately (above custom option)
    var pinnedForMuni = cachedDbPins.filter(function(p) {
        return p.pinType === 'barangay' && p.municipality === muni && p.name;
    });
    pinnedForMuni.forEach(function(p) {
        var exists = Array.from(brgySel.options).some(function(o) { return o.value === p.name; });
        if (!exists) {
            var o = document.createElement('option');
            o.value = p.name;
            o.textContent = p.name + ' 📍';
            brgySel.disabled = false;
            brgySel.appendChild(o);
        }
    });

    // 3. Add custom option
    var addCustomOption = function() {
        var existingCustom = Array.from(brgySel.options).find(function(o) { return o.value === '__custom_brgy__'; });
        if (!existingCustom) {
            var custom = document.createElement('option');
            custom.value = '__custom_brgy__'; custom.textContent = '— Type custom barangay —';
            brgySel.appendChild(custom);
        }
        if (brgySel.options.length > 1) brgySel.disabled = false;
    };
    addCustomOption();

    // 4. Load additional DB barangays async and insert before the custom option
    apiFetch('/api/barangays?municipality=' + encodeURIComponent(muni)).then(res => {
        (res.barangays || []).forEach(brgy => {
            const exists = Array.from(brgySel.options).some(o => o.value === brgy.name);
            if (!exists && brgy.name) {
                brgySel.disabled = false;
                const o = document.createElement('option');
                o.value = brgy.name; o.textContent = brgy.name + ' ★';
                // Insert before the custom option
                const customOpt = Array.from(brgySel.options).find(o2 => o2.value === '__custom_brgy__');
                if (customOpt) brgySel.insertBefore(o, customOpt);
                else brgySel.appendChild(o);
            }
        });
    }).catch(() => {});

    // Show/hide custom barangay text input on change
    brgySel.onchange = function() {
        const customBrgyInput = document.getElementById('surveyBarangayCustom');
        if (customBrgyInput) {
            customBrgyInput.style.display = (this.value === '__custom_brgy__') ? 'block' : 'none';
            if (this.value === '__custom_brgy__') customBrgyInput.focus();
        }
    };
}

// Auto-select Pangasinan on load — always fire since province is locked
window.addEventListener('DOMContentLoaded', function() {
    // Province is fixed to Pangasinan — populate municipalities immediately
    onProvinceChange('Pangasinan');
    // Ensure the province select shows Pangasinan
    const provSel = document.getElementById('surveyProvince');
    if (provSel) provSel.value = 'Pangasinan';
});

// ══════════════════════════════════════════════════════════════
// AUTO-PIN FROM TYPED LAT/LNG (Minor 2)
// ══════════════════════════════════════════════════════════════
(function() {
    // Make centerLat/centerLng inputs writable and auto-fly map
    const makeEditable = () => {
        const latEl = document.getElementById('centerLat');
        const lngEl = document.getElementById('centerLng');
        if (!latEl || !lngEl) return;
        const warn = document.getElementById('coordWarn');

        const flyFromInputs = () => {
            const lat = parseFloat(latEl.value);
            const lng = parseFloat(lngEl.value);
            if (isNaN(lat) || isNaN(lng)) { if (warn) warn.style.display = 'none'; return; }
            const problem = coordProblem(lat, lng);
            if (warn) { warn.textContent = problem || ''; warn.style.display = problem ? 'block' : 'none'; }
            if (problem) return;

            map.flyTo([lat, lng], Math.max(map.getZoom(), 16), { duration: 0.8 });
            if (pickedMarker) map.removeLayer(pickedMarker);
            pickedMarker = L.marker([lat, lng], {
                icon: L.divIcon({ className: '', html: '<div style="background:#1a2744;color:white;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;white-space:nowrap">Location</div>', iconAnchor: [30,10] })
            }).addTo(map);
        };

        // Debounce so it doesn't fire on every keypress
        let flyTimer;
        const debounce = () => { clearTimeout(flyTimer); flyTimer = setTimeout(flyFromInputs, 600); };
        latEl.addEventListener('input', debounce);
        lngEl.addEventListener('input', debounce);
    };
    // Run after page load (map must be initialised)
    window.addEventListener('DOMContentLoaded', makeEditable);
})();

// ── Boot ─────────────────────────────────────────────────────
setTimeout(() => document.getElementById('mapHint').classList.add('hide'), 5000);
populateMuniDatalist();
initCustomPins();
loadSurveys();
</script>
</body>
</html>
