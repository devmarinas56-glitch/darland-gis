<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\LandRecordsController;
use App\Http\Controllers\LandSurveyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AccomplishmentReportController;

Route::get('/', [\App\Http\Controllers\Auth\LoginController::class, 'showLoginForm'])->name('home.login');

// Debug route for Render
Route::get('/debug', function () {
    return response()->json([
        'app_key_set'    => !empty(config('app.key')),
        'db_connection'  => config('database.default'),
        'session_driver' => config('session.driver'),
        'session_secure' => config('session.secure'),
        'app_env'        => config('app.env'),
        'app_url'        => config('app.url'),
        'php_version'    => PHP_VERSION,
        'is_https'       => request()->isSecure(),
        'forwarded_proto'=> request()->header('X-Forwarded-Proto'),
        'session_id'     => session()->getId(),
        'auth_check'     => auth()->check(),
        'session_data'   => session()->all(),
        'trusted_proxies'=> config('trustedproxy.proxies'),
    ]);
});

// Diagnostic: check if admin user exists in DB
Route::get('/debug-users', function () {
    $users = \App\Models\User::select('id','name','email','role','username',
        \Illuminate\Support\Facades\DB::raw('LEFT(password,20) as password_prefix'))
        ->get();

    // Also test password verification directly
    $admin = \App\Models\User::where('email','admin@darland.com')->first();
    $hashTest = null;
    if ($admin) {
        $rawHash = \Illuminate\Support\Facades\DB::table('users')
            ->where('email','admin@darland.com')
            ->value('password');
        $hashTest = [
            'raw_hash_prefix' => substr($rawHash, 0, 30),
            'hash_length'     => strlen($rawHash),
            'verify_admin123' => \Illuminate\Support\Facades\Hash::check('admin123', $rawHash),
            'verify_via_model'=> \Illuminate\Support\Facades\Hash::check('admin123', $admin->password),
        ];
    }

    return response()->json([
        'count'     => $users->count(),
        'users'     => $users,
        'hash_test' => $hashTest,
    ]);
});

// Diagnostic: test auth attempt directly
Route::get('/debug-auth', function () {
    $email = request('email', 'admin@darland.com');
    $password = request('password', 'admin123');

    $user = \App\Models\User::where('email', $email)->first();
    if (!$user) {
        return response()->json(['error' => 'User not found']);
    }

    $rawHash = \Illuminate\Support\Facades\DB::table('users')->where('email', $email)->value('password');

    $result = [
        'user_found'       => true,
        'email'            => $user->email,
        'role'             => $user->role,
        'hash_prefix'      => substr($rawHash, 0, 30),
        'hash_length'      => strlen($rawHash),
        'verify_direct'    => \Illuminate\Support\Facades\Hash::check($password, $rawHash),
        'verify_model'     => \Illuminate\Support\Facades\Hash::check($password, $user->password),
        'auth_attempt'     => \Illuminate\Support\Facades\Auth::attempt(['email' => $email, 'password' => $password]),
        'auth_check_after' => auth()->check(),
    ];

    \Illuminate\Support\Facades\Auth::logout();

    return response()->json($result);
});
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::get('/logout', [LoginController::class, 'logout']);

// ── Monitoring portal (separate login/session guard) ─────────
Route::get('/monitoring/auto-login', function (\Illuminate\Http\Request $request) {
    $secret = env('MONITORING_AUTO_LOGIN_SECRET', '');
    $token  = $request->query('token', '');
    $ts     = (int) $request->query('ts', 0);

    if (!$secret || !$token || abs(time() - $ts) > 60) {
        return redirect()->route('monitoring.login');
    }

    $expected = hash_hmac('sha256', 'monitoring|' . $ts, $secret);
    if (!hash_equals($expected, $token)) {
        return redirect()->route('monitoring.login');
    }

    $user = \App\Models\User::where('role', 'monitoring')->first();
    if (!$user) {
        return redirect()->route('monitoring.login');
    }

    \Illuminate\Support\Facades\Auth::login($user, true);
    $request->session()->regenerate();

    return redirect()->route('monitoring.overview');
})->name('monitoring.auto-login');

