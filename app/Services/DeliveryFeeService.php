<?php

namespace App\Services;

use App\Models\DeliveryZone;
use App\Models\Setting;

class DeliveryFeeService
{
    public const AREA_JABODETABEK = 'jabodetabek';

    public const AREA_OUTSIDE = 'luar_jabodetabek';

    /**
     * Tentukan ongkos antar sepenuhnya di server dari metode pengambilan, area, dan zona.
     * Nominal dari browser tidak pernah dipakai.
     *
     * Status: none (tanpa ongkos), fixed (tarif otomatis), pending (menunggu input Admin).
     *
     * @return array{area:?string, zone:?string, fee:float, status:string}
     */
    public static function resolve(string $pickupType, ?string $area, ?int $zoneId): array
    {
        if ($pickupType !== 'delivery') {
            return ['area' => null, 'zone' => null, 'fee' => 0.0, 'status' => 'none'];
        }

        if ($area === self::AREA_JABODETABEK) {
            $zone = DeliveryZone::active()->findOrFail($zoneId);

            return ['area' => $area, 'zone' => $zone->name, 'fee' => (float) $zone->fee, 'status' => 'fixed'];
        }

        if (Setting::get('outside_delivery_mode') === 'fixed') {
            return [
                'area' => self::AREA_OUTSIDE,
                'zone' => 'Luar Jabodetabek',
                'fee' => (float) Setting::get('outside_delivery_fee'),
                'status' => 'fixed',
            ];
        }

        return ['area' => self::AREA_OUTSIDE, 'zone' => 'Luar Jabodetabek', 'fee' => 0.0, 'status' => 'pending'];
    }
}
