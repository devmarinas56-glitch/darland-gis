<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mapa Viewer - Land GIS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        html, body {
            height: 100%;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #1a2744;
            overflow: hidden;
        }

        /* ── Sidebar ── */
        .sidebar {
            width: 200px;
            background: #1a2744;
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            left: 0; top: 0;
            z-index: 1000;
            overflow: hidden;
        }

        .logo-section {
            padding: 20px 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .logo-section img { width: 50px; height: 50px; object-fit: contain; }

        .nav-menu { flex: 1; padding: 15px 0; }

        .nav-item {
            display: flex;
            align-items: center;
            padding: 14px 20px;
            color: rgba(255,255,255,0.7);
            text-decoration: none;
            gap: 12px;
            font-size: 13px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: all 0.2s;
        }
        .nav-item i { font-size: 16px; width: 18px; }
        .nav-item:hover { background: rgba(255,255,255,0.1); color: white; }
        .nav-item.active { background: rgba(255,255,255,0.15); color: white; }

        .logout-section { padding: 15px; border-top: 1px solid rgba(255,255,255,0.1); }
        .logout-btn {
            width: 100%;
            padding: 11px;
            background: rgba(255,255,255,0.1);
            color: rgba(255,255,255,0.7);
            border: none;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 13px;
            font-weight: 500;
            text-transform: uppercase;
            transition: all 0.2s;
            text-decoration: none;
        }
        .logout-btn:hover { background: rgba(255,255,255,0.2); color: white; }

        /* ── Main layout ── */
        .main-content {
            margin-left: 200px;
            height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ── Top bar ── */
        .top-bar {
            background: white;
            padding: 11px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 1px 4px rgba(0,0,0,0.08);
            flex-shrink: 0;
            z-index: 500;
        }

        .search-box { flex: 1; max-width: 380px; position: relative; }
        .search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #bbb; font-size: 13px; }
        .search-input {
            width: 100%;
            padding: 8px 14px 8px 34px;
            border: 1px solid #e8e8e8;
            border-radius: 20px;
            font-size: 13px;
            background: #f7f7f7;
            color: #444;
        }
        .search-input:focus { outline: none; border-color: #1a2744; background: white; }

        .top-right { display: flex; align-items: center; gap: 18px; }
        .bell-icon { font-size: 18px; color: #aaa; cursor: pointer; }
        .bell-icon:hover { color: #1a2744; }

        .user-chip { display: flex; align-items: center; gap: 10px; cursor: pointer; }
        .user-avatar {
            width: 34px; height: 34px;
            border-radius: 50%;
            background: #1a2744;
            display: flex; align-items: center; justify-content: center;
            color: white; font-weight: 700; font-size: 12px;
        }
        .user-name { font-size: 13px; font-weight: 600; color: #333; }
        .user-role-label { font-size: 11px; color: #aaa; text-transform: uppercase; }
        .chevron { font-size: 11px; color: #ccc; }

        /* ── Map area ── */
        .map-area {
            flex: 1;
            position: relative;
            overflow: hidden;
        }

        /* Page title overlay */
        .map-title-bar {
            position: absolute;
            top: 0; left: 0; right: 0;
            padding: 12px 20px;
            font-size: 16px;
            font-weight: 700;
            color: #222;
            background: rgba(255,255,255,0.92);
            backdrop-filter: blur(4px);
            z-index: 1000;   /* above the Leaflet panes (z-index 400), which otherwise cover it */
            border-bottom: 1px solid rgba(0,0,0,0.06);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .map-title-bar span { display: flex; align-items: center; gap: 8px; }

        /* Layer switcher chips */
        .layer-chips { display: flex; gap: 6px; }
        .layer-chip {
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid #ddd;
            background: white;
            color: #555;
            transition: all 0.2s;
        }
        .layer-chip.active { background: #1a2744; color: white; border-color: #1a2744; }
        .layer-chip:hover:not(.active) { border-color: #1a2744; color: #1a2744; }

        #map {
            width: 100%;
            height: 100%;
        }

        /* ── Leaflet overrides ── */
        .leaflet-control-zoom {
            border: none !important;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2) !important;
            border-radius: 8px !important;
            overflow: hidden;
        }
        .leaflet-control-zoom a {
            width: 32px !important;
            height: 32px !important;
            line-height: 32px !important;
            font-size: 16px !important;
            color: #333 !important;
            background: white !important;
        }
        .leaflet-control-zoom a:hover { background: #f0f0f0 !important; }

        /* ── Popup card — clean white card matching screenshot ── */
        .survey-popup {
            font-family: 'Segoe UI', sans-serif;
            min-width: 200px;
        }
        .popup-meta {
            font-size: 10px;
            color: #aaa;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 2px;
            font-weight: 600;
        }
        .popup-val {
            font-size: 16px;
            font-weight: 700;
            color: #111;
            margin-bottom: 14px;
        }
        .popup-val.small {
            font-size: 14px;
            font-weight: 700;
            color: #222;
            margin-bottom: 0;
        }
        .leaflet-popup-content-wrapper {
            border-radius: 12px !important;
            box-shadow: 0 4px 20px rgba(0,0,0,0.15) !important;
            padding: 0 !important;
        }
        .leaflet-popup-content {
            margin: 18px 20px !important;
        }
        .leaflet-popup-tip-container { display: none; }
        .leaflet-popup-close-button {
            top: 10px !important;
            right: 12px !important;
            font-size: 18px !important;
            color: #aaa !important;
        }
        .leaflet-popup-close-button:hover { color: #333 !important; }

        /* Popup action buttons */
        .popup-actions { display: flex; gap: 8px; margin-top: 14px; padding-top: 12px; border-top: 1px solid #f0f0f0; }
        .popup-btn {
            flex: 1;
            padding: 7px 0;
            border: none;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .popup-edit { background: #1a2744; color: white; }
        .popup-edit:hover { background: #2d4070; }
        .popup-delete { background: #fff0f0; color: #c62828; }
        .popup-delete:hover { background: #ffcdd2; }

        /* ── Survey search panel ── */
        .search-panel {
            position: absolute;
            top: 56px; left: 14px;
            z-index: 400;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.15);
            width: 240px;
            overflow: hidden;
            display: none;
        }
        .search-panel.open { display: block; }
        .search-panel-header {
            padding: 10px 14px;
            font-size: 12px;
            font-weight: 700;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-bottom: 1px solid #f0f0f0;
        }
        .search-panel-list { max-height: 260px; overflow-y: auto; }
        .search-panel-item {
            padding: 10px 14px;
            cursor: pointer;
            border-bottom: 1px solid #f8f8f8;
            transition: background 0.15s;
        }
        .search-panel-item:hover { background: #f5f5f5; }
        .search-panel-item:last-child { border-bottom: none; }
        .spi-lsn { font-size: 13px; font-weight: 700; color: #1a2744; }
        .spi-owner { font-size: 11px; color: #888; }

        /* ── Stats overlay (bottom-left) ── */
        .map-stats {
            position: absolute;
            bottom: 22px; left: 14px;
            z-index: 400;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(6px);
            border-radius: 10px;
            padding: 10px 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.12);
            display: flex;
            gap: 20px;
        }
        .stat-item { text-align: center; }
        .stat-item-num { font-size: 18px; font-weight: 800; color: #1a2744; }
        .stat-item-lbl { font-size: 10px; color: #aaa; text-transform: uppercase; font-weight: 600; letter-spacing: 0.3px; }

        /* ── Legend ── */
        .map-legend {
            position: absolute;
            bottom: 22px; right: 14px;
            z-index: 400;
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(6px);
            border-radius: 10px;
            padding: 10px 14px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.12);
        }
        .legend-title { font-size: 10px; font-weight: 700; color: #888; text-transform: uppercase; letter-spacing: 0.4px; margin-bottom: 7px; }
        .legend-row { display: flex; align-items: center; gap: 7px; font-size: 11px; color: #444; margin-bottom: 4px; }
        .legend-row:last-child { margin-bottom: 0; }
        .legend-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }

        /* ── Loading spinner ── */
        .map-loader {
            position: absolute;
            top: 56px; left: 50%; transform: translateX(-50%);
            z-index: 800;
            background: white;
            border-radius: 20px;
            padding: 7px 18px;
            font-size: 12px;
            color: #555;
            box-shadow: 0 2px 8px rgba(0,0,0,0.12);
            display: flex; align-items: center; gap: 8px;
        }
        .spinner {
            width: 14px; height: 14px;
            border: 2px solid #e0e0e0;
            border-top-color: #1a2744;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }
        @keyframes spin { to { transform: rotate(360deg); } }

        /* ── Edit modal ── */
        .overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.4); z-index: 9000;
            align-items: center; justify-content: center;
        }
        .overlay.show { display: flex; }
        .modal-card {
            background: white; border-radius: 14px; padding: 28px;
            width: 90%; max-width: 460px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            max-height: 90vh; overflow-y: auto;
        }
        .modal-card h3 { font-size: 17px; font-weight: 700; color: #222; margin-bottom: 4px; }
        .modal-card .sub { font-size: 12px; color: #aaa; margin-bottom: 20px; }
        .form-row { margin-bottom: 12px; }
        .form-row label { font-size: 12px; font-weight: 600; color: #555; display: block; margin-bottom: 4px; }
        .form-row input, .form-row select, .form-row textarea {
            width: 100%; padding: 9px 12px;
            border: 1px solid #e0e0e0; border-radius: 8px;
            font-size: 13px; color: #333;
        }
        .form-row input:focus, .form-row select:focus { outline: none; border-color: #1a2744; }
        .form-row textarea { resize: vertical; min-height: 65px; font-family: inherit; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .modal-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 16px; }
        .btn-primary { padding: 10px 24px; background: #1a2744; color: white; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-primary:hover { background: #2d4070; }
        .btn-ghost { padding: 10px 18px; background: #f5f5f5; color: #555; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-ghost:hover { background: #eee; }
        .btn-danger-ghost { padding: 10px 18px; background: #fff0f0; color: #c62828; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .alert-error {
            background: #fff0f0; color: #c62828; border: 1px solid #ffcdd2;
            border-radius: 8px; padding: 9px 13px; font-size: 12px; margin-bottom: 14px;
        }

        /* Delete confirm */
        .confirm-card {
            background: white; border-radius: 14px; padding: 32px 28px;
            width: 90%; max-width: 380px; text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
        }
        .confirm-icon { font-size: 38px; color: #c62828; margin-bottom: 12px; }
        .confirm-card h3 { font-size: 17px; font-weight: 700; color: #222; margin-bottom: 8px; }
        .confirm-card p { font-size: 13px; color: #666; margin-bottom: 22px; line-height: 1.5; }
        .confirm-btns { display: flex; gap: 10px; justify-content: center; }
        .btn-del { padding: 11px 26px; background: #c62828; color: white; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; }
        .btn-del:hover { background: #b71c1c; }
            /* ── Plot details panel (right side, between the zoom buttons and the legend) ── */
        .plot-panel { position: absolute; top: 132px; right: 14px; bottom: 110px; width: 380px; max-width: calc(100% - 300px);
            z-index: 450; background: white; border-radius: 12px; box-shadow: 0 6px 28px rgba(0,0,0,0.22);
            display: none; flex-direction: column; overflow: hidden; }
        .plot-panel.open { display: flex; animation: ppIn .16s ease-out; }
        @keyframes ppIn { from { opacity: 0; transform: translateX(12px); } to { opacity: 1; transform: none; } }
        .pp-head { padding: 13px 14px 11px; border-bottom: 1px solid #eef0f4; display: flex; gap: 10px; align-items: flex-start; }
        .pp-swatch { width: 12px; height: 12px; border-radius: 3px; margin-top: 4px; flex-shrink: 0; }
        .pp-title { font-size: 15px; font-weight: 800; color: #1a2744; line-height: 1.25; }
        .pp-sub { font-size: 12px; color: #888; margin-top: 2px; }
        .pp-x { margin-left: auto; background: #f2f3f7; border: none; border-radius: 7px; width: 28px; height: 28px; cursor: pointer; color: #555; flex-shrink: 0; }
        .pp-x:hover { background: #e4e6ee; }
        .pp-body { overflow-y: auto; padding: 4px 14px 14px; flex: 1; }
        .pp-chips { display: flex; gap: 6px; flex-wrap: wrap; margin: 10px 0 2px; }
        .pp-chip { font-size: 10.5px; font-weight: 700; padding: 3px 8px; border-radius: 10px; background: #eef2fb; color: #1a2744; }
        .pp-sec { font-size: 10.5px; font-weight: 800; color: #9aa0ad; text-transform: uppercase; letter-spacing: .5px; margin: 14px 0 6px; }
        .pp-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 12px; }
        .pp-grid div { font-size: 12.5px; color: #222; font-weight: 600; line-height: 1.35; word-break: break-word; }
        .pp-grid small { display: block; font-size: 10.5px; color: #999; font-weight: 600; text-transform: uppercase; letter-spacing: .3px; }
        .pp-grid .wide { grid-column: 1 / -1; }
        .pp-notes { font-size: 12.5px; color: #444; background: #f8f9fb; border-radius: 8px; padding: 8px 10px; white-space: pre-wrap; }
        .pp-att { display: flex; gap: 10px; align-items: center; padding: 8px; border: 1px solid #eef0f4; border-radius: 9px; margin-bottom: 6px; text-decoration: none; color: inherit; }
        .pp-att:hover { border-color: #c5cde3; background: #f8f9fc; }
        .pp-thumb { width: 46px; height: 46px; border-radius: 6px; background: #eef2fb; display: flex; align-items: center; justify-content: center; color: #1a2744; font-size: 18px; flex-shrink: 0; overflow: hidden; }
        .pp-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .pp-att-name { font-size: 12.5px; font-weight: 700; color: #1a2744; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .pp-att-meta { font-size: 11px; color: #999; }
        .pp-att-rem { font-size: 11.5px; color: #555; margin-top: 2px; }
        .pp-flag { font-size: 10px; font-weight: 800; color: #c62828; background: #ffebee; border-radius: 8px; padding: 1px 6px; margin-left: 4px; }
        .pp-actions { display: flex; gap: 6px; flex-wrap: wrap; padding: 10px 14px; border-top: 1px solid #eef0f4; background: #fafbfd; }
        .pp-btn { flex: 1; min-width: 100px; padding: 8px 10px; border-radius: 7px; border: none; font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none; text-align: center; font-family: inherit; }
        .pp-primary { background: #1a2744; color: white; } .pp-ghost { background: white; color: #1a2744; border: 1px solid #d6dbe8; }
        .pp-danger { background: #ffebee; color: #c62828; }
        .pp-empty { font-size: 12.5px; color: #aaa; padding: 6px 0; }
        @media (max-width: 900px) { .plot-panel { left: 14px; width: auto; max-width: none; top: auto; bottom: 14px; height: 55%; } }
        .map-area .leaflet-top { top: 52px; }   /* keep the zoom buttons below the title bar */
        /* ── Landmarks ── */
        .lm-add-btn { display: inline-flex; align-items: center; gap: 6px; padding: 5px 11px; border-radius: 16px; border: 1.5px solid #7b1fa2;
            background: white; color: #7b1fa2; font-size: 12px; font-weight: 700; cursor: pointer; font-family: inherit; }
        .lm-add-btn:hover { background: #f3e5f5; }
        .lm-add-btn.on { background: #7b1fa2; color: white; }
        .lm-hint { position: absolute; top: 64px; left: 50%; transform: translateX(-50%); z-index: 460; background: #1a2744; color: white;
            font-size: 12.5px; font-weight: 600; padding: 8px 14px; border-radius: 18px; box-shadow: 0 3px 12px rgba(0,0,0,.25); display: none; }
        .lm-hint.show { display: block; }
        .lm-hint button { margin-left: 10px; background: rgba(255,255,255,.18); color: white; border: none; border-radius: 10px; padding: 2px 9px; cursor: pointer; font-size: 11.5px; font-family: inherit; }
        .map-picking .leaflet-container, .map-picking #map { cursor: crosshair !important; }
        .lm-marker { width: 26px; height: 26px; border-radius: 50% 50% 50% 0; transform: rotate(-45deg); display: flex; align-items: center; justify-content: center;
            border: 2px solid white; box-shadow: 0 2px 6px rgba(0,0,0,.35); }
        .lm-marker i { transform: rotate(45deg); color: white; font-size: 11px; }
        .lm-marker.sel { outline: 3px solid #ff6d00; }
        .lm-near { display: flex; justify-content: space-between; gap: 8px; font-size: 12.5px; padding: 6px 8px; border: 1px solid #eef0f4; border-radius: 8px; margin-bottom: 5px; cursor: pointer; }
        .lm-near:hover { background: #f8f9fc; border-color: #c5cde3; }
        .lm-near b { color: #1a2744; } .lm-near span { color: #999; white-space: nowrap; }
</style>
</head>
<body>

    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="logo-section">
            <img src="{{ asset('images/Darlandicon.png') }}" alt="Land GIS">
        </div>
        <nav class="nav-menu">
            <a href="/dashboard" class="nav-item"><i class="fas fa-home"></i><span>Dashboard</span></a>
            <a href="/map-viewer" class="nav-item active"><i class="fas fa-map"></i><span>Map Viewer</span></a>
            <a href="/land-records" class="nav-item"><i class="fas fa-file-alt"></i><span>Land Records</span></a>
        </nav>
        <div class="logout-section">
            <a href="/logout" class="logout-btn">
                <i class="fas fa-sign-out-alt"></i><span>Log Out</span>
            </a>
        </div>
    </aside>

    <!-- Main -->
    <div class="main-content">

        <!-- Top bar -->
        <div class="top-bar">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" class="search-input" id="topSearch"
                       placeholder="Search surveys, owners or landmarks..."
                       oninput="handleTopSearch(this.value)"
                       autocomplete="off">
            </div>
            <div class="top-right">
                <i class="fas fa-bell bell-icon"></i>
                <a href="/profile" class="user-chip" style="text-decoration:none;cursor:pointer">
                    <div class="user-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</div>
                    <div>
                        <div class="user-name">{{ auth()->user()->name }}</div>
                        <div class="user-role-label">{{ strtoupper(auth()->user()->role) }}</div>
                    </div>
                </a>
            </div>
        </div>

        <!-- Map area -->
        <div class="map-area">

            <!-- Title + layer switcher bar -->
            <div class="map-title-bar">
                <span><i class="fas fa-map" style="color:#1a2744;font-size:15px"></i> Mapa Viewer</span>
                <div class="layer-chips">
                    <button type="button" class="lm-add-btn" id="lmAddBtn" onclick="toggleAddLandmark()" title="Place a landmark on the map"><i class="fas fa-map-pin"></i> Add landmark</button>
                    <div class="layer-chip active" id="chip-satellite" onclick="switchLayer('satellite')">Satellite</div>
                    <div class="layer-chip" id="chip-street" onclick="switchLayer('street')">Street</div>
                    <div class="layer-chip" id="chip-topo" onclick="switchLayer('topo')">Topo</div>
                </div>
            </div>

            <!-- Survey search dropdown -->
            <div class="search-panel" id="searchPanel">
                <div class="search-panel-header">Surveys</div>
                <div class="search-panel-list" id="searchList"></div>
            </div>

            <!-- Map -->
            <div id="map"></div>
            <div class="lm-hint" id="lmHint"><i class="fas fa-crosshairs"></i> Click the map where the landmark is <button type="button" onclick="cancelAddLandmark()">Cancel</button></div>

            <!-- Loading indicator -->
            <div class="map-loader" id="mapLoader">
                <div class="spinner"></div> Loading surveys…
            </div>

            <!-- Bottom stats -->
            <div class="map-stats" id="mapStats" style="display:none">
                <div class="stat-item">
                    <div class="stat-item-num" id="statSurveys">0</div>
                    <div class="stat-item-lbl">Surveys</div>
                </div>
                <div class="stat-item">
                    <div class="stat-item-num" id="statLots">0</div>
                    <div class="stat-item-lbl">Lots</div>
                </div>
                <div class="stat-item">
                    <div class="stat-item-num" id="statHa">0</div>
                    <div class="stat-item-lbl">Hectares</div>
                </div>
            </div>

            <!-- Plot details: opens in a corner when a plot is clicked, without covering the map -->
            <div class="plot-panel" id="plotPanel" aria-live="polite">
                <div class="pp-head">
                    <div class="pp-swatch" id="ppSwatch"></div>
                    <div style="min-width:0"><div class="pp-title" id="ppTitle"></div><div class="pp-sub" id="ppSub"></div></div>
                    <button class="pp-x" onclick="closePlotPanel()" title="Close (Esc)"><i class="fas fa-times"></i></button>
                </div>
                <div class="pp-body" id="ppBody"></div>
                <div class="pp-actions" id="ppActions"></div>
            </div>
            <!-- Legend -->
            <div class="map-legend">
                <div class="legend-title">Map Legend</div>
                <div class="legend-row"><div class="legend-dot" style="background:#2979ff"></div>Survey boundary</div>
                <div class="legend-row"><div class="legend-dot" style="background:#43a047"></div>Individual lot</div>
                <div class="legend-row"><div class="legend-dot" style="background:#7b1fa2"></div>Landmark</div>
                <div class="legend-row"><div class="legend-dot" style="background:#e53935"></div>Barangay pin</div>
            </div>

        </div><!-- /map-area -->
    </div><!-- /main-content -->

    <!-- Edit lot modal -->
    <div class="overlay" id="editModal">
        <div class="modal-card">
            <h3>Edit Lot</h3>
            <div class="sub" id="editSubtitle">Update lot information</div>
            <div class="alert-error" id="editError" style="display:none"></div>
            <form id="editForm" onsubmit="submitEdit(event)">
                <input type="hidden" id="editLotId">
                <div class="form-grid">
                    <div class="form-row">
                        <label>Lot Number</label>
                        <input type="number" id="editLotNumber" min="1" required>
                    </div>
                    <div class="form-row">
                        <label>Owner Name</label>
                        <input type="text" id="editOwnerName" required>
                    </div>
                </div>
                <div class="form-row">
                    <label>Notes</label>
                    <textarea id="editNotes" placeholder="Additional notes…"></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-ghost" onclick="closeEdit()">Cancel</button>
                    <button type="submit" class="btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Add landmark modal -->
    <div class="overlay" id="lmModal">
        <div class="modal-card">
            <h3>Add Landmark</h3>
            <div class="sub" id="lmCoords"></div>
            <div class="alert-error" id="lmError" style="display:none"></div>
            <form onsubmit="saveLandmark(event)">
                <div class="form-row">
                    <label>Name</label>
                    <input type="text" id="lmName" maxlength="200" required placeholder="e.g. Barangay hall, irrigation canal, chapel">
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label>Type</label>
                        <select id="lmType">
                            <option value="landmark">Landmark</option>
                            <option value="barangay">Barangay</option>
                            <option value="other">Other location</option>
                        </select>
                    </div>
                    <div class="form-row">
                        <label>Municipality</label>
                        <input type="text" id="lmMuni" maxlength="100" required list="lmMuniList" placeholder="Municipality">
                        <datalist id="lmMuniList"></datalist>
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn-ghost" onclick="closeLandmarkModal()">Cancel</button>
                    <button type="submit" class="btn-primary" id="lmSave">Save Landmark</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete lot confirm modal -->
    <div class="overlay" id="deleteModal">
        <div class="confirm-card">
            <div class="confirm-icon"><i class="fas fa-trash-alt"></i></div>
            <h3>Remove This Lot?</h3>
            <p>This will permanently delete the lot. This action cannot be undone.</p>
            <div class="confirm-btns">
                <button class="btn-ghost" onclick="closeDelete()">Cancel</button>
                <button class="btn-del" onclick="confirmDelete()">Delete</button>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const CSRF       = '{{ csrf_token() }}';
        const IS_ADMIN   = {{ auth()->user()->role === 'admin' ? 'true' : 'false' }};
        const USER_ID    = {{ auth()->id() }};

        // ── Tile layers ──────────────────────────────────────────
        const layers = {
            satellite: L.tileLayer(
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
                { attribution: 'Tiles &copy; Esri', maxZoom: 20 }
            ),
            street: L.tileLayer(
                'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                { attribution: '© OpenStreetMap', maxZoom: 19 }
            ),
            topo: L.tileLayer(
                'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png',
                { attribution: '© OpenTopoMap', maxZoom: 17 }
            ),
        };

        // ── Map init ─────────────────────────────────────────────
        const map = L.map('map', {
            center: [15.9754, 120.5701],
            zoom: 15,
            zoomControl: false,
            layers: [layers.satellite],
        });

        // Put zoom control top-right
        L.control.zoom({ position: 'topright' }).addTo(map);
        // Clicking the map places a landmark while adding one; otherwise it closes the details panel
        map.on('click', e => { if (addingLandmark) openLandmarkModal(e.latlng); else closePlotPanel(); });

        let currentLayer = 'satellite';

        function switchLayer(name) {
            map.removeLayer(layers[currentLayer]);
            map.addLayer(layers[name]);
            currentLayer = name;
            document.querySelectorAll('.layer-chip').forEach(c => c.classList.remove('active'));
            document.getElementById('chip-' + name).classList.add('active');
        }

        // ── Survey data ──────────────────────────────────────────
        let allSurveys = [];
        const surveyLayers = {};   // id → { boundary, lots: [layer...], data }

        // Palette for surveys (cycle through)
        const SURVEY_COLORS = [
            '#2979ff','#00897b','#e53935','#f57c00','#6d4c41',
            '#1e88e5','#43a047','#8e24aa','#00acc1','#d81b60'
        ];

        function surveyColor(index) {
            return SURVEY_COLORS[index % SURVEY_COLORS.length];
        }

        async function loadSurveys() {
            try {
                const res = await fetch('/api/surveys', {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF }
                });
                allSurveys = await res.json();
                renderSurveys();
            } catch (e) {
                console.error('Failed to load surveys:', e);
            } finally {
                document.getElementById('mapLoader').style.display = 'none';
                document.getElementById('mapStats').style.display = 'flex';
            }
        }

        function renderSurveys() {
            closePlotPanel();   // layers are redrawn, so the open plot's highlight would be stale
            // Clear existing
            Object.values(surveyLayers).forEach(s => {
                s.lots.forEach(l => map.removeLayer(l));
                if (s.boundary) map.removeLayer(s.boundary);
                if (s.label) map.removeLayer(s.label);
            });
            Object.keys(surveyLayers).forEach(k => delete surveyLayers[k]);

            let totalLots = 0;
            let totalArea = 0;

            allSurveys.forEach((survey, si) => {
                const color = surveyColor(si);
                const lotLayers = [];

                (survey.lots || []).forEach((lot, li) => {
                    let polygons;
                    try { polygons = JSON.parse(lot.polygons); } catch(e) { return; }
                    if (!polygons || !polygons.length) return;

                    polygons.forEach(poly => {
                        if (!poly || poly.length < 3) return;
                        const latlngs = poly.map(p => Array.isArray(p) ? [p[0], p[1]] : [p.lat, p.lng]);

                        const layer = L.polygon(latlngs, {
                            color:       color,
                            fillColor:   color,
                            fillOpacity: 0.18,
                            weight:      1.5,
                        });

                        // Clicking a plot opens its details in the corner panel
                        layer.on('click', function(e) { L.DomEvent.stopPropagation(e); openPlotPanel(survey, lot, layer, color); });

                        layer.on('mouseover', function() {
                            this.setStyle({ fillOpacity: 0.36, weight: 2.5 });
                        });
                        layer.on('mouseout', function() {
                            if (this !== selectedPlotLayer) this.setStyle({ fillOpacity: 0.18, weight: 1.5 });
                        });

                        layer.addTo(map);
                        lotLayers.push(layer);
                    });

                    totalLots++;
                    totalArea += parseFloat(lot.area || 0);
                });

                // Survey boundary (convex hull approximation — just bounding box of all lot points)
                if (lotLayers.length > 0) {
                    try {
                        const bounds = L.featureGroup(lotLayers).getBounds();
                        const boundary = L.rectangle(bounds, {
                            color: color,
                            fillOpacity: 0,
                            weight: 2,
                            dashArray: '5 4',
                        }).addTo(map);

                        // LSN label at center
                        const center = bounds.getCenter();
                        const label = L.marker(center, {
                            icon: L.divIcon({
                                className: '',
                                html: `<div style="
                                    background: ${color};
                                    color: white;
                                    font-size: 10px;
                                    font-weight: 700;
                                    padding: 2px 7px;
                                    border-radius: 4px;
                                    white-space: nowrap;
                                    box-shadow: 0 1px 4px rgba(0,0,0,0.25);
                                ">${survey.lsn}</div>`,
                                iconAnchor: [30, 10],
                            }),
                            interactive: false,
                            zIndexOffset: -100,
                        }).addTo(map);

                        surveyLayers[survey.id] = { boundary, lots: lotLayers, label, data: survey };
                    } catch(e) {
                        surveyLayers[survey.id] = { lots: lotLayers, boundary: null, label: null, data: survey };
                    }
                }
            });

            // Update stats
            document.getElementById('statSurveys').textContent = allSurveys.length;
            document.getElementById('statLots').textContent = totalLots;
            document.getElementById('statHa').textContent = (totalArea / 10000).toFixed(1);

            // Fit map to all layers if we have data
            if (Object.keys(surveyLayers).length > 0) {
                const allLayers = Object.values(surveyLayers).flatMap(s => s.lots);
                if (allLayers.length > 0) {
                    try { map.fitBounds(L.featureGroup(allLayers).getBounds(), { padding: [40, 40] }); } catch(e) {}
                }
            }
        }

        function buildPopup(survey, lot, canEdit) {
            return `<div class="survey-popup">
                <div class="popup-meta">Land ID</div>
                <div class="popup-val">${escHtml(survey.lsn)} – Lot ${lot.lot_number}</div>
                <div class="popup-meta">Owner on</div>
                <div class="popup-val small">${escHtml(lot.owner_name)}</div>
                ${canEdit ? `<div class="popup-actions">
                    <button class="popup-btn popup-edit" onclick="openEdit(${lot.id}, ${lot.lot_number}, '${escJs(lot.owner_name)}', '${escJs(lot.notes || '')}', '${escJs(survey.lsn)}')">Edit</button>
                    <button class="popup-btn popup-delete" onclick="openDelete(${lot.id})">Delete</button>
                </div>` : ''}
            </div>`;
        }

        // ── Plot details panel ───────────────────────────────────
        let selectedPlotLayer = null;
        let selectedPlotColor = null;
        let plotPanelToken = 0;

        function fmtNum(n, d = 0) { return Number(n || 0).toLocaleString(undefined, { maximumFractionDigits: d }); }
        function fmtDate(s) { if (!s) return '—'; const d = new Date(s); return isNaN(d) ? s : d.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' }); }
        function landTypeLabel(t) { return t ? t.charAt(0).toUpperCase() + t.slice(1).replace(/_/g, ' ') : '—'; }

        function openPlotPanel(survey, lot, layer, color) {
            // Highlight the chosen plot, restore the previous one
            if (selectedPlotLayer && selectedPlotLayer !== layer) selectedPlotLayer.setStyle({ color: selectedPlotColor, fillOpacity: 0.18, weight: 1.5 });
            selectedPlotLayer = layer; selectedPlotColor = color;
            layer.setStyle({ color: '#ff6d00', fillOpacity: 0.38, weight: 3.5 });
            layer.bringToFront();

            const lots    = survey.lots || [];
            const parent  = lot.parent_lot_id ? lots.find(l => l.id === lot.parent_lot_id) : null;
            const kids    = lots.filter(l => l.parent_lot_id === lot.id);
            const areaHa  = (parseFloat(lot.area || 0) / 10000).toFixed(4);
            const status  = survey.status ? survey.status.replace(/_/g, ' ') : null;

            document.getElementById('ppSwatch').style.background = color;
            document.getElementById('ppTitle').textContent = survey.lsn + ' · Lot ' + lot.lot_number;
            document.getElementById('ppSub').textContent   = (lot.owner_name || 'No owner yet') + (survey.municipality ? ' · ' + survey.municipality : '');

            document.getElementById('ppBody').innerHTML = `
                <div class="pp-chips">
                    <span class="pp-chip">${escHtml(landTypeLabel(lot.land_type))}</span>
                    ${lot.is_divided || kids.length ? `<span class="pp-chip" style="background:#fff3e0;color:#e65100">Divided into ${kids.length}</span>` : ''}
                    ${parent ? `<span class="pp-chip" style="background:#f3e5f5;color:#7b1fa2">Sub-lot of Lot ${escHtml(parent.lot_number)}</span>` : ''}
                    ${status ? `<span class="pp-chip" style="background:#e8f5e9;color:#2e7d32">${escHtml(status)}</span>` : ''}
                    <span class="pp-chip" id="ppAttCount"><i class="fas fa-paperclip"></i> ${lot.attachment_count ?? 0}</span>
                </div>

                <div class="pp-sec">Plot</div>
                <div class="pp-grid">
                    <div><small>Lot owner</small>${escHtml(lot.owner_name || '—')}</div>
                    <div><small>Lot number</small>${escHtml(lot.lot_number)}</div>
                    <div><small>Area</small>${fmtNum(lot.area, 2)} sqm</div>
                    <div><small>Hectares</small>${areaHa} ha</div>
                    <div><small>Land type</small>${escHtml(landTypeLabel(lot.land_type))}</div>
                    <div><small>Added</small>${fmtDate(lot.created_at)}</div>
                    ${lot.divided_at ? `<div class="wide"><small>Divided</small>${fmtDate(lot.divided_at)}</div>` : ''}
                </div>
                ${lot.notes ? `<div class="pp-sec">Notes</div><div class="pp-notes">${escHtml(lot.notes)}</div>` : ''}

                <div class="pp-sec">Land record</div>
                <div class="pp-grid">
                    <div><small>LSN</small>${escHtml(survey.lsn)}</div>
                    <div><small>Original owner</small>${escHtml(survey.original_owner || '—')}</div>
                    <div><small>Municipality</small>${escHtml(survey.municipality || '—')}</div>
                    <div><small>Date registered</small>${fmtDate(survey.date_registered)}</div>
                    <div><small>Lots in record</small>${fmtNum(survey.lot_count)}</div>
                    <div><small>Record area</small>${fmtNum(survey.total_area, 2)} sqm</div>
                </div>
                ${survey.notes ? `<div class="pp-notes" style="margin-top:8px">${escHtml(survey.notes)}</div>` : ''}

                <div class="pp-sec">Attachments</div>
                <div id="ppAtt"><div class="pp-empty"><i class="fas fa-spinner fa-spin"></i> Loading…</div></div>`;

            document.getElementById('ppActions').innerHTML = `
                <a class="pp-btn pp-primary" href="/land-records/${survey.id}?lot=${lot.id}"><i class="fas fa-up-right-from-square"></i> Open record</a>
                <button class="pp-btn pp-ghost" onclick="zoomToPlot()"><i class="fas fa-crosshairs"></i> Zoom to plot</button>
                ${IS_ADMIN ? `<button class="pp-btn pp-ghost" onclick="openEdit(${lot.id}, ${lot.lot_number}, '${escJs(lot.owner_name)}', '${escJs(lot.notes || '')}', '${escJs(survey.lsn)}')"><i class="fas fa-pen"></i> Edit</button>
                <button class="pp-btn pp-danger" onclick="openDelete(${lot.id})"><i class="fas fa-trash"></i> Delete</button>` : ''}`;

            document.getElementById('plotPanel').classList.add('open');
            loadPlotAttachments(lot.id);
        }

        async function loadPlotAttachments(lotId) {
            const token = ++plotPanelToken;   // ignore answers for a plot that is no longer open
            const box = document.getElementById('ppAtt');
            try {
                const res = await fetch('/api/lots/' + lotId + '/attachments', { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF } });
                const atts = (await res.json()).attachments || [];
                if (token !== plotPanelToken) return;
                const cnt = document.getElementById('ppAttCount'); if (cnt) cnt.innerHTML = '<i class="fas fa-paperclip"></i> ' + atts.length;
                if (!atts.length) { box.innerHTML = '<div class="pp-empty">No files attached to this plot.</div>'; return; }
                box.innerHTML = atts.map(a => {
                    const url = '/api/attachments/' + a.id + '/download';
                    const isImg = (a.mime_type || '').startsWith('image/');
                    const icon = (a.mime_type || '').includes('pdf') ? 'fa-file-pdf' : (/(word|document)/.test(a.mime_type || '') ? 'fa-file-word' : (/(sheet|excel)/.test(a.mime_type || '') ? 'fa-file-excel' : 'fa-file'));
                    return `<a class="pp-att" href="${url}" target="_blank" rel="noopener" title="Open ${escHtml(a.name)}">
                        <div class="pp-thumb">${isImg ? `<img src="${url}" alt="" loading="lazy">` : `<i class="fas ${icon}"></i>`}</div>
                        <div style="min-width:0;flex:1">
                            <div class="pp-att-name">${escHtml(a.name)}${a.needs_correction ? '<span class="pp-flag">Needs correction</span>' : ''}</div>
                            <div class="pp-att-meta">${escHtml(a.size_label || '')}${a.created_at ? ' · ' + escHtml(a.created_at) : ''}</div>
                            ${a.remarks ? `<div class="pp-att-rem">${escHtml(a.remarks)}</div>` : ''}
                        </div></a>`;
                }).join('');
            } catch (e) {
                if (token === plotPanelToken) box.innerHTML = '<div class="pp-empty">Could not load the attachments.</div>';
            }
        }

        function zoomToPlot() {
            if (selectedPlotLayer) map.fitBounds(selectedPlotLayer.getBounds(), { padding: [60, 60], maxZoom: 19 });
        }

        function closePlotPanel() {
            document.getElementById('plotPanel').classList.remove('open');
            if (typeof clearPinSelection === 'function') clearPinSelection();
            if (selectedPlotLayer) selectedPlotLayer.setStyle({ color: selectedPlotColor, fillOpacity: 0.18, weight: 1.5 });
            selectedPlotLayer = null;
            plotPanelToken++;
        }
        document.addEventListener('keydown', e => {
            if (e.key !== 'Escape') return;
            if (document.getElementById('lmModal').classList.contains('show')) closeLandmarkModal();
            else if (addingLandmark) cancelAddLandmark();
            else closePlotPanel();
        });

        function escHtml(s) {
            return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
        }
        function escJs(s) {
            return String(s || '').replace(/\\/g,'\\\\').replace(/'/g,"\\'").replace(/"/g,'\\"');
        }

        // ── Top search ───────────────────────────────────────────
        function handleTopSearch(q) {
            const panel = document.getElementById('searchPanel');
            const list  = document.getElementById('searchList');
            if (!q.trim()) { panel.classList.remove('open'); return; }

            const term = q.toLowerCase();
            const matches = allSurveys.filter(s =>
                s.lsn.toLowerCase().includes(term) ||
                (s.original_owner || '').toLowerCase().includes(term) ||
                (s.lots || []).some(l => (l.owner_name || '').toLowerCase().includes(term))
            );
            const pinMatches = allPins.filter(p => (p.name || '').toLowerCase().includes(term)).slice(0, 8);

            if (!matches.length && !pinMatches.length) { panel.classList.remove('open'); return; }

            list.innerHTML = pinMatches.map(p => `
                <div class="search-panel-item" onclick="goToPin(${p.id})">
                    <div class="spi-lsn"><i class="fas fa-map-pin" style="color:${(LM_TYPES[p.pin_type] || LM_TYPES.other)[1]};margin-right:5px"></i>${escHtml(p.name)}</div>
                    <div class="spi-owner">${escHtml((LM_TYPES[p.pin_type] || LM_TYPES.other)[0])} · ${escHtml(p.municipality || '')}</div>
                </div>`).join('') + matches.map(s => `
                <div class="search-panel-item" onclick="zoomToSurvey(${s.id})">
                    <div class="spi-lsn">${escHtml(s.lsn)}</div>
                    <div class="spi-owner">${escHtml(s.original_owner)} · ${s.lot_count} lots</div>
                </div>
            `).join('');
            panel.classList.add('open');
        }

        function zoomToSurvey(id) {
            const entry = surveyLayers[id];
            if (!entry || !entry.lots.length) return;
            document.getElementById('searchPanel').classList.remove('open');
            document.getElementById('topSearch').value = '';
            try {
                map.fitBounds(L.featureGroup(entry.lots).getBounds(), { padding: [60, 60], maxZoom: 18 });
            } catch(e) {}
        }

        function goToPin(id) {
            document.getElementById('searchPanel').classList.remove('open');
            document.getElementById('topSearch').value = '';
            const m = pinMarkers[id];
            if (m) map.setView(m.getLatLng(), Math.max(map.getZoom(), 17));
            openPinPanel(id);
        }

        // Close search panel on outside click
        document.addEventListener('click', e => {
            if (!e.target.closest('#searchPanel') && !e.target.closest('#topSearch')) {
                document.getElementById('searchPanel').classList.remove('open');
            }
        });

        // ── Edit lot ─────────────────────────────────────────────
        let _deleteLotId = null;

        function openEdit(lotId, lotNum, ownerName, notes, lsn) {
            map.closePopup();
            document.getElementById('editLotId').value    = lotId;
            document.getElementById('editLotNumber').value = lotNum;
            document.getElementById('editOwnerName').value = ownerName;
            document.getElementById('editNotes').value     = notes;
            document.getElementById('editSubtitle').textContent = `Survey: ${lsn}`;
            document.getElementById('editError').style.display = 'none';
            document.getElementById('editModal').classList.add('show');
        }

        function closeEdit() {
            document.getElementById('editModal').classList.remove('show');
        }

        async function submitEdit(e) {
            e.preventDefault();
            const id    = document.getElementById('editLotId').value;
            const num   = document.getElementById('editLotNumber').value;
            const owner = document.getElementById('editOwnerName').value.trim();
            const notes = document.getElementById('editNotes').value.trim();
            const errDiv = document.getElementById('editError');

            try {
                const res  = await fetch(`/api/lots/${id}`, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({ lot_number: num, owner_name: owner, notes }),
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    closeEdit();
                    await loadSurveys();
                } else {
                    errDiv.textContent = data.message || 'Failed to save.';
                    errDiv.style.display = 'block';
                }
            } catch(err) {
                errDiv.textContent = 'Network error. Please try again.';
                errDiv.style.display = 'block';
            }
        }

        // ── Delete lot ───────────────────────────────────────────
        function openDelete(lotId) {
            map.closePopup();
            _deleteLotId = lotId;
            document.getElementById('deleteModal').classList.add('show');
        }

        function closeDelete() {
            document.getElementById('deleteModal').classList.remove('show');
            _deleteLotId = null;
        }

        async function confirmDelete() {
            if (!_deleteLotId) return;
            try {
                const res = await fetch(`/api/lots/${_deleteLotId}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                });
                closeDelete();
                if (res.ok) await loadSurveys();
            } catch(e) {}
        }

        // ── Landmarks (location pins) ────────────────────────────
        const LM_TYPES = { landmark: ['Landmark', '#7b1fa2', 'fa-landmark'], barangay: ['Barangay', '#e53935', 'fa-flag'], other: ['Other location', '#ff9800', 'fa-map-pin'] };
        let allPins = [];
        const pinMarkers = {};      // id → marker
        let selectedPinId = null;
        let addingLandmark = false;
        let pendingLatLng = null;

        function pinIcon(pin, selected) {
            const [, color, icon] = LM_TYPES[pin.pin_type] || LM_TYPES.other;
            return L.divIcon({ className: '', iconSize: [26, 26], iconAnchor: [13, 26],
                html: `<div class="lm-marker${selected ? ' sel' : ''}" style="background:${color}"><i class="fas ${icon}"></i></div>` });
        }

        async function loadPins() {
            try {
                const res = await fetch('/api/pins', { headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF } });
                allPins = (await res.json()).pins || [];
            } catch (e) { allPins = []; }
            renderPins();
        }

        function renderPins() {
            Object.values(pinMarkers).forEach(m => map.removeLayer(m));
            Object.keys(pinMarkers).forEach(k => delete pinMarkers[k]);
            allPins.forEach(pin => {
                const lat = parseFloat(pin.lat), lng = parseFloat(pin.lng);
                if (isNaN(lat) || isNaN(lng)) return;
                const m = L.marker([lat, lng], { icon: pinIcon(pin, pin.id === selectedPinId), title: pin.name, zIndexOffset: 500 });
                m.on('click', e => { L.DomEvent.stopPropagation(e); openPinPanel(pin.id); });
                m.addTo(map);
                pinMarkers[pin.id] = m;
            });
        }

        function toggleAddLandmark() { addingLandmark ? cancelAddLandmark() : startAddLandmark(); }
        function startAddLandmark() {
            addingLandmark = true;
            closePlotPanel();
            document.getElementById('lmAddBtn').classList.add('on');
            document.getElementById('lmHint').classList.add('show');
            document.querySelector('.map-area').classList.add('map-picking');
        }
        function cancelAddLandmark() {
            addingLandmark = false;
            document.getElementById('lmAddBtn').classList.remove('on');
            document.getElementById('lmHint').classList.remove('show');
            document.querySelector('.map-area').classList.remove('map-picking');
        }

        function openLandmarkModal(latlng) {
            pendingLatLng = latlng;
            cancelAddLandmark();
            // Suggest the municipality of the nearest land record
            const near = nearestSurveys(latlng.lat, latlng.lng, 1)[0];
            const munis = [...new Set(allSurveys.map(s => s.municipality).concat(allPins.map(p => p.municipality)).filter(Boolean))].sort();
            document.getElementById('lmMuniList').innerHTML = munis.map(m => `<option value="${escHtml(m)}">`).join('');
            document.getElementById('lmName').value = '';
            document.getElementById('lmType').value = 'landmark';
            document.getElementById('lmMuni').value = near && near.survey.municipality ? near.survey.municipality : '';
            document.getElementById('lmCoords').textContent = `Location: ${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
            document.getElementById('lmError').style.display = 'none';
            document.getElementById('lmModal').classList.add('show');
            setTimeout(() => document.getElementById('lmName').focus(), 50);
        }
        function closeLandmarkModal() { document.getElementById('lmModal').classList.remove('show'); pendingLatLng = null; }

        async function saveLandmark(e) {
            e.preventDefault();
            if (!pendingLatLng) return;
            const err = document.getElementById('lmError'), btn = document.getElementById('lmSave');
            btn.disabled = true;
            try {
                const res = await fetch('/api/pins', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    body: JSON.stringify({
                        name: document.getElementById('lmName').value.trim(),
                        municipality: document.getElementById('lmMuni').value.trim(),
                        pin_type: document.getElementById('lmType').value,
                        lat: pendingLatLng.lat, lng: pendingLatLng.lng,
                    }),
                });
                const data = await res.json();
                if (res.ok && data.success) {
                    closeLandmarkModal();
                    allPins.unshift(data.pin);
                    renderPins();
                    openPinPanel(data.pin.id);
                } else {
                    err.textContent = data.message || 'Could not save the landmark.';
                    err.style.display = 'block';
                }
            } catch (x) {
                err.textContent = 'Network error. Please try again.';
                err.style.display = 'block';
            } finally { btn.disabled = false; }
        }

        // Distance in metres between two points
        function metres(lat1, lng1, lat2, lng2) {
            const R = 6371000, r = Math.PI / 180;
            const a = Math.sin((lat2 - lat1) * r / 2) ** 2 + Math.cos(lat1 * r) * Math.cos(lat2 * r) * Math.sin((lng2 - lng1) * r / 2) ** 2;
            return 2 * R * Math.asin(Math.sqrt(a));
        }
        function fmtDist(m) { return m < 1000 ? Math.round(m) + ' m' : (m / 1000).toFixed(m < 10000 ? 1 : 0) + ' km'; }

        function nearestSurveys(lat, lng, n) {
            // Distance to the closest plot of each record; 0 when the point lies inside a plot's outline
            const pt = L.latLng(lat, lng);
            return Object.values(surveyLayers).map(s => {
                let best = Infinity;
                s.lots.forEach(layer => {
                    const b = layer.getBounds();
                    if (b.contains(pt)) { best = 0; return; }
                    const c = L.latLng(Math.min(Math.max(lat, b.getSouth()), b.getNorth()), Math.min(Math.max(lng, b.getWest()), b.getEast()));
                    best = Math.min(best, metres(lat, lng, c.lat, c.lng));
                });
                return isFinite(best) ? { survey: s.data, dist: best } : null;
            }).filter(Boolean).sort((a, b) => a.dist - b.dist).slice(0, n);
        }

        function openPinPanel(id) {
            const pin = allPins.find(p => p.id === id);
            if (!pin) return;
            closePlotPanel();
            selectedPinId = id;
            if (pinMarkers[id]) pinMarkers[id].setIcon(pinIcon(pin, true));
            const [typeLabel, color] = LM_TYPES[pin.pin_type] || LM_TYPES.other;
            const lat = parseFloat(pin.lat), lng = parseFloat(pin.lng);
            const near = nearestSurveys(lat, lng, 3);

            document.getElementById('ppSwatch').style.background = color;
            document.getElementById('ppTitle').textContent = pin.name;
            document.getElementById('ppSub').textContent = typeLabel + (pin.municipality ? ' · ' + pin.municipality : '');
            document.getElementById('ppBody').innerHTML = `
                <div class="pp-chips"><span class="pp-chip" style="background:${color}1f;color:${color}">${escHtml(typeLabel)}</span></div>
                <div class="pp-sec">Landmark</div>
                <div class="pp-grid">
                    <div class="wide"><small>Name</small>${escHtml(pin.name)}</div>
                    <div><small>Type</small>${escHtml(typeLabel)}</div>
                    <div><small>Municipality</small>${escHtml(pin.municipality || '—')}</div>
                    <div><small>Province</small>${escHtml(pin.province || 'Pangasinan')}</div>
                    <div><small>Coordinates</small>${lat.toFixed(6)}, ${lng.toFixed(6)}</div>
                    <div><small>Added by</small>${escHtml(pin.creator ? pin.creator.name : '—')}</div>
                    <div><small>Date added</small>${fmtDate(pin.created_at)}</div>
                </div>
                <div class="pp-sec">Nearest land records</div>
                ${near.length ? near.map(n => `<div class="lm-near" onclick="zoomToSurvey(${n.survey.id})"><b>${escHtml(n.survey.lsn)}</b><div style="flex:1;color:#666;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">${escHtml(n.survey.original_owner || '')}</div><span>${n.dist < 1 ? 'on this record' : fmtDist(n.dist)}</span></div>`).join('')
                              : '<div class="pp-empty">No land records on the map yet.</div>'}`;
            document.getElementById('ppActions').innerHTML = `
                <button class="pp-btn pp-primary" onclick="zoomToPin()"><i class="fas fa-crosshairs"></i> Zoom to landmark</button>
                <a class="pp-btn pp-ghost" href="https://www.google.com/maps?q=${lat},${lng}" target="_blank" rel="noopener"><i class="fas fa-location-arrow"></i> Google Maps</a>
                ${IS_ADMIN ? `<button class="pp-btn pp-danger" onclick="deletePin(${pin.id})"><i class="fas fa-trash"></i> Delete</button>` : ''}`;
            document.getElementById('plotPanel').classList.add('open');
        }

        function clearPinSelection() {
            if (selectedPinId === null) return;
            const pin = allPins.find(p => p.id === selectedPinId);
            if (pin && pinMarkers[pin.id]) pinMarkers[pin.id].setIcon(pinIcon(pin, false));
            selectedPinId = null;
        }

        function zoomToPin() {
            const m = pinMarkers[selectedPinId];
            if (m) map.setView(m.getLatLng(), Math.max(map.getZoom(), 18));
        }

        async function deletePin(id) {
            const pin = allPins.find(p => p.id === id);
            if (!pin || !confirm('Delete the landmark "' + pin.name + '"?')) return;
            try {
                const res = await fetch('/api/pins/' + id, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' } });
                if (!res.ok) { alert('Could not delete the landmark.'); return; }
                closePlotPanel();
                allPins = allPins.filter(p => p.id !== id);
                renderPins();
            } catch (e) { alert('Network error. Please try again.'); }
        }

        // ── Boot ─────────────────────────────────────────────────
        loadSurveys();
        loadPins();
    </script>
</body>
</html>
