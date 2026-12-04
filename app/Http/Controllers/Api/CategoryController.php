<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CarCategory;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    /**
     * Daftar kategori mobil publik (read-only).
     */
    public function index(): JsonResponse
    {
        $categories = CarCategory::query()
            ->orderBy('name')
            ->get(['id', 'name', 'description']);

        return response()->json([
            'data' => $categories,
        ]);
    }
}
