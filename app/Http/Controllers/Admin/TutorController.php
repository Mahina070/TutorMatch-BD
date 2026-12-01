<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TutorProfile;
use App\Models\UserNotification;
use Illuminate\Http\Request;

class TutorController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'submitted');

        $profiles = TutorProfile::with('user')
            ->when($status !== 'all', fn ($q) => $q->where('verification_status', $status))
            ->latest('updated_at')
            ->simplePaginate(15)
            ->withQueryString();

        $counts = TutorProfile::selectRaw('verification_status, count(*) as total')
            ->groupBy('verification_status')->pluck('total', 'verification_status');

        return view('admin.tutors.index', compact('profiles', 'status', 'counts'));
    }

    public function show(TutorProfile $profile)
    {
        $profile->load(['user', 'subjects', 'gradeLevels', 'areas', 'verifier']);
        return view('admin.tutors.show', compact('profile'));
    }

    public function approve(Request $request, TutorProfile $profile)
    {
        if ($profile->verification_status !== 'submitted') {
            return back()->with('error', 'Only profiles that are waiting for verification can be approved.');
        }

        $profile->update([
            'verification_status' => 'approved',
            'verification_note' => null,
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ]);
        UserNotification::create([
            'user_id' => $profile->user_id,
            'message' => 'Your tutor profile has been verified. It is now visible to parents and students.',
        ]);
        ActivityLog::record($request->user()->id, 'tutor.approved', $profile->user->name);

        return redirect()->route('admin.tutors.index')->with('ok', "{$profile->user->name} is now verified.");
    }

    public function reject(Request $request, TutorProfile $profile)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        if ($profile->verification_status !== 'submitted') {
            return back()->with('error', 'Only profiles that are waiting for verification can be rejected.');
        }

        $profile->update([
            'verification_status' => 'rejected',
            'verification_note' => $data['reason'],
            'verified_at' => null,
            'verified_by' => $request->user()->id,
        ]);
        UserNotification::create([
            'user_id' => $profile->user_id,
            'message' => 'Your tutor profile was not approved: ' . $data['reason'] . ' You can correct it and submit again.',
        ]);
        ActivityLog::record($request->user()->id, 'tutor.rejected', $profile->user->name);

        return redirect()->route('admin.tutors.index')->with('ok', "{$profile->user->name} was rejected and notified.");
    }
}
