<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        return response(view('auth.login'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, true)) {
            $request->session()->regenerate();
            $user = Auth::user();

            // DAR monitoring heads remain in DarLand monitoring.
            if (strtolower($user->role) === 'monitoring') {
                return app(\App\Http\Controllers\MonitoringController::class)->overview();
            }

            // FMS roles → signed redirect to File Management System.
            $fmsEmailRoles = [
                'admin@dar.gov.ph' => 'admin',
                'ajdp@dar.gov.ph' => 'ajdp',
                'ltsp@dar.gov.ph' => 'ltsp',
                'arbdsp@dar.gov.ph' => 'arbdsp',
                'programofficer@dar.gov.ph' => 'program_officer',
                'planningofficer@dar.gov.ph' => 'planning_officer',
            ];
            $email = strtolower(trim((string) $user->email));
            $fmsRole = $fmsEmailRoles[$email] ?? null;

            if (!$fmsRole && in_array(strtolower($user->role), ['fms', 'ajdp', 'ltsp', 'arbdsp', 'program_officer', 'planning_officer'], true)) {
                $fmsRole = strtolower($user->role);
                if ($fmsRole === 'fms') $fmsRole = 'admin';
            }

            if ($fmsRole) {
                $ts = time();
                $secret = env('SSO_SECRET', 'dar-pangasinan-sso-2026-shared-secret');
                $signature = hash_hmac('sha256', $email . '|' . $ts . '|' . $fmsRole, $secret);
                $token = base64_encode($email . '|' . $ts . '|' . $fmsRole . '|' . $signature);

                $action = 'https://dar-file-management-system.onrender.com/sso';
                return response(
                    '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Opening File Management</title></head>'
                    . '<body><form id="fms-sso" method="POST" action="' . htmlspecialchars($action) . '">'
                    . '<input type="hidden" name="token" value="' . htmlspecialchars($token) . '">'
                    . '</form><script>document.getElementById("fms-sso").submit();</script>'
                    . '</body></html>',
                    200,
                    ['Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0']
                );
            }

            // GIS users (admin, user) render the GIS dashboard directly.
            return app(\App\Http\Controllers\DashboardController::class)->dashboard();
        }

        return response(view('auth.login')->withErrors([
            'email' => 'Invalid credentials. Please check your email and password.',
        ])->with('email', $request->email))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
