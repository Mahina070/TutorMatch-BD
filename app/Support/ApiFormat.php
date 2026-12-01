<?php

namespace App\Support;

use App\Models\TuitionRequirement;
use App\Models\TutorProfile;
use App\Models\User;

/** Turns models into the plain arrays the frontend (public/js/app.js) expects. */
class ApiFormat
{
    public const TIMES = ['Morning', 'Afternoon', 'Evening', 'Night'];
    public const MODES = ['Home tuition', 'Online'];

    /** Public view of a tutor. Never includes the phone unless $withPhone is true. */
    public static function tutor(TutorProfile $t, bool $detail = false, bool $withPhone = false): array
    {
        $row = [
            'id' => $t->id,
            'name' => $t->user->name,
            'exp' => (int) $t->experience_years,
            'subjects' => $t->subjects->pluck('name')->values()->all(),
            'classes' => $t->gradeLevels->sortBy('sort_order')->pluck('name')->values()->all(),
            'areas' => $t->areas->pluck('name')->values()->all(),
            'times' => $t->available_times ?? [],
            'modes' => $t->teaching_modes ?? [],
            'fee' => (int) $t->monthly_fee,
            'rating' => isset($t->rating_avg) ? round((float) $t->rating_avg, 1) : null,
            'verified' => $t->verification_status === 'approved',
        ];

        if ($detail) {
            $row['edu'] = $t->education ?: 'Education not provided';
            $row['bio'] = $t->bio ?: 'No bio provided.';
            $row['reviews'] = $t->reviews()->where('status', 'published')->with('reviewer')->latest('id')->get()
                ->map(fn ($r) => ['who' => $r->reviewer->name, 'text' => (string) $r->comment, 'rating' => $r->rating])
                ->all();
            if ($withPhone) {
                $row['phone'] = $t->user->phone;
            }
        }

        return $row;
    }

    /** A tuition post / requirement. */
    public static function post(TuitionRequirement $p): array
    {
        $p->loadMissing(['subjects', 'subject', 'gradeLevel', 'area']);
        $subjects = $p->subjects->sortBy('name')->pluck('name')->values()->all();
        if (! $subjects) {
            $subjects = [$p->subject->name];
        }

        return [
            'id' => $p->id,
            'subject' => $p->subject?->name ?? $subjects[0],
            'subjects' => $subjects,
            'class' => $p->gradeLevel->name,
            'area' => $p->area->name,
            'min' => (int) $p->budget_min,
            'max' => (int) $p->budget_max,
            'time' => $p->preferred_times ?? [],
            'mode' => $p->teaching_mode,
            'notes' => $p->notes ?: 'No extra notes.',
        ];
    }

    public static function postTitle(TuitionRequirement $p): string
    {
        $p->loadMissing(['subjects', 'subject', 'gradeLevel']);
        $subjects = $p->subjects->sortBy('name')->pluck('name')->all() ?: [$p->subject->name];

        return $p->gradeLevel->name . ' ' . implode(', ', $subjects);
    }

    /** A tutor's own editable profile. */
    public static function ownProfile(TutorProfile $t): array
    {
        $t->loadMissing(['subjects', 'gradeLevels', 'areas']);

        return [
            'status' => $t->verification_status,
            'note' => $t->verification_note,
            'education' => $t->education,
            'bio' => $t->bio,
            'exp' => (int) $t->experience_years,
            'fee' => (int) $t->monthly_fee,
            'subjects' => $t->subjects->pluck('name')->values()->all(),
            'classes' => $t->gradeLevels->sortBy('sort_order')->pluck('name')->values()->all(),
            'areas' => $t->areas->pluck('name')->values()->all(),
            'times' => $t->available_times ?? [],
            'modes' => $t->teaching_modes ?? [],
        ];
    }

    /** The logged-in user, as returned by /api/me. */
    public static function me(User $u): array
    {
        $out = [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'role' => $u->role,
            'phone' => $u->phone,
        ];

        if ($u->role === 'student') {
            $out['area'] = $u->area?->name;
            $out['times'] = $u->preferred_times ?? [];
            $req = $u->requirements()->where('status', 'active')->latest('id')
                ->with(['subjects', 'subject', 'gradeLevel', 'area'])->first();
            $out['requirement'] = $req ? self::post($req) : null;
        }

        if ($u->role === 'tutor') {
            $out['profile'] = $u->tutorProfile ? self::ownProfile($u->tutorProfile) : null;
        }

        $out['notices'] = $u->userNotifications()->whereNull('read_at')->latest('id')->take(5)->get()
            ->map(fn ($n) => ['id' => $n->id, 'message' => $n->message])->all();

        return $out;
    }
}
