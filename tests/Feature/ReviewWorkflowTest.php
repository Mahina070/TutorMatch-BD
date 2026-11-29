<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Application;
use App\Models\GradeLevel;
use App\Models\Subject;
use App\Models\TuitionRequirement;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_review_an_accepted_tutor_and_both_sides_can_see_the_review(): void
    {
        $student = User::factory()->create(['role' => 'student', 'status' => 'active']);
        $tutor = User::factory()->create(['name' => 'Tutor One', 'role' => 'tutor', 'status' => 'active']);
        $profile = TutorProfile::create([
            'user_id' => $tutor->id,
            'monthly_fee' => 4000,
            'teaching_modes' => ['Online'],
            'available_times' => ['Evening'],
            'verification_status' => 'approved',
        ]);
        $subject = Subject::create(['name' => 'Mathematics']);
        $grade = GradeLevel::create(['name' => 'Class 8', 'sort_order' => 8]);
        $area = Area::create(['name' => 'Mirpur']);
        $requirement = TuitionRequirement::create([
            'user_id' => $student->id,
            'subject_id' => $subject->id,
            'grade_level_id' => $grade->id,
            'area_id' => $area->id,
            'budget_min' => 4000,
            'budget_max' => 6000,
            'preferred_times' => ['Evening'],
            'teaching_mode' => 'Online',
            'min_experience_years' => 0,
            'status' => 'active',
        ]);
        $application = Application::create([
            'tuition_requirement_id' => $requirement->id,
            'tutor_profile_id' => $profile->id,
            'initiated_by' => 'student',
            'status' => 'pending',
        ]);

        $this->actingAs($student)->postJson("/api/applications/{$application->id}/review", [
            'rating' => 5,
            'comment' => 'Very helpful tutor.',
        ])->assertUnprocessable();

        $application->update(['status' => 'accepted']);
        $this->actingAs($student)->postJson("/api/applications/{$application->id}/review", [
            'rating' => 5,
            'comment' => 'Very helpful tutor.',
        ])->assertCreated();

        $this->actingAs($student)->getJson('/api/applications')
            ->assertOk()
            ->assertJsonPath('applications.0.review.rating', 5)
            ->assertJsonPath('applications.0.review.status', 'pending')
            ->assertJsonPath('applications.0.can_review', false);

        $this->actingAs($tutor)->getJson('/api/reviews')
            ->assertOk()
            ->assertJsonPath('reviews.0.who', $student->name)
            ->assertJsonPath('reviews.0.title', 'Class 8 Mathematics')
            ->assertJsonPath('reviews.0.comment', 'Very helpful tutor.')
            ->assertJsonPath('reviews.0.status', 'pending');
    }
}
