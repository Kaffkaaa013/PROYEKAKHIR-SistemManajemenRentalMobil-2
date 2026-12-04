<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class SettingController extends Controller
{
    /**
     * Informasi publik perusahaan, rekening, QRIS, denda, dan jam operasional (read-only).
     */
    public function publicInfo(): JsonResponse
    {
        return response()->json([
            'data' => [
                'company_name' => Setting::get('company_name'),
                'company_hours' => Setting::get('company_hours'),
                'bank_info' => Setting::get('bank_info'),
                'qris_url' => Setting::qrisUrl(),
                'late_fee_per_day' => (float) Setting::get('late_fee_per_day', 100000),
                'outside_delivery_mode' => Setting::get('outside_delivery_mode'),
                'outside_delivery_fee' => (float) Setting::get('outside_delivery_fee', 250000),
            ],
        ]);
    }
}
