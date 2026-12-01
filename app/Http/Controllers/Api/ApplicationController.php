<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Review;
use App\Models\UserNotification;
use App\Support\ApiFormat;
use Illuminate\Http\Request;

/** Applications and requests, seen from either side (student or tutor). */
class ApplicationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->role === 'tutor') {
            $profile = $user->tutorProfile;
            $items = $profile
                ? Application::where('tutor_profile_id', $profile->id)
                    ->with(['requirement.subjects', 'requirement.subject', 'requirement.gradeLevel', 'requirement.area', 'requirement.user'])
                    ->latest('id')->get()
                    ->map(fn ($a) => [
                        'id' => $a->id,
                        'direction' => $a->initiated_by === 'tutor' ? 'applied' : 'received',
                        'title' => ApiFormat::postTitle($a->requirement),
                        'who' => $a->requirement->user->name,
                        'meta' => $a->requirement->area->name,
                        'status' => $a->status,
                        'can_respond' => $a->status === 'pending' && $a->initiated_by === 'student',
                        'phone' => $a->status === 'accepted' ? $a->requirement->user->phone : null,
                    ])->all()
                : [];
        } else {
            $items = Application::whereHas('requirement', fn ($q) => $q->where('user_id', $user->id))
                ->with(['requirement.subjects', 'requirement.subject', 'requirement.gradeLevel', 'requirement.area', 'tutorProfile.user', 'review'])
                ->latest('id')->get()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'direction' => $a->initiated_by === 'student' ? 'sent' : 'received',
                    'title' => ApiFormat::postTitle($a->requirement),
                    'who' => $a->tutorProfile->user->name,
                    'meta' => $a->requirement->area->name,
                    'status' => $a->status,
                    'can_respond' => $a->status === 'pending' && $a->initiated_by === 'tutor',
                    'phone' => $a->status === 'accepted' ? $a->tutorProfile->user->phone : null,
                    'can_review' => $a->status === 'accepted' && $a->review === null,
                    'review' => $a->review ? [
                        'rating' => $a->review->rating,
                        'comment' => $a->review->comment,
                        'status' => $a->review->status,
                    ] : null,
                ])->all();
        }

        return response()->json(['applications' => $items]);
    }

    /** Reviews received by the logged-in tutor, including moderation status. */
    public function tutorReviews(Request $request)
    {
        $profile = $request->user()->tutorProfile;
        $reviews = $profile
            ? $profile->reviews()
                ->with([
                    'reviewer',
                    'application.requirement.subjects',
                    'application.requirement.subject',
                    'application.requirement.gradeLevel',
                ])
                ->latest('id')->get()
                ->map(fn (Review $review) => [
                    'id' => $review->id,
                    'who' => $review->reviewer->name,
                    'title' => ApiFormat::postTitle($review->application->requirement),
                    'rating' => $review->rating,
                    'comment' => $review->comment,
                    'status' => $review->status,
                ])->all()
            : [];

        return response()->json(['reviews' => $reviews]);
    }

    /** Accept or decline. Only the side that did NOT start the application may answer. */
    public function respond(Request $request, Application $application)
    {
        $data = $request->validate(['decision' => ['required', 'in:accept,reject']]);
        $user = $request->user();
        $application->loadMissing(['requirement.subjects', 'requirement.subject', 'requirement.gradeLevel', 'tutorProfile.user']);

        $studentAnswers = $application->initiated_by === 'tutor';
        $allowed = $studentAnswers
            ? $application->requirement->user_id === $user->id
            : $application->tutorProfile->user_id === $user->id;
        abort_unless($allowed, 403);

        if ($application->status !== 'pending') {
            return response()->json(['message' => 'This has already been answered.'], 409);
        }

        $accepted = $data['decision'] === 'accept';
        $application->update(['status' => $accepted ? 'accepted' : 'rejected', 'decided_at' => now()]);

        $title = ApiFormat::postTitle($application->requirement);
        UserNotification::create([
            'user_id' => $studentAnswers ? $application->tutorProfile->user_id : $application->requirement->user_id,
            'message' => $accepted
                ? "{$user->name} accepted your {$title} application. Contact details are now visible."
                : "{$user->name} declined your {$title} application.",
        ]);

        return response()->json(['status' => $application->status]);
    }

    /** A student reviews a tutor after a confirmed (accepted) tuition. Goes to admin moderation. */
    public function review(Request $request, Application $application)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:500'],
        ]);
        $user = $request->user();
        $application->loadMissing('requirement');

        abort_unless($application->requirement->user_id === $user->id, 403);

        if ($application->status !== 'accepted') {
            return response()->json(['message' => 'You can review a tutor after the tuition is confirmed.'], 422);
        }
        if (Review::where('application_id', $application->id)->exists()) {
            return response()->json(['message' => 'You have already reviewed this tutor.'], 409);
        }

        Review::create([
            'application_id' => $application->id,
            'tutor_profile_id' => $application->tutor_profile_id,
            'reviewer_id' => $user->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'Thank you! Your review will appear after a quick check.'], 201);
    }
}
