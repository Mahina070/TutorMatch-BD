<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\GradeLevel;
use App\Models\Subject;
use App\Models\User;
use App\Models\UserVerification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountDocumentVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_account_requires_both_documents_and_admin_approval_before_login(): void
    {
        Storage::fake('local');
        $area = Area::create(['name' => 'Mirpur']);
        $response = $this->withHeader('Accept', 'application/json')->post('/api/register', [
            'role' => 'student',
            'name' => 'Parent One',
            'email' => 'parent@example.com',
            'password' => 'password123',
            'phone' => '01712345678',
            'area' => $area->name,
            'times' => ['Evening'],
            'nid_document' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
            'birth_certificate_document' => UploadedFile::fake()->create('birth-certificate.pdf', 100, 'application/pdf'),
        ]);

        $response->assertStatus(202)->assertJsonMissingPath('user');
        $user = User::where('email', 'parent@example.com')->firstOrFail();
        $verification = $user->verification;

        $this->assertSame('pending', $verification->status);
        $this->assertNotNull($verification->nid_document_path);
        $this->assertNotNull($verification->birth_certificate_document_path);
        Storage::disk('local')->assertExists($verification->nid_document_path);
        Storage::disk('local')->assertExists($verification->birth_certificate_document_path);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->get(route('admin.verifications.document', [$verification, 'nid']))
            ->assertRedirect(route('admin.login'));
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $this->actingAs($admin)
            ->get(route('admin.verifications.index'))
            ->assertOk()
            ->assertSee('Parent One');
        $this->actingAs($admin)
            ->get(route('admin.verifications.show', $verification))
            ->assertOk()
            ->assertSee('Download National ID');
        $this->actingAs($admin)
            ->get(route('admin.verifications.document', [$verification, 'nid']))
            ->assertOk();
        $this->actingAs($admin)
            ->post(route('admin.verifications.approve', $verification))
            ->assertRedirect(route('admin.verifications.index'));

        $this->assertDatabaseHas('user_verifications', [
            'id' => $verification->id,
            'status' => 'approved',
            'verified_by' => $admin->id,
        ]);
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password123'])
            ->assertOk()
            ->assertJsonPath('user.role', 'student');
    }

    public function test_tutor_registration_requires_allowed_academic_and_identity_document_types(): void
    {
        Storage::fake('local');
        $area = Area::create(['name' => 'Dhanmondi']);
        Subject::create(['name' => 'Mathematics']);
        GradeLevel::create(['name' => 'Class 8', 'sort_order' => 8]);

        $this->withHeader('Accept', 'application/json')->post('/api/register', [
            'role' => 'tutor',
            'name' => 'Tutor One',
            'email' => 'tutor@example.com',
            'password' => 'password123',
            'phone' => '01712345678',
            'subjects' => ['Mathematics'],
            'classes' => ['Class 8'],
            'areas' => [$area->name],
            'times' => ['Evening'],
            'modes' => ['Online'],
            'fee' => 5000,
            'experience' => 1,
            'academic_document_type' => 'university_id_card',
            'academic_document' => UploadedFile::fake()->create('university-id.pdf', 100, 'application/pdf'),
            'identity_document_type' => 'passport',
            'identity_document' => UploadedFile::fake()->create('passport.pdf', 100, 'application/pdf'),
        ])->assertStatus(202);

        $verification = UserVerification::whereHas('user', fn ($query) => $query->where('email', 'tutor@example.com'))->firstOrFail();
        $this->assertSame('university_id_card', $verification->academic_document_type);
        $this->assertSame('passport', $verification->identity_document_type);
        $this->assertSame('pending', $verification->status);

        $this->withHeader('Accept', 'application/json')->post('/api/register', [
            'role' => 'tutor',
            'name' => 'Tutor Two',
            'email' => 'tutor2@example.com',
            'password' => 'password123',
            'phone' => '01712345678',
            'subjects' => ['Mathematics'],
            'classes' => ['Class 8'],
            'areas' => [$area->name],
            'times' => ['Evening'],
            'modes' => ['Online'],
            'fee' => 5000,
            'experience' => 1,
            'academic_document_type' => 'transcript',
            'academic_document' => UploadedFile::fake()->create('academic.pdf', 100, 'application/pdf'),
            'identity_document_type' => 'passport',
            'identity_document' => UploadedFile::fake()->create('identity.pdf', 100, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('academic_document_type');
    }

    public function test_student_registration_cannot_skip_identity_documents(): void
    {
        $area = Area::create(['name' => 'Uttara']);

        $this->withHeader('Accept', 'application/json')->post('/api/register', [
            'role' => 'student',
            'name' => 'Parent One',
            'email' => 'parent@example.com',
            'password' => 'password123',
            'phone' => '01712345678',
            'area' => $area->name,
            'times' => ['Evening'],
            'nid_document' => UploadedFile::fake()->create('nid.pdf', 100, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('birth_certificate_document');

        $this->assertDatabaseMissing('users', ['email' => 'parent@example.com']);
    }
}
