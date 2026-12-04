<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Car;
use App\Services\PublicStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarController extends Controller
{
    /**
     * Daftar mobil publik yang tersedia (read-only).
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = min(50, max(1, (int) $request->query('per_page', 12)));
        $search = trim((string) $request->query('search', ''));
        $categoryId = $request->query('category_id');
        $minPrice = $request->query('min_price');
        $maxPrice = $request->query('max_price');
        $sort = (string) $request->query('sort', 'newest');

        $query = Car::query()
            ->with('category:id,name')
            ->where('status', 'available')
            ->withAvg(['reviews' => fn ($q) => $q->where('is_visible', true)], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->where('is_visible', true)])
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('brand', 'like', "%{$search}%")
                        ->orWhere('plate_number', 'like', "%{$search}%");
                });
            })
            ->when(is_numeric($minPrice), fn ($q) => $q->where('price_per_day', '>=', (float) $minPrice))
            ->when(is_numeric($maxPrice), fn ($q) => $q->where('price_per_day', '<=', (float) $maxPrice));

        match ($sort) {
            'price_asc' => $query->orderBy('price_per_day', 'asc'),
            'price_desc' => $query->orderBy('price_per_day', 'desc'),
            default => $query->latest('id'),
        };

        $cars = $query->paginate($perPage)->through(fn (Car $car) => [
            'id' => $car->id,
            'brand' => $car->brand,
            'name' => $car->name,
            'plate_number' => $car->plate_number,
            'category' => $car->category ? ['id' => $car->category->id, 'name' => $car->category->name] : null,
            'price_per_day' => (float) $car->price_per_day,
            'year' => $car->year,
            'transmission' => $car->transmission,
            'seats' => $car->seats,
            'image_url' => $car->image_url,
            'rating_avg' => $car->reviews_avg_rating !== null ? round((float) $car->reviews_avg_rating, 2) : null,
            'reviews_count' => (int) ($car->reviews_count ?? 0),
        ]);

        return response()->json([
            'data' => $cars->items(),
            'meta' => [
                'current_page' => $cars->currentPage(),
                'last_page' => $cars->lastPage(),
                'per_page' => $cars->perPage(),
                'total' => $cars->total(),
            ],
        ]);
    }

    /**
     * Detail mobil publik yang tersedia (read-only).
     */
    public function show(int $id): JsonResponse
    {
        $car = Car::query()
            ->with([
                'category:id,name',
                'images:id,car_id,image_path',
            ])
            ->where('status', 'available')
            ->withAvg(['reviews' => fn ($q) => $q->where('is_visible', true)], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->where('is_visible', true)])
            ->find($id);

        if (! $car) {
            return response()->json(['message' => 'Mobil tidak ditemukan atau sedang tidak tersedia.'], 404);
        }

        $reviews = $car->reviews()
            ->where('is_visible', true)
            ->with('user:id,name')
            ->latestFirst()
            ->limit(10)
            ->get()
            ->map(fn ($review) => [
                'id' => $review->id,
                'user' => ['name' => $review->user?->name ?? 'Pelanggan'],
                'rating' => (int) $review->rating,
                'comment' => $review->comment,
                'created_at' => $review->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'data' => [
                'id' => $car->id,
                'brand' => $car->brand,
                'name' => $car->name,
                'plate_number' => $car->plate_number,
                'category' => $car->category ? ['id' => $car->category->id, 'name' => $car->category->name] : null,
                'price_per_day' => (float) $car->price_per_day,
                'year' => $car->year,
                'transmission' => $car->transmission,
                'seats' => $car->seats,
                'description' => $car->description,
                'image_url' => $car->image_url,
                'images' => $car->images->map(fn ($img) => PublicStorageService::url($img->image_path)),
                'rating_avg' => $car->reviews_avg_rating !== null ? round((float) $car->reviews_avg_rating, 2) : null,
                'reviews_count' => (int) ($car->reviews_count ?? 0),
                'reviews' => $reviews,
            ],
        ]);
    }
}
