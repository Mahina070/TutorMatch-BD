<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TuitionRequirement;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'active');

        $posts = TuitionRequirement::with(['user', 'subject', 'gradeLevel', 'area'])
            ->when(in_array($status, ['active', 'closed', 'removed'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->simplePaginate(15)
            ->withQueryString();

        return view('admin.posts', compact('posts', 'status'));
    }

    public function close(Request $request, TuitionRequirement $post)
    {
        $post->update(['status' => 'closed']);
        ActivityLog::record($request->user()->id, 'post.closed', "#{$post->id}");
        return back()->with('ok', 'Post closed.');
    }

    public function remove(Request $request, TuitionRequirement $post)
    {
        $post->update(['status' => 'removed']);
        ActivityLog::record($request->user()->id, 'post.removed', "#{$post->id}");
        return back()->with('ok', 'Post removed from public view.');
    }
}
