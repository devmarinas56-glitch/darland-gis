<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\FmMonitor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * Monitoring: add or remove the administrator accounts of both systems.
 *
 * Everyone signs in through the GIS, so:
 *   - a GIS admin is a GIS account with role "admin";
 *   - a File Management admin needs a File Management account with role "admin" and a GIS
 *     sign-in account with role "fms" (the GIS sends "fms" accounts on to File Management).
 * Adding or removing an admin asks for the monitoring user's own password, and the last
 * admin of a system cannot be removed.
 */
class MonitoringAdminController extends Controller
{
    private function requireMonitoring(): void
    {
        if (!Auth::check() || Auth::user()->role !== 'monitoring') {
            Auth::logout();
            abort(redirect()->route('monitoring.login')->with('error', 'Monitoring access required.'));
        }
    }

    private function confirmPassword(Request $request): void
    {
        $request->validate(['confirm_password' => 'required|string']);
        if (!Hash::check($request->input('confirm_password'), Auth::user()->password)) {
            abort(back()->withErrors(['confirm_password' => 'Your password is not correct.'])->withInput($request->except('password', 'password_confirmation', 'confirm_password')));
        }
    }

    public function index()
    {
        $this->requireMonitoring();
        $gisAdmins = User::where('role', 'admin')->orderBy('name')->get(['id', 'name', 'username', 'email', 'created_at']);

        $fmAdmins = collect();
        $fmError = null;
        try {
            $fmAdmins = FmMonitor::db()->table('users')->where('role', 'admin')->orderBy('name')
                ->get(['id', 'name', 'username', 'email', 'last_activity', 'created_at'])
                ->map(function ($u) { $u->last_activity = FmMonitor::time($u->last_activity); $u->created_at = FmMonitor::time($u->created_at); return $u; });
        } catch (\Throwable $e) {
            report($e);
            $fmError = 'The File Management database could not be reached, so its admins cannot be shown or changed right now.';
        }
        // File Management admins can sign in only if the GIS has their "fms" sign-in account
        $gisLogins = User::whereIn('email', $fmAdmins->pluck('email')->map(fn($e) => strtolower($e)))->pluck('role', 'email')
            ->mapWithKeys(fn($r, $e) => [strtolower($e) => $r]);

        return view('monitoring.admins', compact('gisAdmins', 'fmAdmins', 'fmError', 'gisLogins'));
    }

    public function store(Request $request)
    {
        $this->requireMonitoring();
        $data = $request->validate([
            'system'   => 'required|in:gis,fm',
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255',
            'username' => 'nullable|string|max:255|alpha_dash',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $this->confirmPassword($request);
        $email = strtolower(trim($data['email']));
        $username = ($data['username'] ?? null) ?: null;
        $hash = Hash::make($data['password']);

        if ($data['system'] === 'gis') {
            if (User::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                return back()->withErrors(['email' => 'A GIS account with this email already exists.'])->withInput($request->except('password', 'password_confirmation', 'confirm_password'));
            }
            if ($username && User::where('username', $username)->exists()) {
                return back()->withErrors(['username' => 'This username is already taken in the GIS.'])->withInput($request->except('password', 'password_confirmation', 'confirm_password'));
            }
            User::create(['name' => $data['name'], 'username' => $username, 'email' => $email, 'password' => $hash, 'role' => 'admin']);
            return redirect()->route('monitoring.admins')->with('success', "GIS admin {$data['name']} added. They can sign in at the GIS login page.");
        }

        // File Management admin: the File Management account, plus the GIS sign-in that leads to it
        $fm = FmMonitor::db();
        if ($fm->table('users')->whereRaw('LOWER(email) = ?', [$email])->exists()) {
            return back()->withErrors(['email' => 'A File Management account with this email already exists.'])->withInput($request->except('password', 'password_confirmation', 'confirm_password'));
        }
        if ($username && $fm->table('users')->where('username', $username)->exists()) {
            return back()->withErrors(['username' => 'This username is already taken in File Management.'])->withInput($request->except('password', 'password_confirmation', 'confirm_password'));
        }
        $gisLogin = User::whereRaw('LOWER(email) = ?', [$email])->first();
        if ($gisLogin && $gisLogin->role !== 'fms') {
            return back()->withErrors(['email' => "This email already belongs to a GIS {$gisLogin->role} account. Use a different email for the File Management admin."])->withInput($request->except('password', 'password_confirmation', 'confirm_password'));
        }
        $fm->table('users')->insert([
            'name' => $data['name'], 'username' => $username, 'email' => $email, 'password' => $hash, 'role' => 'admin',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($gisLogin) $gisLogin->update(['name' => $data['name'], 'password' => $hash]);
        else User::create(['name' => $data['name'], 'email' => $email, 'password' => $hash, 'role' => 'fms']);
        $this->fmLog('admin.created', "Monitoring ({$request->user()->name}) added File Management admin {$data['name']} <{$email}>.");
        return redirect()->route('monitoring.admins')->with('success', "File Management admin {$data['name']} added. They sign in at the GIS login page and are taken to File Management.");
    }

    public function destroy(Request $request, string $system, int $id)
    {
        $this->requireMonitoring();
        $this->confirmPassword($request);

        if ($system === 'gis') {
            $u = User::where('role', 'admin')->findOrFail($id);
            if (User::where('role', 'admin')->count() <= 1) return back()->with('error', 'The last GIS admin cannot be removed.');
            $name = $u->name;
            $u->delete();
            return redirect()->route('monitoring.admins')->with('success', "GIS admin {$name} removed.");
        }
        if ($system !== 'fm') abort(404);

        $fm = FmMonitor::db();
        $u = $fm->table('users')->where('role', 'admin')->where('id', $id)->first();
        if (!$u) abort(404);
        if ($fm->table('users')->where('role', 'admin')->count() <= 1) return back()->with('error', 'The last File Management admin cannot be removed.');
        // Deleting an account also deletes the E-BARs it submitted, so such an account is kept
        if (FmMonitor::has('ebar_submissions') && $fm->table('ebar_submissions')->where('user_id', $id)->exists()) {
            return back()->with('error', "{$u->name} has submitted E-BAR reports, so the account cannot be deleted without deleting those reports.");
        }
        try {
            $fm->table('users')->where('id', $id)->delete();
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', "{$u->name} could not be removed because other File Management records still point to the account.");
        }
        // Their GIS sign-in for File Management goes too (only an "fms" sign-in, never another kind of account)
        User::whereRaw('LOWER(email) = ?', [strtolower($u->email)])->where('role', 'fms')->delete();
        $this->fmLog('admin.removed', "Monitoring ({$request->user()->name}) removed File Management admin {$u->name} <{$u->email}>.");
        return redirect()->route('monitoring.admins')->with('success', "File Management admin {$u->name} removed.");
    }

    /** Record admin changes in File Management's change history (never blocks the change). */
    private function fmLog(string $action, string $summary): void
    {
        try {
            if (!FmMonitor::has('kpi_audit_logs')) return;
            FmMonitor::db()->table('kpi_audit_logs')->insert([
                'user_name' => Auth::user()->name, 'user_role' => 'monitoring', 'action' => $action,
                'subject' => 'Admin accounts', 'summary' => $summary, 'blocked' => false, 'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
