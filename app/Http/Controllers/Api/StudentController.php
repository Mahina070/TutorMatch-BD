<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\TutorProfile;
use App\Models\UserNotification;
use App\Support\ApiFormat;
use App\Support\ApiRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Student / parent actions (the EnsureRole middleware guarantees role = student). */
class StudentController extends Controller
{
    /** Saves the student's current requirement (updates the active one, or creates it). */
    public function saveRequirement(Request $request)
    {
        $d = $request->validate(ApiRules::requirement());
        $attributes = ApiRules::requirementAttributes($d);
        $user = $request->user();
        $subjectIds = ApiRules::requirementSubjectIds($d);

        $requirement = DB::transaction(function () use ($user, $attributes, $subjectIds) {
            $requirement = $user->requirements()->where('status', 'active')->latest('id')->first();
            if ($requirement) {
                $requirement->update($attributes);
            } else {
                $requirement = $user->requirements()->create($attributes + [
                    'status' => 'active',
                    'notes' => 'Posted from TutorMatch BD.',
                ]);
            }
            $requirement->subjects()->sync($subjectIds);

            return $requirement;
        });

        return response()->json(['requirement' => ApiFormat::post($requirement)]);
    }

    /** "Send request" button: the student contacts a tutor about their current requirement. */
    public function requestTutor(Request $request, int $id)
    {
        $tutor = TutorProfile::approved()->with('user')->findOrFail($id);
        $user = $request->user();

        $requirement = $user->requirements()->where('status', 'active')->latest('id')
            ->with(['subjects', 'subject', 'gradeLevel', 'area'])->first();
        if (! $requirement) {
            return response()->json(['message' => 'Please set your requirement first.'], 422);
        }

        $subjects = $requirement->subjects->sortBy('name')->pluck('name')->implode(', ');
        $already = Application::where('tuition_requirement_id', $requirement->id)
            ->where('tutor_profile_id', $tutor->id)->exists();
        if ($already) {
            return response()->json(['message' => 'You have already contacted this tutor.'], 409);
        }

        Application::create([
            'tuition_requirement_id' => $requirement->id,
            'tutor_profile_id' => $tutor->id,
            'initiated_by' => 'student',
            'status' => 'pending',
        ]);
        UserNotification::create([
            'user_id' => $tutor->user_id,
            'message' => "{$user->name} sent you a tuition request for {$requirement->gradeLevel->name} "
                . "{$subjects} in {$requirement->area->name}.",
        ]);

        return response()->json(['status' => 'pending'], 201);
    }
}
