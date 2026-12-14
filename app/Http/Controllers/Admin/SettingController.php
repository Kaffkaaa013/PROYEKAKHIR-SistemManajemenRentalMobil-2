<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryZone;
use App\Models\Setting;
use App\Services\PublicStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        $settings = [];
        foreach (array_keys(Setting::DEFAULTS) as $key) {
            $settings[$key] = Setting::get($key);
        }
        $settings['qris_url'] = Setting::qrisUrl();
        $zones = DeliveryZone::orderBy('name')->get();

        return view('admin.settings.edit', compact('settings', 'zones'));
    }

    public function update(Request $request): RedirectResponse
    {
        // ini validasi: input form pengaturan sistem, tarif, zona antar, profil perusahaan, dan gambar QRIS
        $validated = $request->validate([
            'payment_deadline_minutes' => ['required', 'integer', 'min:5', 'max:10080'],
            'driver_fee_per_day' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'deposit_amount' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'late_fee_per_day' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'outside_delivery_mode' => ['required', 'in:fixed,manual'],
            'outside_delivery_fee' => ['required_if:outside_delivery_mode,fixed', 'nullable', 'numeric', 'min:0', 'max:100000000'],
            'zones' => ['nullable', 'array'],
            'zones.*.fee' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'zones.*.is_active' => ['nullable', 'boolean'],
            'new_zone_name' => ['nullable', 'string', 'max:80', 'unique:delivery_zones,name'],
            'new_zone_fee' => ['nullable', 'required_with:new_zone_name', 'numeric', 'min:0', 'max:100000000'],
            'company_name' => ['required', 'string', 'max:100'],
            'company_address' => ['required', 'string', 'max:255'],
            'company_phone' => ['required', 'string', 'max:30'],
            'company_email' => ['required', 'email', 'max:100'],
            'company_hours' => ['nullable', 'string', 'max:100'],
            'bank_info' => ['nullable', 'string', 'max:1000'],
            'qris_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'payment_deadline_minutes.min' => 'Tenggat pembayaran minimal 5 menit.',
        ]);

        foreach ([
            'payment_deadline_minutes', 'driver_fee_per_day', 'deposit_amount', 'late_fee_per_day',
            'outside_delivery_mode', 'company_name', 'company_address', 'company_phone', 'company_email',
        ] as $key) {
            Setting::set($key, $validated[$key]);
        }
        Setting::set('outside_delivery_fee', $validated['outside_delivery_fee'] ?? Setting::get('outside_delivery_fee'));
        Setting::set('company_hours', $validated['company_hours'] ?? '');

        foreach ($validated['zones'] ?? [] as $zoneId => $row) {
            DeliveryZone::whereKey((int) $zoneId)->update([
                'fee' => $row['fee'],
                'is_active' => ! empty($row['is_active']),
            ]);
        }

        if (! empty($validated['new_zone_name'])) {
            DeliveryZone::create(['name' => trim($validated['new_zone_name']), 'fee' => $validated['new_zone_fee'], 'is_active' => true]);
        }
        Setting::set('bank_info', $validated['bank_info'] ?? '');

        if ($request->hasFile('qris_image')) {
            PublicStorageService::delete(Setting::get('qris_image'));
            Setting::set('qris_image', PublicStorageService::store($request->file('qris_image'), 'settings'));
        }

        \App\Models\AdminActivityLog::log('settings.updated', null, 'Pengaturan sistem diperbarui.');

        return back()->with('success', 'Pengaturan sistem berhasil disimpan.');
    }
}