Route::get('/monitoring/login',  [\App\Http\Controllers\MonitoringController::class, 'showLogin'])->name('monitoring.login');
Route::post('/monitoring/login', [\App\Http\Controllers\MonitoringController::class, 'login'])->name('monitoring.login.post');
Route::get('/monitoring/logout', [\App\Http\Controllers\MonitoringController::class, 'logout'])->name('monitoring.logout');
Route::middleware(['auth'])->prefix('monitoring')->name('monitoring.')->group(function () {
    Route::get('/',          [\App\Http\Controllers\MonitoringController::class, 'overview'])->name('overview');
    Route::get('/parcels',   [\App\Http\Controllers\MonitoringController::class, 'parcels'])->name('parcels');
    Route::get('/activity',  [\App\Http\Controllers\MonitoringController::class, 'activity'])->name('activity');
    Route::get('/reports',       [\App\Http\Controllers\MonitoringController::class, 'reports'])->name('reports');
    Route::get('/analytics',     [\App\Http\Controllers\MonitoringController::class, 'analytics'])->name('analytics');
    Route::get('/land-report',   [\App\Http\Controllers\MonitoringController::class, 'generateReport'])->name('land-report');
    Route::get('/file-management',  [\App\Http\Controllers\MonitoringController::class, 'fileManagement'])->name('file-management');
    Route::get('/fm-overview',      [\App\Http\Controllers\MonitoringController::class, 'fmOverview'])->name('fm-overview');
    Route::get('/fm-files',         [\App\Http\Controllers\MonitoringController::class, 'fmFiles'])->name('fm-files');
    Route::get('/fm-documents',     [\App\Http\Controllers\MonitoringController::class, 'fmDocuments'])->name('fm-documents');
    Route::get('/fm-activity',      [\App\Http\Controllers\MonitoringController::class, 'fmActivity'])->name('fm-activity');
    Route::get('/fm-reports',       [\App\Http\Controllers\MonitoringController::class, 'fmReports'])->name('fm-reports');
    // Admin accounts of both systems (monitoring adds or removes them)
    Route::get('/admins',                   [\App\Http\Controllers\MonitoringAdminController::class, 'index'])->name('admins');
    Route::post('/admins',                  [\App\Http\Controllers\MonitoringAdminController::class, 'store'])->name('admins.store');
    Route::delete('/admins/{system}/{id}',  [\App\Http\Controllers\MonitoringAdminController::class, 'destroy'])->whereIn('system', ['gis', 'fm'])->whereNumber('id')->name('admins.destroy');
    Route::get('/fm-analytics',     [\App\Http\Controllers\MonitoringController::class, 'fmAnalytics'])->name('fm-analytics');
    Route::get('/fm-system',        [\App\Http\Controllers\MonitoringController::class, 'fmSystem'])->name('fm-system');
});
// Registration disabled — admin creates accounts
// Route::get('/register', ...)

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function() {
        $surveys      = \App\Models\LandSurvey::with('lots')->orderBy('lsn')->get();
        $totalLots    = \App\Models\SurveyLot::count();
        $totalSurveys = $surveys->count();
        $totalAreaSqm = \App\Models\SurveyLot::sum('area');
        $totalAreaHa  = round($totalAreaSqm / 10000, 4);

        // Surveys per municipality (top 10)
        $byMunicipality = \App\Models\LandSurvey::selectRaw(
            "COALESCE(NULLIF(municipality, ''), 'Unknown') as municipality, count(*) as count"
        )->groupByRaw("COALESCE(NULLIF(municipality, ''), 'Unknown')")
         ->orderByDesc('count')->limit(10)->get();

        // All plot owners (from survey_lots), with their lot count and total area
        $plotOwners = \App\Models\SurveyLot::selectRaw(
            'owner_name, count(*) as lot_count, sum(area) as total_area'
        )->groupBy('owner_name')
         ->orderByDesc('lot_count')
         ->limit(50)
         ->get();

        // All survey records with their lot list for the full table
        $allSurveys = $surveys;

        // Lots added per month (last 12 months)
        $lotsPerMonth = \App\Models\SurveyLot::selectRaw(
            "TO_CHAR(created_at, 'Mon YYYY') as month_label,
             DATE_TRUNC('month', created_at) as month_start,
             count(*) as lot_count"
        )->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
         ->groupByRaw("TO_CHAR(created_at, 'Mon YYYY'), DATE_TRUNC('month', created_at)")
         ->orderBy('month_start')
         ->get();

        // Surveys by date registered
        $surveysByMonth = \App\Models\LandSurvey::selectRaw(
            "TO_CHAR(created_at, 'Mon YYYY') as month_label,
             DATE_TRUNC('month', created_at) as month_start,
             count(*) as survey_count"
        )->where('created_at', '>=', now()->subMonths(11)->startOfMonth())
         ->groupByRaw("TO_CHAR(created_at, 'Mon YYYY'), DATE_TRUNC('month', created_at)")
         ->orderBy('month_start')
         ->get();

        // Attachment count
        $totalAttachments = \App\Models\SurveyAttachment::count();

        $recentSurveys = $surveys->take(10);

        return view('dashboard.index', compact(
            'totalLots', 'totalSurveys', 'totalAreaSqm', 'totalAreaHa',
            'byMunicipality', 'plotOwners', 'allSurveys', 'recentSurveys',
            'lotsPerMonth', 'surveysByMonth', 'totalAttachments'
        ));
    })->name('dashboard');
    // Submit Report & My Reports
    Route::get('/submit-report', [AccomplishmentReportController::class, 'submitForm'])->name('submit-report');
    Route::get('/my-reports',    [AccomplishmentReportController::class, 'myReports'])->name('my-reports');
    Route::get('/my-reports/{year}/{month}', [AccomplishmentReportController::class, 'monthDetail'])
         ->name('my-reports.month')
         ->where(['year' => '[0-9]{4}', 'month' => '[0-9]{1,2}']);
    Route::post('/api/reports',  [AccomplishmentReportController::class, 'store'])->name('api.reports.store');

    Route::get('/map-viewer', fn() => view('map.viewer'))->name('map.viewer');
    // Land records: a list to choose from, a workspace to add a record, and one page per record
    Route::get('/land-records', [LandSurveyController::class, 'index'])->name('land-records.index');
    Route::get('/land-records/new', [LandSurveyController::class, 'create'])->name('land-records.create');
    Route::get('/land-records/{survey}', [LandSurveyController::class, 'record'])->whereNumber('survey')->name('land-records.show');
    // The record's plotting map (lots, reshape, divide) on its own page
    Route::get('/land-records/{survey}/map', [LandSurveyController::class, 'recordMap'])->whereNumber('survey')->name('land-records.map');
    Route::get('/plotting-map', fn() => redirect()->route('land-records.create'))->name('plotting-map');
    // One plot's own page: its details, map and files
    Route::get('/land-records/{survey}/plots/{lot}', [LandSurveyController::class, 'plot'])->whereNumber(['survey', 'lot'])->name('land-records.plot');
    Route::get('/add-record', fn() => redirect('/land-records/new'))->name('add-record');

    // Analytics — removed from here, now lives under /monitoring/analytics
    // Profile routes
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::post('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Land Survey API routes
    Route::get('/api/surveys', [LandSurveyController::class, 'apiSurveys'])->name('api.surveys');
    Route::post('/api/surveys', [LandSurveyController::class, 'store'])->name('api.surveys.store');
    Route::get('/api/surveys/{survey}', [LandSurveyController::class, 'show'])->name('api.surveys.show');
    Route::put('/api/surveys/{survey}', [LandSurveyController::class, 'update'])->name('api.surveys.update');
    Route::delete('/api/surveys/{survey}', [LandSurveyController::class, 'destroy'])->name('api.surveys.destroy');
    Route::put('/api/lots/{lot}', [LandSurveyController::class, 'updateLot'])->name('api.lots.update');
    Route::post('/api/lots/{lot}/divide', [LandSurveyController::class, 'divideLot'])->name('api.lots.divide');
    Route::get('/api/lots/{lot}/polygon', [LandSurveyController::class, 'getLotPolygon'])->name('api.lots.polygon');
    Route::delete('/api/lots/{lot}', [LandSurveyController::class, 'destroyLot'])->name('api.lots.destroy');
    Route::post('/api/surveys/{survey}/add-lot', [LandSurveyController::class, 'addLotToSurvey'])->name('api.surveys.add-lot');
    Route::post('/api/check-overlap', [LandSurveyController::class, 'checkOverlap'])->name('api.check-overlap');
    // Attachments
    Route::get('/api/surveys/{survey}/attachments', [LandSurveyController::class, 'listSurveyAttachments'])->name('api.surveys.attachments');
    Route::post('/api/surveys/{survey}/attachments', [LandSurveyController::class, 'uploadSurveyAttachment'])->name('api.surveys.attachments.upload');
    Route::get('/api/lots/{lot}/attachments', [LandSurveyController::class, 'listLotAttachments'])->name('api.lots.attachments');
    Route::post('/api/lots/{lot}/attachments', [LandSurveyController::class, 'uploadLotAttachment'])->name('api.lots.attachments.upload');
    Route::get('/api/attachments/{attachment}/download', [LandSurveyController::class, 'downloadAttachment'])->name('api.attachments.download');
    Route::delete('/api/attachments/{attachment}', [LandSurveyController::class, 'deleteAttachment'])->name('api.attachments.delete');
    Route::patch('/api/attachments/{attachment}/remarks', [LandSurveyController::class, 'updateAttachmentRemarks'])->name('api.attachments.remarks');

    // ── Location Pins (persistent DB storage) ─────────────────────
    Route::get('/api/pins',            [LandSurveyController::class, 'listPins'])->name('api.pins.index');
    Route::post('/api/pins',           [LandSurveyController::class, 'storePin'])->name('api.pins.store');
    Route::delete('/api/pins/{pin}',   [LandSurveyController::class, 'deletePin'])->name('api.pins.delete');

    // ── Barangays (shared location DB) ────────────────────────────
    Route::get('/api/barangays',       [LandSurveyController::class, 'listBarangays'])->name('api.barangays.index');
    Route::post('/api/barangays',      [LandSurveyController::class, 'storeBarangay'])->name('api.barangays.store');

    // Admin user management
    Route::get('/admin/users', [UserManagementController::class, 'index'])->name('admin.users');
    Route::post('/admin/users', [UserManagementController::class, 'store'])->name('admin.users.store');
    Route::put('/admin/users/{user}', [UserManagementController::class, 'update'])->name('admin.users.update');
    Route::delete('/admin/users/{user}', [UserManagementController::class, 'destroy'])->name('admin.users.destroy');
});

