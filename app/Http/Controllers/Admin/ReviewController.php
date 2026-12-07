<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    /**
     * Toggle visibilitas ulasan di beranda (testimoni publik).
     */
    public function toggle(Review $review): RedirectResponse
    {
        $review->update(['is_public' => ! $review->is_public]);

        AuditLogger::log(
            $review->is_public ? 'review.published' : 'review.hidden',
            ($review->is_public ? 'Ulasan ditayangkan: ' : 'Ulasan disembunyikan: ').($review->reservation?->order_code ?? '#'.$review->id),
            $review,
            [
                'review_id' => $review->id,
                'rating' => $review->rating,
                'is_public' => $review->is_public,
            ],
        );

        return back()->with('status', $review->is_public ? 'Ulasan ditayangkan di beranda.' : 'Ulasan disembunyikan dari beranda.');
    }
}
