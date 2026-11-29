<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Holiday;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class MasterDataService
{
    public const CACHE_RATES_KEY = 'klaimku.master.rates';
    public const CACHE_HOLIDAYS_KEY = 'klaimku.master.holidays';
    public const CACHE_CATEGORIES_KEY = 'klaimku.master.categories';
    public const CACHE_SETTINGS_KEY = 'klaimku.master.settings';

    public static function rates(): array
    {
        return Cache::remember(self::CACHE_RATES_KEY, 3600, function () {
            $defaults = [
                'um_jabodetabek' => (int) config('klaimku.rates.um_jabodetabek', 40000),
                'um_luar_kota' => (int) config('klaimku.rates.um_luar_kota', 100000),
                'mobil_per_km' => (int) config('klaimku.rates.mobil_per_km', 1500),
                'motor_per_km' => (int) config('klaimku.rates.motor_per_km', 1200),
            ];

            if (!Schema::hasTable('app_settings')) {
                return $defaults;
            }

            $stored = AppSetting::where('group', 'rates')->pluck('value', 'key')->all();
            foreach ($defaults as $k => $v) {
                if (isset($stored["rate.$k"]) && is_numeric($stored["rate.$k"])) {
                    $defaults[$k] = (int) $stored["rate.$k"];
                }
            }

            return $defaults;
        });
    }

    public static function categories(): array
    {
        return Cache::remember(self::CACHE_CATEGORIES_KEY, 3600, function () {
            $defaults = [
                'um' => [
                    'code' => 'um',
                    'name' => 'UM (Uang Makan)',
                    'description' => 'Klaim uang makan perjalanan dinas atau kunjungan kerja.',
                    'active' => true,
                ],
                'transport_pribadi' => [
                    'code' => 'transport_pribadi',
                    'name' => 'Biaya Transportasi Pribadi',
                    'description' => 'Perjalanan dengan Motor atau Mobil pribadi.',
                    'active' => true,
                ],
                'transport_umum' => [
                    'code' => 'transport_umum',
                    'name' => 'Transportasi Umum',
                    'description' => 'Ojek online, taksi, KRL, bus, atau transportasi umum lainnya.',
                    'active' => true,
                ],
                'lembur' => [
                    'code' => 'lembur',
                    'name' => 'Lembur',
                    'description' => 'Pengajuan biaya lembur sesuai nominal yang diajukan.',
                    'active' => true,
                ],
                'other' => [
                    'code' => 'other',
                    'name' => 'Other',
                    'description' => 'Keperluan reimbursement operasional lainnya di luar 4 kategori utama.',
                    'active' => true,
                ],
            ];

            if (!Schema::hasTable('app_settings')) {
                return $defaults;
            }

            $stored = AppSetting::where('group', 'categories')->pluck('value', 'key')->all();
            foreach ($defaults as $code => &$cat) {
                if (isset($stored["category.$code.name"]) && trim($stored["category.$code.name"]) !== '') {
                    $cat['name'] = trim($stored["category.$code.name"]);
                }
                if (isset($stored["category.$code.description"]) && trim($stored["category.$code.description"]) !== '') {
                    $cat['description'] = trim($stored["category.$code.description"]);
                }
                if (isset($stored["category.$code.active"])) {
                    $cat['active'] = (bool) (int) $stored["category.$code.active"];
                }
            }

            return $defaults;
        });
    }

    public static function holidayMap(): array
    {
        return Cache::remember(self::CACHE_HOLIDAYS_KEY, 3600, function () {
            if (!Schema::hasTable('holidays')) {
                return [];
            }
            return Holiday::orderBy('holiday_date')
                ->get()
                ->mapWithKeys(fn ($h) => [$h->holiday_date->format('Y-m-d') => $h->name])
                ->all();
        });
    }

    public static function settings(): array
    {
        return Cache::remember(self::CACHE_SETTINGS_KEY, 3600, function () {
            $defaults = [
                'company_name' => 'PT Pukka Indonusa',
                'max_upload_mb' => '15',
                'max_items_per_claim' => '15',
                'require_receipt_note' => '1',
            ];

            if (!Schema::hasTable('app_settings')) {
                return $defaults;
            }

            $stored = AppSetting::where('group', 'general')->pluck('value', 'key')->all();
            foreach ($defaults as $k => $v) {
                if (isset($stored["general.$k"])) {
                    $defaults[$k] = (string) $stored["general.$k"];
                }
            }

            return $defaults;
        });
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_RATES_KEY);
        Cache::forget(self::CACHE_HOLIDAYS_KEY);
        Cache::forget(self::CACHE_CATEGORIES_KEY);
        Cache::forget(self::CACHE_SETTINGS_KEY);
    }
}
