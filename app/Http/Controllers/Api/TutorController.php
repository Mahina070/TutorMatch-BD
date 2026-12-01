<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\TuitionRequirement;
use App\Models\TutorProfile;
use App\Models\UserNotification;
use App\Services\MatchingService;
use App\Support\ApiFormat;
use App\Support\ApiRules;
use Illuminate\Http\Request;

/** Tutor actions (the EnsureRole middleware guarantees role = tutor). */
class TutorController extends Controller
{
    public function updateProfile(Request $request)
    {
        $request->merge(['phone' => ApiRules::normalizePhone($request->input('phone'))]);
        $d = $request->validate(
            ['phone' => ['required', 'regex:/^01\d{9}$/']] + ApiRules::tutor(),
            ['phone.regex' => 'Enter a valid phone number, like 01712345678.']
        );

        $user = $request->user();
        $user->update(['phone' => $d['phone']]);
        $profile = $user->tutorProfile
            ?? TutorProfile::create(['user_id' => $user->id, 'verification_status' => 'draft']);
        ApiRules::saveTutor($profile, $d);

        return response()->json(['user' => ApiFormat::me($user->fresh())]);
    }

    /** "Submit for verification": the admin then sees it under Verification. */
    public function submit(Request $request)
    {
        $user = $request->user();
        $profile = $user->tutorProfile;

        if (! $profile || ! in_array($profile->verification_status, ['draft', 'rejected'], true)) {
            return response()->json(['message' => 'Your profile has already been submitted.'], 422);
        }

        $profile->loadCount(['subjects', 'gradeLevels', 'areas']);
        if ($profile->subjects_count === 0 || $profile->grade_levels_count === 0 || $profile->areas_count === 0
            || $profile->monthly_fee < 500 || empty($profile->available_times)) {
            return response()->json(['message' => 'Please complete your profile before submitting.'], 422);
        }

        $profile->update([
            'verification_status' => 'submitted',
            'verification_note' => null,
            'submitted_at' => now(),
        ]);
        ActivityLog::record($user->id, 'tutor.submitted', $user->name);

        return response()->json(['user' => ApiFormat::me($user->fresh())]);
    }

    /** Active tuition posts for the tutor's subjects, best fit first. */
    public function posts(Request $request, MatchingService $matching)
    {
        $profile = $request->user()->tutorProfile;
        if (! $profile) {
            return response()->json(['posts' => []]);
        }
        $profile->load(['subjects', 'gradeLevels', 'areas']);

        $posts = TuitionRequirement::where('status', 'active')
            ->whereHas('subjects', fn ($query) => $query->whereIn('subjects.id', $profile->subjects->pluck('id')))
            ->with(['user', 'subjects', 'subject', 'gradeLevel', 'area.neighbors'])
            ->latest('id')
            ->get();

        $applied = Application::where('tutor_profile_id', $profile->id)->pluck('status', 'tuition_requirement_id');

        $rows = $posts->map(function ($post) use ($profile, $matching, $applied) {
            $result = $matching->score($profile, $post);
            if ($result === null) {
                return null;
            }
            return ApiFormat::post($post) + [
                'by' => $post->user->name,
                'score' => $result['score'],
                'applied' => isset($applied[$post->id]),
            ];
        })->filter()->sortByDesc('score')->values();

        return response()->json(['posts' => $rows]);
    }

    public function apply(Request $request, int $id)
    {
        $user = $request->user();
        $profile = $user->tutorProfile;

        if (! $profile || $profile->verification_status !== 'approved') {
            return response()->json(['message' => 'Your profile must be verified by an admin before you can apply.'], 403);
        }

        $post = TuitionRequirement::where('status', 'active')
            ->with(['subjects', 'subject', 'gradeLevel', 'area'])->findOrFail($id);

        $postSubjectIds = $post->subjects->pluck('id');
        if (! $profile->subjects()->whereIn('subjects.id', $postSubjectIds)->exists()) {
            return response()->json(['message' => 'You do not teach any of the subjects on this post.'], 422);
        }
        $already = Application::where('tuition_requirement_id', $post->id)
            ->where('tutor_profile_id', $profile->id)->exists();
        if ($already) {
            return response()->json(['message' => 'You have already applied to this post.'], 409);
        }

        Application::create([
            'tuition_requirement_id' => $post->id,
            'tutor_profile_id' => $profile->id,
            'initiated_by' => 'tutor',
            'status' => 'pending',
        ]);
        $subjects = $post->subjects->sortBy('name')->pluck('name')->implode(', ');
        UserNotification::create([
            'user_id' => $post->user_id,
            'message' => "{$user->name} applied to your {$post->gradeLevel->name} {$subjects} post.",
        ]);

        return response()->json(['status' => 'pending'], 201);
    }
}
