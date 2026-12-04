<?php

namespace App\Http\Controllers;

use App\Models\Car;
use App\Models\CarCategory;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomepageController extends Controller
{
    /**
     * Tampilkan halaman utama (homepage) dengan katalog mobil dari database.
     */
    public function index(): View
    {
        // Ambil kategori mobil untuk filter
        $categories = CarCategory::orderBy('name', 'asc')->get();

        // Ambil daftar mobil yang berstatus available dari database beserta relasi kategori dan galeri foto
        $cars = Car::with(['category', 'images'])
            ->withAvg(['reviews' => fn ($q) => $q->where('is_visible', true)], 'rating')
            ->withCount(['reviews' => fn ($q) => $q->where('is_visible', true)])
            ->where('status', 'available')
            ->orderBy('id', 'asc')
            ->get();

        // Ulasan unggulan yang dipilih admin untuk section testimoni di beranda
        $testimonials = Review::with(['user', 'car'])
            ->where('is_visible', true)
            ->where('is_featured', true)
            ->latestFirst()
            ->take(6)
            ->get();

        // Jika belum ada ulasan unggulan, tampilkan ulasan terbaru yang tampil
        if ($testimonials->isEmpty()) {
            $testimonials = Review::with(['user', 'car'])
                ->where('is_visible', true)
                ->latestFirst()
                ->take(6)
                ->get();
        }

        // Seluruh ulasan yang tampil untuk popup "Lihat semua ulasan"
        $allReviews = Review::with(['user', 'car'])
            ->where('is_visible', true)
            ->latestFirst()
            ->get();

        // Rating rata-rata dihitung dari ulasan yang tampil
        $averageRating = Review::where('is_visible', true)->avg('rating');

        return view('homepage', compact('cars', 'categories', 'testimonials', 'allReviews', 'averageRating'));
    }
}
