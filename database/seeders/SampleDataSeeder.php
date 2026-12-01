<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Area;
use App\Models\GradeLevel;
use App\Models\Review;
use App\Models\Subject;
use App\Models\TuitionRequirement;
use App\Models\TutorProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample data taken from the team's frontend demo (6 verified tutors, 4 tuition posts, 8 reviews)
 * plus 3 tutors in other verification states so the admin page has something to work with.
 * All sample accounts use the password: password
 */
class SampleDataSeeder extends Seeder
{
    private function classes(int $from, int $to): array
    {
        return array_map(fn ($n) => "Class $n", range($from, $to));
    }

    public function run(): void
    {
        $rafiq = $this->tutor([
            'email' => 'rafiq@example.com', 'name' => 'Rafiq Ahmed', 'phone' => '01711000000',
            'education' => 'B.Sc. in Mathematics, University of Dhaka',
            'bio' => 'Patient teacher who builds concepts step by step and gives weekly practice sheets.',
            'exp' => 6, 'fee' => 5000, 'modes' => ['Home tuition', 'Online'],
            'subjects' => ['Mathematics', 'Physics'], 'classes' => $this->classes(6, 10),
            'areas' => ['Mirpur', 'Pallabi'], 'times' => ['Evening', 'Night'],
        ]);
        $nusrat = $this->tutor([
            'email' => 'nusrat@example.com', 'name' => 'Nusrat Sultana', 'phone' => '01711000001',
            'education' => 'B.A. in English, Dhaka College',
            'bio' => 'Focuses on reading, writing and confident speaking for younger students.',
            'exp' => 4, 'fee' => 4000, 'modes' => ['Home tuition'],
            'subjects' => ['English', 'Bangla'], 'classes' => $this->classes(3, 8),
            'areas' => ['Dhanmondi'], 'times' => ['Afternoon', 'Evening'],
        ]);
        $tanvir = $this->tutor([
            'email' => 'tanvir@example.com', 'name' => 'Tanvir Hasan', 'phone' => '01711000002',
            'education' => 'MBBS student, Dhaka Medical College',
            'bio' => 'HSC specialist with a clear, exam-focused teaching plan.',
            'exp' => 5, 'fee' => 7000, 'modes' => ['Home tuition', 'Online'],
            'subjects' => ['Chemistry', 'Biology'], 'classes' => ['HSC'],
            'areas' => ['Uttara'], 'times' => ['Evening'],
        ]);
        $sabrina = $this->tutor([
            'email' => 'sabrina@example.com', 'name' => 'Sabrina Karim', 'phone' => '01711000003',
            'education' => 'B.Sc. in Statistics, Jahangirnagar University',
            'bio' => 'Friendly and organised. Uses real-life examples to make maths easy.',
            'exp' => 3, 'fee' => 4500, 'modes' => ['Home tuition'],
            'subjects' => ['Mathematics'], 'classes' => $this->classes(5, 9),
            'areas' => ['Pallabi', 'Mirpur'], 'times' => ['Morning', 'Evening'],
        ]);
        $imran = $this->tutor([
            'email' => 'imran@example.com', 'name' => 'Md. Imran', 'phone' => '01711000004',
            'education' => 'B.Sc. in EEE, BUET',
            'bio' => 'Strong in problem solving and exam preparation.',
            'exp' => 2, 'fee' => 6500, 'modes' => ['Home tuition', 'Online'],
            'subjects' => ['Mathematics', 'Physics'], 'classes' => $this->classes(7, 10),
            'areas' => ['Mohammadpur'], 'times' => ['Evening', 'Night'],
        ]);
        $farhana = $this->tutor([
            'email' => 'farhana@example.com', 'name' => 'Farhana Islam', 'phone' => '01711000005',
            'education' => 'M.Sc. in Mathematics, Dhaka University',
            'bio' => 'Experienced with school syllabus and regular tests.',
            'exp' => 7, 'fee' => 3500, 'modes' => ['Home tuition'],
            'subjects' => ['Mathematics', 'Biology'], 'classes' => $this->classes(6, 8),
            'areas' => ['Demra'], 'times' => ['Morning', 'Afternoon'],
        ]);

        // Tutors waiting for the admin (to try the verification page)
        $this->tutor([
            'email' => 'tahmina@example.com', 'name' => 'Tahmina Akter', 'phone' => '01711000006',
            'education' => 'B.Sc. in Physics, Jagannath University', 'bio' => 'Loves experiments and clear explanations.',
            'exp' => 1, 'fee' => 4000, 'modes' => ['Home tuition'],
            'subjects' => ['Physics', 'Mathematics'], 'classes' => $this->classes(8, 10),
            'areas' => ['Gulshan', 'Banani'], 'times' => ['Evening'], 'status' => 'submitted',
        ]);
        $this->tutor([
            'email' => 'shakib@example.com', 'name' => 'Shakib Hossain', 'phone' => '01711000007',
            'education' => 'B.A. in English, Dhaka University', 'bio' => 'Spoken English and IELTS basics.',
            'exp' => 2, 'fee' => 5000, 'modes' => ['Online'],
            'subjects' => ['English'], 'classes' => $this->classes(6, 10),
            'areas' => ['Uttara'], 'times' => ['Night'], 'status' => 'submitted',
        ]);
        $this->tutor([
            'email' => 'new.tutor@example.com', 'name' => 'Ayesha Noor', 'phone' => '01711000008',
            'education' => null, 'bio' => null,
            'exp' => 0, 'fee' => 3000, 'modes' => ['Home tuition'],
            'subjects' => ['Bangla'], 'classes' => $this->classes(3, 5),
            'areas' => ['Mirpur'], 'times' => ['Afternoon'], 'status' => 'draft',
        ]);

        // The 4 tuition posts from the frontend demo
        $posts = [
            ['parent.mirpur@example.com', 'Parent from Mirpur', 'Mathematics', 'Class 8', 'Mirpur', 4000, 6000, ['Evening'], 'Needs help with algebra and geometry. Exam in three months.'],
            ['parent.pallabi@example.com', 'Parent from Pallabi', 'Physics', 'Class 9', 'Pallabi', 5000, 6000, ['Night'], 'Regular practice and weekly tests.'],
            ['student.uttara@example.com', 'Student from Uttara', 'Chemistry', 'HSC', 'Uttara', 6000, 8000, ['Evening'], 'HSC final preparation, organic chemistry is the weak part.'],
            ['parent.dhanmondi@example.com', 'Parent from Dhanmondi', 'English', 'Class 5', 'Dhanmondi', 3000, 4000, ['Afternoon'], 'Spoken English and grammar basics.'],
        ];
        $created = [];
        foreach ($posts as [$email, $name, $subject, $class, $area, $min, $max, $times, $notes]) {
            $student = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'password', 'role' => 'student', 'status' => 'active',
                'phone' => '0181' . random_int(1000000, 9999999),
                'area_id' => Area::where('name', $area)->value('id'), 'preferred_times' => $times,
            ]);
            $requirement = TuitionRequirement::updateOrCreate(
                ['user_id' => $student->id, 'subject_id' => Subject::where('name', $subject)->value('id')],
                [
                    'grade_level_id' => GradeLevel::where('name', $class)->value('id'),
                    'area_id' => Area::where('name', $area)->value('id'),
                    'budget_min' => $min, 'budget_max' => $max, 'preferred_times' => $times,
                    'teaching_mode' => 'Home tuition', 'notes' => $notes, 'status' => 'active',
                ]
            );
            $requirement->subjects()->sync([$requirement->subject_id]);
            $created[] = $requirement;
        }

        // Two pending applications on the Mirpur maths post
        foreach ([$rafiq, $sabrina] as $tutor) {
            Application::updateOrCreate(
                ['tuition_requirement_id' => $created[0]->id, 'tutor_profile_id' => $tutor->id],
                ['initiated_by' => 'tutor', 'message' => 'I would like to teach your child.', 'status' => 'pending']
            );
        }

        // Reviews from the demo. Each needs a confirmed (accepted) tuition behind it.
        $reviews = [
            [$rafiq,   'Parent, Mirpur',     "My son's maths marks improved in two months.", 5],
            [$rafiq,   'Student, Class 9',   'Explains difficult topics in a simple way.', 5],
            [$nusrat,  'Parent, Dhanmondi',  'Very caring and always on time.', 5],
            [$tanvir,  'Student, HSC',       'Best chemistry tutor I have had.', 5],
            [$tanvir,  'Parent, Uttara',     'Strong results in the board exam.', 5],
            [$sabrina, 'Parent, Pallabi',    'My daughter now enjoys maths.', 4],
            [$imran,   'Student, Class 10',  'Great for tough problems.', 4],
            [$farhana, 'Parent, Demra',      'Reasonable fee and very dedicated.', 5],
        ];
        foreach ($reviews as $i => [$tutor, $who, $comment, $rating]) {
            $reviewer = User::updateOrCreate(['email' => 'reviewer' . ($i + 1) . '@example.com'], [
                'name' => $who, 'password' => 'password', 'role' => 'student', 'status' => 'active',
            ]);
            $req = TuitionRequirement::updateOrCreate(
                ['user_id' => $reviewer->id, 'subject_id' => $tutor->subjects->first()->id],
                [
                    'grade_level_id' => $tutor->gradeLevels->first()->id,
                    'area_id' => $tutor->areas->first()->id,
                    'budget_min' => 0, 'budget_max' => $tutor->monthly_fee,
                    'preferred_times' => $tutor->available_times, 'teaching_mode' => 'Home tuition',
                    'status' => 'closed',
                ]
            );
            $app = Application::updateOrCreate(
                ['tuition_requirement_id' => $req->id, 'tutor_profile_id' => $tutor->id],
                ['initiated_by' => 'student', 'status' => 'accepted', 'decided_at' => now()]
            );
            Review::updateOrCreate(
                ['application_id' => $app->id],
                ['tutor_profile_id' => $tutor->id, 'reviewer_id' => $reviewer->id,
                 'rating' => $rating, 'comment' => $comment, 'status' => 'published']
            );
        }

        // One review waiting for the admin to approve
        $pendingApp = Application::where('status', 'accepted')->where('tutor_profile_id', $imran->id)->first();
        $pendingReviewer = User::updateOrCreate(['email' => 'reviewer9@example.com'], [
            'name' => 'Parent, Mohammadpur', 'password' => 'password', 'role' => 'student', 'status' => 'active',
        ]);
        $pendingReq = TuitionRequirement::updateOrCreate(
            ['user_id' => $pendingReviewer->id, 'subject_id' => $pendingApp->requirement->subject_id],
            ['grade_level_id' => $pendingApp->requirement->grade_level_id, 'area_id' => $pendingApp->requirement->area_id,
             'budget_min' => 0, 'budget_max' => 7000, 'status' => 'closed']
        );
        $pendingReq->subjects()->sync([$pendingReq->subject_id]);
        $pendingApp2 = Application::updateOrCreate(
            ['tuition_requirement_id' => $pendingReq->id, 'tutor_profile_id' => $imran->id],
            ['initiated_by' => 'student', 'status' => 'accepted', 'decided_at' => now()]
        );
        Review::updateOrCreate(
            ['application_id' => $pendingApp2->id],
            ['tutor_profile_id' => $imran->id, 'reviewer_id' => $pendingReviewer->id,
             'rating' => 3, 'comment' => 'Good tutor but sometimes late.', 'status' => 'pending']
        );
    }

    private function tutor(array $d): TutorProfile
    {
        $user = User::updateOrCreate(['email' => $d['email']], [
            'name' => $d['name'], 'password' => 'password', 'role' => 'tutor',
            'phone' => $d['phone'], 'status' => 'active',
        ]);
        $status = $d['status'] ?? 'approved';

        $profile = TutorProfile::updateOrCreate(['user_id' => $user->id], [
            'education' => $d['education'], 'bio' => $d['bio'],
            'experience_years' => $d['exp'], 'monthly_fee' => $d['fee'],
            'teaching_modes' => $d['modes'], 'available_times' => $d['times'],
            'verification_status' => $status,
            'submitted_at' => $status === 'draft' ? null : now(),
            'verified_at' => $status === 'approved' ? now() : null,
        ]);
        $profile->subjects()->sync(Subject::whereIn('name', $d['subjects'])->pluck('id'));
        $profile->gradeLevels()->sync(GradeLevel::whereIn('name', $d['classes'])->pluck('id'));
        $profile->areas()->sync(Area::whereIn('name', $d['areas'])->pluck('id'));

        return $profile->load(['subjects', 'gradeLevels', 'areas']);
    }
}
