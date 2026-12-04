<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    /**
     * Daftar seluruh ulasan untuk moderasi admin/petugas.
     */
    public function index(Request $request): View
    {
        $visibility = $request->query('visibility', 'all');
        $rating = $request->query('rating');

        $reviews = Review::with(['user', 'car', 'booking'])
            ->when($visibility === 'visible', fn ($q) => $q->where('is_visible', true))
            ->when($visibility === 'hidden', fn ($q) => $q->where('is_visible', false))
            ->when($rating !== null && $rating !== '', fn ($q) => $q->where('rating', (int) $rating))
            ->latestFirst()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Review::count(),
            'visible' => Review::where('is_visible', true)->count(),
            'hidden' => Review::where('is_visible', false)->count(),
            'avg' => Review::where('is_visible', true)->avg('rating'),
            'featured' => Review::where('is_featured', true)->where('is_visible', true)->count(),
        ];

        return view('admin.reviews.index', compact('reviews', 'stats', 'visibility', 'rating'));
    }

    /**
     * Toggle status unggulan ulasan (maksimal 6 ulasan tampil di beranda).
     */
    public function toggleFeatured(Review $review): RedirectResponse
    {
        if (! $review->is_featured && ! $review->is_visible) {
            return back()->with('error', 'Ulasan tersembunyi tidak dapat ditandai sebagai unggulan. Tampilkan dulu ulasannya.');
        }

        if (! $review->is_featured) {
            $featuredCount = Review::where('is_featured', true)->where('is_visible', true)->count();

            if ($featuredCount >= 6) {
                return back()->with('error', 'Maksimal 6 ulasan unggulan. Hapus salah satu dulu.');
            }
        }

        $review->update(['is_featured' => ! $review->is_featured]);

        $statusLabel = $review->is_featured ? 'ditandai sebagai unggulan' : 'dihapus dari unggulan';

        AdminActivityLog::log('review.featured', $review, "Ulasan #{$review->id} {$statusLabel}.");

        return back()->with('success', "Ulasan berhasil {$statusLabel}.");
    }

    /**
     * Toggle visibilitas ulasan (tampil/sembunyi di publik).
     */
    public function toggleVisibility(Review $review): RedirectResponse
    {
        $review->update(['is_visible' => ! $review->is_visible]);

        $statusLabel = $review->is_visible ? 'ditampilkan' : 'disembunyikan';

        AdminActivityLog::log('review.visibility', $review, "Ulasan #{$review->id} {$statusLabel}.");

        return back()->with('success', "Ulasan berhasil {$statusLabel}.");
    }
}
