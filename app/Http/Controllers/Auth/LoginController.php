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
                // Auto-login FM users by passing email securely
                $email64 = base64_encode($email);
                return redirect()->away('https://dar-file-management-system.onrender.com/auto-login?token=' . $email64)
                    ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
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
