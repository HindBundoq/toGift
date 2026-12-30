<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// Admins approve or reject; they never edit what a user wrote.
class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    public function index(Request $request): View
    {
        $status = $request->string('status', 'flagged')->toString();
        if (! in_array($status, ['pending', 'approved', 'flagged', 'rejected', 'all'], true)) {
            $status = 'flagged';
        }
        if ($status === 'pending') {
            $status = 'flagged';
        }
        $search = trim($request->string('q')->toString());
        $userId = $request->integer('user_id');
        $rating = $request->integer('rating');

        return view('pages.admin.reviews', [
            'reviews' => Review::with(['user', 'product'])
                ->when($status === 'flagged', fn ($q) => $q->whereIn('moderation_status', ['flagged', 'pending']))
                ->when(in_array($status, ['approved', 'rejected'], true), fn ($q) => $q->where('moderation_status', $status))
                ->when($userId, fn ($q) => $q->where('user_id', $userId))
                ->when($search !== '', function ($query) use ($search) {
                    $query->where(function ($query) use ($search) {
                        $query->where('comment', 'like', '%'.$search.'%')
                            ->orWhereHas('product', fn ($q) => $q->where('name', 'like', '%'.$search.'%'))
                            ->orWhereHas('user', fn ($q) => $q->whereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%'.$search.'%']));
                    });
                })
                ->when($rating >= 1 && $rating <= 5, fn ($q) => $q->where('rating', $rating))
                ->latest()->paginate(20)->withQueryString(),
            'status' => $status,
            'userId' => $userId,
            'search' => $search,
            'rating' => $rating,
            'counts' => Review::when($userId, fn ($q) => $q->where('user_id', $userId))->selectRaw('moderation_status, count(*) as total')->groupBy('moderation_status')->pluck('total', 'moderation_status'),
        ]);
    }

    public function approve(Review $review): RedirectResponse
    {
        $this->reviews->approve($review);

        return back()->with('success', 'Review published.');
    }

    public function reject(Review $review): RedirectResponse
    {
        $this->reviews->reject($review);

        return back()->with('success', 'Review rejected. The author was notified.');
    }
}
