<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewRequest;
use App\Models\Review;
use App\Models\Role;
use App\Models\SystemNotification;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function store(ReviewRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->safe()->except('profile_image');
        if ($request->hasFile('profile_image')) {
            $data['profile_image'] = $request->file('profile_image')->store('reviews', 'public');
        }
        $review = Review::create($data + ['status' => 'pending']);
        $adminRoleIds = Role::whereIn('slug', ['super-admin', 'admin', 'manager'])->pluck('id');
        foreach (\App\Models\User::whereIn('role_id', $adminRoleIds)->get() as $user) {
            SystemNotification::create(['user_id' => $user->id, 'type' => 'review', 'title' => 'Review awaiting moderation', 'message' => $review->name.' left a '.$review->rating.'-star review.', 'data' => ['review_id' => $review->id]]);
        }
        $logger->log('reviews', 'created', $review->name.' submitted a review for moderation.');

        return back()->with('success', 'Thank you. Your review is awaiting approval.');
    }
}
