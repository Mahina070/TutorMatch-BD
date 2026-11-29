<?php

namespace App\Services;

use App\Models\TuitionRequirement;
use App\Models\TutorProfile;
use Illuminate\Support\Collection;

/**
 * Phase 1 rule-based matching (proposal section 6.3).
 * Weights: subject 30, class 20, location 20, budget 15, experience 10,
 *          teaching mode + availability 5  (total 100).
 * Later this can be replaced by the Python/Flask service without changing the callers.
 */
class MatchingService
{
    /**
     * Ranked list of verified tutors for one requirement.
     * Each item: ['tutor' => TutorProfile, 'score' => int, 'reasons' => [[text, ok], ...], 'within_budget' => bool]
     */
    public function rank(TuitionRequirement $req, bool $onlyWithinBudget = true): Collection
    {
        $req->loadMissing(['subjects', 'gradeLevel', 'area.neighbors']);

        $tutors = TutorProfile::approved()
            ->with(['user', 'subjects', 'gradeLevels', 'areas'])
            ->withRating()
            ->get();

        return $tutors
            ->map(function (TutorProfile $tutor) use ($req) {
                $result = $this->score($tutor, $req);
                return $result === null ? null : ['tutor' => $tutor] + $result;
            })
            ->filter()
            ->filter(fn (array $row) => ! $onlyWithinBudget || $row['within_budget'])
            ->sortByDesc('score')
            ->values();
    }

    /** Returns null when the tutor does not teach the subject at all. */
    public function score(TutorProfile $tutor, TuitionRequirement $req): ?array
    {
        $req->loadMissing(['subjects', 'gradeLevel', 'area.neighbors']);

        // 1. Subject (30): score tutors by how many requested subjects they teach.
        $requiredSubjects = $req->subjects;
        $matchedSubjects = $requiredSubjects->filter(
            fn ($subject) => $tutor->subjects->contains('id', $subject->id)
        )->values();
        if ($requiredSubjects->isEmpty() || $matchedSubjects->isEmpty()) {
            return null;
        }
        $score = (int) round(30 * $matchedSubjects->count() / $requiredSubjects->count());
        $why = [['Teaches ' . $matchedSubjects->pluck('name')->implode(', '), true]];
        $missingSubjects = $requiredSubjects->reject(
            fn ($subject) => $matchedSubjects->contains('id', $subject->id)
        );
        if ($missingSubjects->isNotEmpty()) {
            $why[] = ['Does not teach ' . $missingSubjects->pluck('name')->implode(', '), false];
        }

        // 2. Class / grade (20)
        if ($tutor->gradeLevels->contains('id', $req->grade_level_id)) {
            $score += 20;
            $why[] = ["Teaches {$req->gradeLevel->name}", true];
        } else {
            $why[] = ["Does not list {$req->gradeLevel->name}", false];
        }

        // 3. Location (20): same area full, nearby area half
        $nearby = $tutor->areas->first(fn ($a) => $req->area->neighbors->contains('id', $a->id));
        if ($tutor->areas->contains('id', $req->area_id)) {
            $score += 20;
            $why[] = ["Teaches in {$req->area->name}", true];
        } elseif ($nearby) {
            $score += 10;
            $why[] = ["Nearby: {$nearby->name}", true];
        } else {
            $why[] = ["Not in {$req->area->name}", false];
        }

        // 4. Budget (15): within budget full, up to 20% above gets about half
        $fee = (int) $tutor->monthly_fee;
        $within = $fee <= $req->budget_max;
        if ($within) {
            $score += 15;
            $why[] = [$fee < $req->budget_min ? 'Fee below your budget' : 'Fee within budget', true];
        } elseif ($fee <= $req->budget_max * 1.2) {
            $score += 7;
            $why[] = ['Fee slightly above budget', false];
        } else {
            $why[] = ['Fee above budget', false];
        }

        // 5. Teaching experience (10)
        $exp = (int) $tutor->experience_years;
        $min = (int) $req->min_experience_years;
        if ($min > 0) {
            $score += $exp >= $min ? 10 : (int) round(10 * $exp / $min);
            $why[] = $exp >= $min
                ? ["{$exp} years teaching (you wanted {$min}+)", true]
                : ["{$exp} years teaching, you wanted {$min}+", false];
        } else {
            $score += (int) round(10 * min($exp, 5) / 5);   // 5+ years = full marks
            $why[] = $exp > 0 ? ["{$exp} years of teaching experience", true] : ['New tutor, no experience listed', false];
        }

        // 6. Teaching mode (2) + availability (3) = 5
        if (in_array($req->teaching_mode, $tutor->teaching_modes ?? [], true)) {
            $score += 2;
        } else {
            $why[] = ["Does not offer {$req->teaching_mode}", false];
        }
        $wanted = $req->preferred_times ?? [];
        $shared = array_values(array_intersect($wanted, $tutor->available_times ?? []));
        if (empty($wanted)) {
            $score += 3;
        } elseif ($shared) {
            $score += 3;
            $why[] = ['Free in the ' . strtolower($shared[0]), true];
        } else {
            $why[] = ['Different time slot', false];
        }

        return ['score' => $score, 'reasons' => $why, 'within_budget' => $within];
    }
}
