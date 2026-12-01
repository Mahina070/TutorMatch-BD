<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Review;
use App\Models\TuitionRequirement;
use App\Models\TutorProfile;
use App\Models\User;
use App\Models\UserVerification;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('admin.dashboard', [
            'stats' => [
                'Users (students and tutors)' => User::where('role', '!=', 'admin')->count(),
                'Verified tutors' => TutorProfile::where('verification_status', 'approved')->count(),
                'Pending verifications' => TutorProfile::where('verification_status', 'submitted')->count(),
                'Accounts awaiting document review' => UserVerification::where('status', 'pending')->count(),
                'Active tuition posts' => TuitionRequirement::where('status', 'active')->count(),
                'Reviews to moderate' => Review::where('status', 'pending')->count(),
            ],
            'activity' => ActivityLog::with('user')->latest()->take(10)->get(),
        ]);
    }
}
