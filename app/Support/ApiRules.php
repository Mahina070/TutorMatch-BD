<?php

namespace App\Support;

use App\Models\Area;
use App\Models\GradeLevel;
use App\Models\Subject;
use App\Models\TutorProfile;
use Illuminate\Validation\Rule;

/** Validation rules and small save helpers shared by several API controllers. */
class ApiRules
{
    /** "+8801712-345678" -> "01712345678" */
    public static function normalizePhone(?string $phone): string
    {
        $phone = preg_replace('/[\s-]/', '', (string) $phone);
        return preg_replace('/^\+?88(?=01)/', '', $phone);
    }

    public static function tutor(): array
    {
        return [
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*' => ['string', Rule::exists('subjects', 'name')],
            'classes' => ['required', 'array', 'min:1'],
            'classes.*' => ['string', Rule::exists('grade_levels', 'name')],
            'areas' => ['required', 'array', 'min:1'],
            'areas.*' => ['string', Rule::exists('areas', 'name')],
            'times' => ['required', 'array', 'min:1'],
            'times.*' => [Rule::in(ApiFormat::TIMES)],
            'modes' => ['required', 'array', 'min:1'],
            'modes.*' => [Rule::in(ApiFormat::MODES)],
            'fee' => ['required', 'integer', 'between:500,50000'],
            'experience' => ['required', 'integer', 'between:0,50'],
            'education' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:500'],
        ];
    }

    public static function requirement(): array
    {
        return [
            'subject' => ['required_without:subjects', 'string', Rule::exists('subjects', 'name')],
            'subjects' => ['required_without:subject', 'array', 'min:1'],
            'subjects.*' => ['required', 'string', 'distinct', Rule::exists('subjects', 'name')],
            'class' => ['required', Rule::exists('grade_levels', 'name')],
            'area' => ['required', Rule::exists('areas', 'name')],
            'min' => ['required', 'integer', 'min:0'],
            'max' => ['required', 'integer', 'min:500', 'gte:min'],
            'time' => ['nullable', 'array'],
            'time.*' => [Rule::in(ApiFormat::TIMES)],
            'mode' => ['required', Rule::in(ApiFormat::MODES)],
        ];
    }

    /** Validated requirement input (names) -> database columns (ids). */
    public static function requirementAttributes(array $d): array
    {
        $subjectIds = self::requirementSubjectIds($d);

        return [
            'subject_id' => $subjectIds[0],
            'grade_level_id' => GradeLevel::where('name', $d['class'])->value('id'),
            'area_id' => Area::where('name', $d['area'])->value('id'),
            'budget_min' => (int) $d['min'],
            'budget_max' => (int) $d['max'],
            'preferred_times' => array_values($d['time'] ?? []),
            'teaching_mode' => $d['mode'],
        ];
    }

    /** Returns selected subject IDs in the request's order. */
    public static function requirementSubjectIds(array $d): array
    {
        $names = $d['subjects'] ?? [$d['subject']];
        $idsByName = Subject::whereIn('name', $names)->pluck('id', 'name');

        return array_map(fn ($name) => (int) $idsByName[$name], $names);
    }

    public static function saveTutor(TutorProfile $profile, array $d): void
    {
        $profile->update([
            'education' => $d['education'] ?? null,
            'bio' => $d['bio'] ?? null,
            'experience_years' => (int) $d['experience'],
            'monthly_fee' => (int) $d['fee'],
            'teaching_modes' => array_values($d['modes']),
            'available_times' => array_values($d['times']),
        ]);
        $profile->subjects()->sync(Subject::whereIn('name', $d['subjects'])->pluck('id')->all());
        $profile->gradeLevels()->sync(GradeLevel::whereIn('name', $d['classes'])->pluck('id')->all());
        $profile->areas()->sync(Area::whereIn('name', $d['areas'])->pluck('id')->all());
    }
}
