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
                return redirect()->route('monitoring.overview');
            }

            // FMS roles → signed redirect to File Management System.
            $fmsRoles = ['fms', 'ajdp', 'ltsp', 'arbdsp', 'program_officer', 'planning_officer'];
            if (in_array(strtolower($user->role), $fmsRoles)) {
                $email     = $user->email;
                $ts        = time();
                $secret    = env('SSO_SECRET', 'dar-pangasinan-sso-2026-shared-secret');
                $signature = hash_hmac('sha256', $email . '|' . $ts, $secret);
                $token     = base64_encode($email . '|' . $ts . '|' . $signature);

                return redirect('https://dar-file-management-system.onrender.com/sso?token=' . urlencode($token));
            }

            // GIS users (admin, user) → GIS dashboard
            return redirect('/dashboard');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors(['email' => 'Invalid credentials. Please check your email and password.']);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
