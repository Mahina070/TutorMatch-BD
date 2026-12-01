<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $role = $request->query('role', 'all');

        $users = User::query()
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
            ->when(in_array($role, ['student', 'tutor', 'admin'], true), fn ($query) => $query->where('role', $role))
            ->latest()
            ->simplePaginate(20)
            ->withQueryString();

        return view('admin.users', compact('users', 'q', 'role'));
    }

    public function suspend(Request $request, User $user)
    {
        if ($user->role === 'admin' || $user->id === $request->user()->id) {
            return back()->with('error', 'Admin accounts cannot be suspended here.');
        }
        $user->update(['status' => 'suspended']);
        ActivityLog::record($request->user()->id, 'user.suspended', $user->email);
        return back()->with('ok', "{$user->name} was suspended.");
    }

    public function reactivate(Request $request, User $user)
    {
        $user->update(['status' => 'active']);
        ActivityLog::record($request->user()->id, 'user.reactivated', $user->email);
        return back()->with('ok', "{$user->name} was reactivated.");
    }
}
