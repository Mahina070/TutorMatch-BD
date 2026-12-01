<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Review;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'pending');

        $reviews = Review::with(['reviewer', 'tutorProfile.user'])
            ->when(in_array($status, ['pending', 'published', 'hidden'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->simplePaginate(15)
            ->withQueryString();

        return view('admin.reviews', compact('reviews', 'status'));
    }

    public function approve(Request $request, Review $review)
    {
        $review->update(['status' => 'published']);
        ActivityLog::record($request->user()->id, 'review.published', "#{$review->id}");
        return back()->with('ok', 'Review published.');
    }

    public function hide(Request $request, Review $review)
    {
        $review->update(['status' => 'hidden']);
        ActivityLog::record($request->user()->id, 'review.hidden', "#{$review->id}");
        return back()->with('ok', 'Review hidden.');
    }
}
