<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\TutorProfile;
use App\Models\User;
use App\Models\UserVerification;
use App\Support\ApiFormat;
use App\Support\ApiRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AuthController extends Controller
{
    public function me(Request $request)
    {
        $user = $request->user();

        // Admins use /admin; on the public site they count as guests.
        if (! $user || $user->role === 'admin' || $user->status !== 'active' || ! $user->isVerified()) {
            return response()->json(['user' => null]);
        }
        return response()->json(['user' => ApiFormat::me($user)]);
    }

    public function register(Request $request)
    {
        $request->merge([
            'phone' => ApiRules::normalizePhone($request->input('phone')),
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $rules = [
            'role' => ['required', 'in:student,tutor'],
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'phone' => ['required', 'regex:/^01\d{9}$/'],
        ];
        $documentRules = ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'];
        $rules += $request->input('role') === 'tutor'
            ? [
                'academic_document_type' => ['required', Rule::in(['admission_slip', 'university_id_card', 'academic_certificate'])],
                'academic_document' => $documentRules,
                'identity_document_type' => ['required', Rule::in(['nid', 'passport', 'birth_certificate'])],
                'identity_document' => $documentRules,
            ]
            : [
                'nid_document' => $documentRules,
                'birth_certificate_document' => $documentRules,
            ];
        $rules += $request->input('role') === 'tutor'
            ? ApiRules::tutor()
            : [
                'area' => ['required', Rule::exists('areas', 'name')],
                'times' => ['required', 'array', 'min:1'],
                'times.*' => [Rule::in(ApiFormat::TIMES)],
            ];

        $data = $request->validate($rules, [
            'email.unique' => 'This email is already registered. Please log in.',
            'phone.regex' => 'Enter a valid phone number, like 01712345678.',
        ]);

        $storedPaths = [];
        try {
            $user = DB::transaction(function () use ($data, $request, &$storedPaths) {
                $attributes = [
                    'name' => trim($data['name']),
                    'email' => $data['email'],
                    'password' => $data['password'],   // hashed by the User model
                    'role' => $data['role'],           // validated above: student or tutor only
                    'phone' => $data['phone'],
                    'status' => 'active',
                ];
                if ($data['role'] === 'student') {
                    $attributes['area_id'] = Area::where('name', $data['area'])->value('id');
                    $attributes['preferred_times'] = array_values($data['times']);
                }
                $user = User::create($attributes);

                if ($data['role'] === 'tutor') {
                    $profile = TutorProfile::create(['user_id' => $user->id, 'verification_status' => 'draft']);
                    ApiRules::saveTutor($profile, $data);
                }

                $verification = UserVerification::create([
                    'user_id' => $user->id,
                    'academic_document_type' => $data['academic_document_type'] ?? null,
                    'identity_document_type' => $data['identity_document_type'] ?? null,
                    'status' => 'pending',
                ]);
                $documents = $data['role'] === 'tutor'
                    ? ['academic_document' => 'academic_document_path', 'identity_document' => 'identity_document_path']
                    : ['nid_document' => 'nid_document_path', 'birth_certificate_document' => 'birth_certificate_document_path'];
                foreach ($documents as $input => $column) {
                    $path = $request->file($input)->store("verification-documents/{$user->id}", 'local');
                    if (! $path) {
                        throw new RuntimeException('Unable to store a verification document.');
                    }
                    $storedPaths[] = $path;
                    $verification->setAttribute($column, $path);
                }
                $verification->save();

                return $user;
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($storedPaths);
            throw $exception;
        }

        ActivityLog::record($user->id, 'user.registered', $user->role);

        return response()->json([
            'message' => 'Your documents were submitted for review. You can log in after an administrator approves your account.',
        ], 202);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['email' => 'Email or password is incorrect.']);
        }
        if ($user->role === 'admin') {
            throw ValidationException::withMessages(['email' => 'Administrators sign in at /admin/login.']);
        }
        if (! $user->isVerified()) {
            throw ValidationException::withMessages(['email' => 'Your account is awaiting document verification by an administrator.']);
        }
        if ($user->status !== 'active') {
            throw ValidationException::withMessages(['email' => 'This account has been suspended. Please contact support.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json(['user' => ApiFormat::me($user)]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // The CSRF token changed, so the page needs the new one for its next POST.
        return response()->json(['csrf' => csrf_token()]);
    }
}
