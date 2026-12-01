<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if ($request->user()?->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        // Only active accounts with the admin role can get in here
        if (Auth::attempt($credentials + ['role' => 'admin', 'status' => 'active'])) {
            $request->session()->regenerate();
            ActivityLog::record(Auth::id(), 'admin.login');
            return redirect()->route('admin.dashboard');
        }

        return back()->withErrors(['email' => 'Wrong email or password, or this is not an admin account.'])
            ->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}
