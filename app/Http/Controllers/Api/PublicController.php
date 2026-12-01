<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Area;
use App\Models\GradeLevel;
use App\Models\Subject;
use App\Models\TuitionRequirement;
use App\Models\TutorProfile;
use App\Services\MatchingService;
use App\Support\ApiFormat;
use App\Support\ApiRules;
use Illuminate\Http\Request;

/** Endpoints anyone (including guests) can call. */
class PublicController extends Controller
{
    /** Lists for the dropdowns. Admin changes (new subjects/areas) show up here. */
    public function meta()
    {
        return response()->json([
            'subjects' => Subject::orderBy('name')->pluck('name'),
            'classes' => GradeLevel::orderBy('sort_order')->pluck('name'),
            'areas' => Area::orderBy('name')->pluck('name'),
        ]);
    }

    /** Only admin-approved tutors with an active account are listed. */
    public function tutors()
    {
        $tutors = TutorProfile::approved()
            ->with(['user', 'subjects', 'gradeLevels', 'areas'])
            ->withRating()
            ->orderByDesc('rating_avg')
            ->orderBy('id')
            ->get();

        return response()->json(['tutors' => $tutors->map(fn ($t) => ApiFormat::tutor($t))->values()]);
    }

    /** Full profile. The phone number is only sent to logged-in students. */
    public function showTutor(Request $request, int $id)
    {
        $tutor = TutorProfile::approved()
            ->with(['user', 'subjects', 'gradeLevels', 'areas'])
            ->withRating()
            ->findOrFail($id);

        $viewer = $request->user();
        $withPhone = $viewer && $viewer->role === 'student' && $viewer->status === 'active';

        return response()->json(ApiFormat::tutor($tutor, true, $withPhone));
    }

    /** Ranked matches for a requirement. Works for guests (nothing is saved). */
    public function match(Request $request, MatchingService $matching)
    {
        $d = $request->validate(ApiRules::requirement());

        $subjectIds = ApiRules::requirementSubjectIds($d);
        $requirement = new TuitionRequirement(ApiRules::requirementAttributes($d) + ['min_experience_years' => 0]);
        $subjectsById = Subject::whereIn('id', $subjectIds)->get()->keyBy('id');
        $subjects = collect($subjectIds)->map(fn ($id) => $subjectsById[$id])->values();
        $requirement->setRelation('subjects', $subjects);
        $requirement->setRelation('subject', $subjects->first());
        $requirement->setRelation('gradeLevel', GradeLevel::where('name', $d['class'])->first());
        $requirement->setRelation('area', Area::with('neighbors')->where('name', $d['area'])->first());

        $viewer = $request->user();
        $sent = [];
        if ($viewer && $viewer->role === 'student') {
            $sent = Application::whereHas('requirement', fn ($q) => $q->where('user_id', $viewer->id))
                ->pluck('status', 'tutor_profile_id')->all();
        }

        $results = $matching->rank($requirement, false)->map(fn (array $row) => ApiFormat::tutor($row['tutor']) + [
            'score' => $row['score'],
            'reasons' => $row['reasons'],
            'within_budget' => $row['within_budget'],
            'request_status' => $sent[$row['tutor']->id] ?? null,
        ]);

        return response()->json(['results' => $results->values()]);
    }
}
