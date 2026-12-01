<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\GradeLevel;
use App\Models\Subject;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultipleSubjectRequirementTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_requirement_saves_multiple_subjects_and_accepts_legacy_single_subject_input(): void
    {
        $math = Subject::create(['name' => 'Mathematics']);
        Subject::create(['name' => 'Physics']);
        GradeLevel::create(['name' => 'Class 8', 'sort_order' => 8]);
        Area::create(['name' => 'Mirpur']);
        $student = User::factory()->create(['role' => 'student', 'status' => 'active']);

        $payload = [
            'subjects' => ['Mathematics', 'Physics'],
            'class' => 'Class 8',
            'area' => 'Mirpur',
            'min' => 4000,
            'max' => 6000,
            'time' => ['Evening'],
            'mode' => 'Home tuition',
        ];

        $this->actingAs($student)->putJson('/api/requirement', $payload)
            ->assertOk()
            ->assertJsonPath('requirement.subject', 'Mathematics')
            ->assertJsonPath('requirement.subjects', ['Mathematics', 'Physics']);

        $requirement = $student->requirements()->firstOrFail();
        $this->assertEqualsCanonicalizing(
            [$math->id, Subject::where('name', 'Physics')->value('id')],
            $requirement->subjects()->pluck('subjects.id')->all()
        );

        $this->actingAs($student)->putJson('/api/requirement', [
            'subject' => 'Mathematics',
            'class' => 'Class 8',
            'area' => 'Mirpur',
            'min' => 4000,
            'max' => 6000,
            'time' => [],
            'mode' => 'Home tuition',
        ])->assertOk()->assertJsonPath('requirement.subjects', ['Mathematics']);
    }

    public function test_matching_includes_tutors_teaching_any_selected_subject_and_ranks_full_coverage_higher(): void
    {
        $math = Subject::create(['name' => 'Mathematics']);
        $physics = Subject::create(['name' => 'Physics']);
        $grade = GradeLevel::create(['name' => 'Class 8', 'sort_order' => 8]);
        $area = Area::create(['name' => 'Mirpur']);

        $this->createTutor('Partial Tutor', [$math], $grade, $area);
        $this->createTutor('Full Tutor', [$math, $physics], $grade, $area);

        $response = $this->postJson('/api/match', [
            'subjects' => ['Mathematics', 'Physics'],
            'class' => 'Class 8',
            'area' => 'Mirpur',
            'min' => 4000,
            'max' => 6000,
            'time' => ['Evening'],
            'mode' => 'Home tuition',
        ])->assertOk();

        $results = $response->json('results');
        $this->assertCount(2, $results);
        $this->assertSame('Full Tutor', $results[0]['name']);
        $this->assertSame('Partial Tutor', $results[1]['name']);
        $this->assertGreaterThan($results[1]['score'], $results[0]['score']);
        $this->assertContains(['Does not teach Physics', false], $results[1]['reasons']);
    }

    private function createTutor(string $name, array $subjects, GradeLevel $grade, Area $area): TutorProfile
    {
        $user = User::factory()->create([
            'name' => $name,
            'role' => 'tutor',
            'status' => 'active',
        ]);
        $profile = TutorProfile::create([
            'user_id' => $user->id,
            'monthly_fee' => 4000,
            'teaching_modes' => ['Home tuition'],
            'available_times' => ['Evening'],
            'verification_status' => 'approved',
        ]);

        $profile->subjects()->sync(collect($subjects)->pluck('id')->all());
        $profile->gradeLevels()->sync([$grade->id]);
        $profile->areas()->sync([$area->id]);

        return $profile;
    }
}
