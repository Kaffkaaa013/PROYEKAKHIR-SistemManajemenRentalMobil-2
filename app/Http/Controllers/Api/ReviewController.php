<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    /**
     * Daftar ulasan publik yang ditampilkan (read-only).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 12)));
        $rating = $request->query('rating');
        $carId = $request->query('car_id');

        $reviews = Review::query()
            ->where('is_visible', true)
            ->with(['user:id,name', 'car:id,brand,name'])
            ->when(is_numeric($rating) && (int) $rating >= 1 && (int) $rating <= 5, fn ($q) => $q->where('rating', (int) $rating))
            ->when($carId, fn ($q) => $q->where('car_id', $carId))
            ->latestFirst()
            ->paginate($perPage)
            ->through(fn (Review $review) => [
                'id' => $review->id,
                'rating' => (int) $review->rating,
                'comment' => $review->comment,
                'created_at' => $review->created_at?->toIso8601String(),
                'user' => ['name' => $review->user?->name ?? 'Pelanggan'],
                'car' => $review->car ? [
                    'id' => $review->car->id,
                    'brand' => $review->car->brand,
                    'name' => $review->car->name,
                ] : null,
            ]);

        return response()->json([
            'data' => $reviews->items(),
            'meta' => [
                'current_page' => $reviews->currentPage(),
                'last_page' => $reviews->lastPage(),
                'per_page' => $reviews->perPage(),
                'total' => $reviews->total(),
            ],
        ]);
    }
}