// Force run migrations + seed admin
Route::get('/run-migrations', function(\Illuminate\Http\Request $request) {
    if ($request->get('secret') !== 'dar2026setup') abort(403);
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $migrateOut = \Illuminate\Support\Facades\Artisan::output();
        return response()->json([
            'success'        => true,
            'migrate_output' => $migrateOut,
            'note'           => 'Now visit /setup-admin?secret=dar2026setup to create the admin user',
        ]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
});

// Fresh migration — drops all tables then re-runs
Route::get('/fresh-migrate', function(\Illuminate\Http\Request $request) {
    if ($request->get('secret') !== 'dar2026setup') abort(403);
    try {
        \Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true]);
        $migrateOut = \Illuminate\Support\Facades\Artisan::output();
        return response()->json([
            'success'        => true,
            'migrate_output' => $migrateOut,
            'note'           => 'Now visit /setup-admin?secret=dar2026setup',
        ]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
});

// Nuke and fresh migrate
Route::get('/nuke-migrate', function(\Illuminate\Http\Request $request) {
    if ($request->get('secret') !== 'dar2026setup') abort(403);
    try {
        // Force direct (non-pooler) connection for DDL
        $directHost = str_replace('-pooler', '', config('database.connections.pgsql.host'));
        config([
            'database.connections.pgsql_direct' => array_merge(
                config('database.connections.pgsql'),
                ['host' => $directHost, 'name' => 'pgsql_direct']
            )
        ]);
        \Illuminate\Support\Facades\DB::purge('pgsql_direct');
        $db = \Illuminate\Support\Facades\DB::connection('pgsql_direct');

        // Drop all tables
        $tables = $db->select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'");
        foreach ($tables as $table) {
            $db->statement("DROP TABLE IF EXISTS \"{$table->tablename}\" CASCADE");
        }

        // Run migrations on direct connection
        config(['database.default' => 'pgsql_direct']);
        \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
        $migrateOut = \Illuminate\Support\Facades\Artisan::output();

        return response()->json([
            'success'        => true,
            'direct_host'    => $directHost,
            'tables_dropped' => count($tables),
            'migrate_output' => $migrateOut,
            'next'           => 'Visit /setup-admin?secret=dar2026setup',
        ]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
});

// Create admin user
Route::get('/setup-admin', function(\Illuminate\Http\Request $request) {
    if ($request->get('secret') !== 'dar2026setup') abort(403);
    try {
        // DarLand GIS Admin
        \Illuminate\Support\Facades\DB::table('users')->where('email', 'admin@dar.gov.ph')->delete();
        \Illuminate\Support\Facades\DB::table('users')->insert([
            'name'                  => 'Administrator',
            'username'              => 'admin',
            'email'                 => 'admin@dar.gov.ph',
            'password'              => \Illuminate\Support\Facades\Hash::make('admin123'),
            'role'                  => 'admin',
            'email_verified_at'     => now(),
            'created_at'            => now(),
            'updated_at'            => now(),
        ]);

        // DarLand GIS regular user
        \Illuminate\Support\Facades\DB::table('users')->where('email', 'gis@dar.gov.ph')->delete();
        \Illuminate\Support\Facades\DB::table('users')->insert([
            'name'                  => 'GIS Staff',
            'username'              => 'gisstaff',
            'email'                 => 'gis@dar.gov.ph',
            'password'              => \Illuminate\Support\Facades\Hash::make('gis123'),
            'role'                  => 'user',
            'email_verified_at'     => now(),
            'created_at'            => now(),
            'updated_at'            => now(),
        ]);

        return response()->json([
            'success'  => true,
            'accounts' => [
                ['email' => 'admin@dar.gov.ph', 'password' => 'admin123', 'role' => 'admin'],
                ['email' => 'gis@dar.gov.ph',   'password' => 'gis123',   'role' => 'user'],
            ],
        ]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
});

// Force create ALL users (GIS + FMS mirror) for unified login
Route::get('/create-gis-users', function(\Illuminate\Http\Request $request) {
    if ($request->get('secret') !== 'dar2026setup') abort(403);
    try {
        $users = [
            // ── Land GIS accounts ──────────────────────────────────
            ['email' => 'gisadmin@dar.gov.ph', 'name' => 'GIS Administrator', 'username' => 'gisadmin',   'role' => 'admin', 'password' => 'admin123'],
            ['email' => 'gis@dar.gov.ph',       'name' => 'GIS Staff',         'username' => 'gisstaff',   'role' => 'admin', 'password' => 'gis123'],

            // ── Monitoring account ─────────────────────────────────
            ['email' => 'monitoring@dar.gov.ph', 'name' => 'Monitoring User', 'username' => 'monitoring', 'role' => 'monitoring', 'password' => 'monitor123'],

            // ── File Management mirror accounts (role=fms → redirect) ──
            ['email' => 'admin@dar.gov.ph',           'name' => 'FMS Admin',          'username' => 'fmsadmin',       'role' => 'fms',              'password' => 'admin123'],
            ['email' => 'ajdp@dar.gov.ph',            'name' => 'AJDP Staff',         'username' => 'ajdpstaff',      'role' => 'fms',              'password' => 'ajdp123'],
            ['email' => 'ltsp@dar.gov.ph',            'name' => 'LTSP Staff',         'username' => 'ltspstaff',      'role' => 'fms',              'password' => 'ltsp123'],
            ['email' => 'arbdsp@dar.gov.ph',          'name' => 'ARBDSP Staff',       'username' => 'arbdspstaff',    'role' => 'fms',              'password' => 'arbdsp123'],
            // ── Officer roles (SSO to FM, land in admin dashboard) ──
            ['email' => 'programofficer@dar.gov.ph',  'name' => 'Program Officer II', 'username' => 'progofficer',    'role' => 'program_officer',  'password' => 'officer123'],
            ['email' => 'planningofficer@dar.gov.ph', 'name' => 'Planning Officer',   'username' => 'planningofficer','role' => 'planning_officer', 'password' => 'planning123'],
        ];

        $results = [];
        foreach ($users as $u) {
            \Illuminate\Support\Facades\DB::table('users')->where('email', $u['email'])->delete();
            \Illuminate\Support\Facades\DB::table('users')->insert([
                'name'              => $u['name'],
                'username'          => $u['username'],
                'email'             => $u['email'],
                'password'          => \Illuminate\Support\Facades\Hash::make($u['password']),
                'role'              => $u['role'],
                'email_verified_at' => now(),
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
            $results[] = ['email' => $u['email'], 'password' => $u['password'], 'role' => $u['role']];
        }

        return response()->json(['success' => true, 'accounts_created' => count($results), 'users' => $results]);
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
});
Route::get('/which-app', function() {
    return response()->json([
        'app_name'  => config('app.name'),
        'app_url'   => config('app.url'),
        'view_path' => resource_path('views/dashboard/index.blade.php'),
        'view_exists' => file_exists(resource_path('views/dashboard/index.blade.php')),
    ]);
});
