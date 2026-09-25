<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\ReviewReply;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $reviews = Review::with(['replies.user'])->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))->latest()->paginate(15)->withQueryString();
        return view('admin.reviews.index', compact('reviews'));
    }

    public function update(Request $request, Review $review, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:pending,approved,rejected,hidden'], 'featured' => ['nullable', 'boolean'], 'verified_customer' => ['nullable', 'boolean']]);
        $review->update($data + ['featured' => $request->boolean('featured'), 'verified_customer' => $request->boolean('verified_customer')]);
        $logger->log('reviews', 'moderated', 'Admin marked '.$review->name.' review '.$review->status.'.');
        return back()->with('success', 'Review moderation saved.');
    }

    public function reply(Request $request, Review $review, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['reply' => ['required', 'string', 'max:2000']]);
        ReviewReply::create(['review_id' => $review->id, 'user_id' => $request->user()->id, 'reply' => $data['reply']]);
        $logger->log('reviews', 'replied', 'Admin replied to '.$review->name.' review.');
        return back()->with('success', 'Reply published.');
    }

    public function destroy(Review $review, ActivityLogger $logger): RedirectResponse
    {
        $review->delete();
        $logger->log('reviews', 'deleted', 'Admin deleted a review.');
        return back()->with('success', 'Review deleted.');
    }
}
