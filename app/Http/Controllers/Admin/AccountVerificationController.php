<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\UserNotification;
use App\Models\UserVerification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AccountVerificationController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');
        $verifications = UserVerification::with('user')
            ->when(in_array($status, ['pending', 'approved'], true), fn ($query) => $query->where('status', $status))
            ->latest('updated_at')
            ->simplePaginate(15)
            ->withQueryString();
        $counts = UserVerification::selectRaw('status, count(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        return view('admin.verifications.index', compact('verifications', 'status', 'counts'));
    }

    public function show(UserVerification $verification)
    {
        $verification->load(['user', 'verifier']);

        return view('admin.verifications.show', compact('verification'));
    }

    public function document(UserVerification $verification, string $document)
    {
        $columns = $verification->user->role === 'tutor'
            ? ['academic' => 'academic_document_path', 'identity' => 'identity_document_path']
            : ['nid' => 'nid_document_path', 'birth_certificate' => 'birth_certificate_document_path'];
        abort_unless(isset($columns[$document]), 404);
        $path = $verification->{$columns[$document]};
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }

    public function approve(Request $request, UserVerification $verification)
    {
        if ($verification->status !== 'pending') {
            return back()->with('error', 'Only accounts waiting for document verification can be approved.');
        }

        $verification->update([
            'status' => 'approved',
            'verified_at' => now(),
            'verified_by' => $request->user()->id,
        ]);
        UserNotification::create([
            'user_id' => $verification->user_id,
            'message' => 'Your account documents have been verified. You can now log in.',
        ]);
        ActivityLog::record($request->user()->id, 'account.verified', $verification->user->email);

        return redirect()->route('admin.verifications.index')->with('ok', "{$verification->user->name}'s account is verified.");
    }
}
