<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class ClaimCalculatorService
{
    public const VALID_CATEGORIES = [
        'um',
        'transport_pribadi',
        'transport_umum',
        'lembur',
        'other',
    ];

    public const DAY_NAMES = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
    ];

    public static function rates(): array
    {
        return MasterDataService::rates();
    }

    public static function dayNameIndonesian(string $date): string
    {
        $dt = Carbon::parse($date);
        return self::DAY_NAMES[$dt->dayOfWeek] ?? $dt->format('l');
    }

    /**
     * Validate and compute a single claim item row.
     */
    public function computeAndValidateItem(
        int $index,
        array $raw,
        array $holidayMap,
        string $userDivisionCode,
        bool $requirePhotosForSubmit,
        bool $hasExistingBonPhotos,
        bool $hasExistingOdoStartPhoto,
        bool $hasExistingOdoEndPhoto,
        array $uploadedBonFiles = [],
        ?UploadedFile $uploadedOdoStart = null,
        ?UploadedFile $uploadedOdoEnd = null,
        bool $hasNoReceiptReason = false
    ): array {
        $rowNum = $index + 1;
        $category = $raw['category'] ?? '';

        if (!in_array($category, self::VALID_CATEGORIES, true)) {
            throw ValidationException::withMessages([
                "items.$index.category" => "Rincian #$rowNum: Kategori tidak valid. Pilih salah satu dari 5 kategori yang tersedia.",
            ]);
        }

        $expenseDate = $raw['expense_date'] ?? '';
        if (!$expenseDate || !strtotime($expenseDate)) {
            throw ValidationException::withMessages([
                "items.$index.expense_date" => "Rincian #$rowNum: Tanggal pengeluaran wajib diisi.",
            ]);
        }

        $dayName = self::dayNameIndonesian($expenseDate);

        foreach ($uploadedBonFiles as $file) {
            $this->validatePhotoFile($file, "Rincian #$rowNum (Foto bon)");
        }
        if ($uploadedOdoStart) {
            $this->validatePhotoFile($uploadedOdoStart, "Rincian #$rowNum (Foto odometer awal)");
        }
        if ($uploadedOdoEnd) {
            $this->validatePhotoFile($uploadedOdoEnd, "Rincian #$rowNum (Foto odometer akhir)");
        }

        $hasBon = $hasExistingBonPhotos || count($uploadedBonFiles) > 0;
        $hasOdoStart = $hasExistingOdoStartPhoto || $uploadedOdoStart !== null;
        $hasOdoEnd = $hasExistingOdoEndPhoto || $uploadedOdoEnd !== null;

        $result = [
            'category' => $category,
            'expense_date' => Carbon::parse($expenseDate)->format('Y-m-d'),
            'day_name' => $dayName,
            'title' => '',
            'description' => trim((string) ($raw['description'] ?? '')),
            'um_zone' => null,
            'customer_name' => null,
            'destination_city' => null,
            'custom_amount_reason' => null,
            'vehicle_type' => null,
            'origin' => null,
            'destination' => null,
            'odo_start' => null,
            'odo_end' => null,
            'distance_km' => null,
            'rate_per_km' => null,
            'km_amount' => null,
            'toll_amount' => 0,
            'route_source' => null,
            'is_holiday_overtime' => false,
            'overtime_basis' => null,
            'base_amount' => 0,
            'extras_amount' => 0,
            'amount' => 0,
            'extras' => [],
        ];

        $rates = self::rates();

        switch ($category) {
            case 'um':
                $zone = $raw['um_zone'] ?? 'jabodetabek';
                if (!in_array($zone, ['jabodetabek', 'luar_kota', 'other'], true)) {
                    throw ValidationException::withMessages([
                        "items.$index.um_zone" => "Rincian #$rowNum: Pilih jenis Uang Makan.",
                    ]);
                }
                $result['um_zone'] = $zone;

                if ($zone === 'jabodetabek') {
                    $customer = trim((string) ($raw['customer_name'] ?? ''));
                    $result['customer_name'] = $customer !== '' ? $customer : null;
                    $result['title'] = 'UM Jabodetabek';
                    $result['description'] = $result['description'] ?: ($customer !== '' ? 'Customer: ' . $customer : 'Uang Makan Jabodetabek');
                    $result['base_amount'] = $rates['um_jabodetabek'];
                    $result['amount'] = $rates['um_jabodetabek'];
                } elseif ($zone === 'luar_kota') {
                    $city = trim((string) ($raw['destination_city'] ?? ''));
                    $customer = trim((string) ($raw['customer_name'] ?? ''));
                    if ($city === '') {
                        throw ValidationException::withMessages([
                            "items.$index.destination_city" => "Rincian #$rowNum: Kota tujuan wajib diisi untuk UM Luar Kota.",
                        ]);
                    }
                    if ($customer === '') {
                        throw ValidationException::withMessages([
                            "items.$index.customer_name" => "Rincian #$rowNum: Nama customer wajib diisi untuk UM Luar Kota.",
                        ]);
                    }
                    $result['destination_city'] = $city;
                    $result['customer_name'] = $customer;
                    $result['title'] = 'UM Luar Kota (' . $city . ')';
                    $result['description'] = $result['description'] ?: 'Customer: ' . $customer . ' · Kota: ' . $city;
                    $result['base_amount'] = $rates['um_luar_kota'];
                    $result['amount'] = $rates['um_luar_kota'];
                } else {
                    $customAmount = (float) ($raw['base_amount'] ?? 0);
                    $reason = trim((string) ($raw['custom_amount_reason'] ?? ''));
                    $city = trim((string) ($raw['destination_city'] ?? ''));
                    $customer = trim((string) ($raw['customer_name'] ?? ''));
                    if ($customAmount <= 0) {
                        throw ValidationException::withMessages([
                            "items.$index.base_amount" => "Rincian #$rowNum: Nominal khusus UM harus lebih dari Rp0.",
                        ]);
                    }
                    if ($reason === '') {
                        throw ValidationException::withMessages([
                            "items.$index.custom_amount_reason" => "Rincian #$rowNum: Alasan nominal khusus UM wajib diisi.",
                        ]);
                    }
                    $result['customer_name'] = $customer ?: null;
                    $result['destination_city'] = $city ?: null;
                    $result['custom_amount_reason'] = $reason;
                    $result['title'] = $city ? "UM Nominal Khusus ($city)" : 'UM Nominal Khusus';
                    $result['description'] = $reason;
                    $result['base_amount'] = $customAmount;
                    $result['amount'] = $customAmount;
                }
                break;

            case 'transport_pribadi':
                $vehicle = $raw['vehicle_type'] ?? '';
                if (!in_array($vehicle, ['mobil', 'motor'], true)) {
                    throw ValidationException::withMessages([
                        "items.$index.vehicle_type" => "Rincian #$rowNum: Pilih kendaraan Motor atau Mobil terlebih dahulu.",
                    ]);
                }
                $origin = trim((string) ($raw['origin'] ?? ''));
                $destination = trim((string) ($raw['destination'] ?? ''));
                if ($origin === '' || $destination === '') {
                    throw ValidationException::withMessages([
                        "items.$index.origin" => "Rincian #$rowNum: Lokasi keberangkatan dan tujuan wajib diisi.",
                    ]);
                }

                $hasOdoInput = (isset($raw['odo_start']) && $raw['odo_start'] !== '')
                    || (isset($raw['odo_end']) && $raw['odo_end'] !== '');

                $odoStart = null;
                $odoEnd = null;
                $routeSource = in_array($raw['route_source'] ?? '', ['google_maps', 'manual', 'odometer'], true)
                    ? $raw['route_source']
                    : 'manual';

                if ($hasOdoInput) {
                    if (!isset($raw['odo_start']) || !isset($raw['odo_end']) || $raw['odo_start'] === '' || $raw['odo_end'] === '') {
                        throw ValidationException::withMessages([
                            "items.$index.odo_start" => "Rincian #$rowNum: Angka odometer awal dan akhir wajib diisi.",
                        ]);
                    }
                    $odoStart = (int) $raw['odo_start'];
                    $odoEnd = (int) $raw['odo_end'];
                    if ($odoStart < 0 || $odoEnd < $odoStart) {
                        throw ValidationException::withMessages([
                            "items.$index.odo_end" => "Rincian #$rowNum: Angka odometer akhir ($odoEnd) tidak boleh lebih kecil dari odometer awal ($odoStart).",
                        ]);
                    }
                    if ($requirePhotosForSubmit && !$hasNoReceiptReason && (!$hasOdoStart || !$hasOdoEnd)) {
                        throw ValidationException::withMessages([
                            "items.$index.odo_photo" => "Rincian #$rowNum: Foto odometer awal dan foto odometer akhir wajib diupload sebelum dikirim.",
                        ]);
                    }
                    $distance = (float) ($odoEnd - $odoStart);
                    $routeSource = 'odometer';
                } else {
                    $distance = round((float) ($raw['distance_km'] ?? 0), 2);
                    if ($distance <= 0) {
                        throw ValidationException::withMessages([
                            "items.$index.distance_km" => "Rincian #$rowNum: Jarak perjalanan (km) harus lebih dari 0.",
                        ]);
                    }
                }

                $rate = $vehicle === 'mobil' ? $rates['mobil_per_km'] : $rates['motor_per_km'];
                $kmAmount = round($distance * $rate);
                $tollAmount = $vehicle === 'mobil' ? max(0, round((float) ($raw['toll_amount'] ?? 0))) : 0;

                $extrasRaw = is_array($raw['extras'] ?? null) ? $raw['extras'] : [];
                $extrasClean = [];
                $extrasTotal = 0;

                foreach ($extrasRaw as $exIdx => $ex) {
                    $exDesc = trim((string) ($ex['description'] ?? ''));
                    $exAmt = (float) ($ex['amount'] ?? 0);
                    $exFiles = $ex['uploaded_files'] ?? [];
                    $exHasExisting = !empty($ex['has_existing_photos']);

                    if ($exDesc === '' && $exAmt <= 0 && empty($exFiles) && !$exHasExisting) {
                        continue;
                    }
                    if ($exDesc === '' || $exAmt <= 0) {
                        throw ValidationException::withMessages([
                            "items.$index.extras.$exIdx" => "Rincian #$rowNum (Biaya lainnya): Keperluan dan nominal positif wajib diisi.",
                        ]);
                    }
                    foreach ($exFiles as $ef) {
                        $this->validatePhotoFile($ef, "Rincian #$rowNum (Foto bon biaya lainnya: $exDesc)");
                    }
                    if ($requirePhotosForSubmit && !$hasNoReceiptReason && !$exHasExisting && count($exFiles) === 0) {
                        throw ValidationException::withMessages([
                            "items.$index.extras.$exIdx.photo" => "Rincian #$rowNum: Foto bon untuk biaya lainnya '$exDesc' wajib diupload (atau isi alasan tanpa bon).",
                        ]);
                    }

                    $extrasTotal += $exAmt;
                    $extrasClean[] = [
                        'id' => $ex['id'] ?? null,
                        'description' => $exDesc,
                        'amount' => $exAmt,
                        'uploaded_files' => $exFiles,
                    ];
                }

                $vehicleLabel = $vehicle === 'mobil' ? 'Mobil' : 'Motor';
                $result['vehicle_type'] = $vehicle;
                $result['origin'] = $origin;
                $result['destination'] = $destination;
                $result['odo_start'] = $odoStart;
                $result['odo_end'] = $odoEnd;
                $result['distance_km'] = $distance;
                $result['rate_per_km'] = $rate;
                $result['km_amount'] = $kmAmount;
                $result['toll_amount'] = $tollAmount;
                $result['route_source'] = $routeSource;
                $result['base_amount'] = $kmAmount + $tollAmount;
                $result['extras_amount'] = $extrasTotal;
                $result['amount'] = $kmAmount + $tollAmount + $extrasTotal;
                $result['title'] = "Biaya Transportasi Pribadi ($vehicleLabel) · $origin → $destination";
                $result['description'] = $result['description'] ?: ($hasOdoInput
                    ? "Odometer $odoStart - $odoEnd ($distance km)"
                    : "Rute $origin → $destination ($distance km)" . ($tollAmount > 0 ? ' + Tol Rp' . number_format($tollAmount, 0, ',', '.') : ''));
                $result['extras'] = $extrasClean;
                break;

            case 'transport_umum':
                $origin = trim((string) ($raw['origin'] ?? ''));
                $destination = trim((string) ($raw['destination'] ?? ''));
                $amt = (float) ($raw['base_amount'] ?? 0);
                if ($origin === '' || $destination === '') {
                    throw ValidationException::withMessages([
                        "items.$index.origin" => "Rincian #$rowNum: Lokasi keberangkatan dan tujuan transportasi umum wajib diisi.",
                    ]);
                }
                if ($amt <= 0) {
                    throw ValidationException::withMessages([
                        "items.$index.base_amount" => "Rincian #$rowNum: Nominal transportasi umum wajib diisi.",
                    ]);
                }
                if ($requirePhotosForSubmit && !$hasNoReceiptReason && !$hasBon) {
                    throw ValidationException::withMessages([
                        "items.$index.bon" => "Rincian #$rowNum: Foto bon transportasi umum wajib diupload (atau isi alasan tanpa bon).",
                    ]);
                }
                $result['origin'] = $origin;
                $result['destination'] = $destination;
                $result['base_amount'] = $amt;
                $result['amount'] = $amt;
                $result['title'] = "Transportasi Umum · $origin → $destination";
                $result['description'] = $result['description'] ?: "Perjalanan dari $origin ke $destination";
                break;

            case 'lembur':
                $amt = (float) ($raw['base_amount'] ?? 0);
                $desc = trim((string) ($raw['description'] ?? ''));
                if ($amt <= 0) {
                    throw ValidationException::withMessages([
                        "items.$index.base_amount" => "Rincian #$rowNum (Lembur): Nominal biaya lembur wajib diisi dan lebih dari Rp0.",
                    ]);
                }

                $dt = Carbon::parse($expenseDate);
                $dateKey = $dt->format('Y-m-d');
                $isWeekend = in_array($dt->dayOfWeek, [Carbon::SATURDAY, Carbon::SUNDAY], true);
                $holidayName = $holidayMap[$dateKey] ?? null;
                $isHoliday = $isWeekend || $holidayName !== null;

                $basis = $holidayName
                    ? "Hari Libur Nasional ($holidayName)"
                    : ($isWeekend ? "Akhir Pekan ($dayName)" : "Hari Kerja ($dayName)");

                $result['is_holiday_overtime'] = $isHoliday;
                $result['overtime_basis'] = $basis;
                $result['base_amount'] = $amt;
                $result['amount'] = $amt;
                $result['title'] = 'Lembur · ' . $basis;
                $result['description'] = $desc ?: $basis;
                break;

            case 'other':
                $desc = trim((string) ($raw['description'] ?? ''));
                $amt = (float) ($raw['base_amount'] ?? 0);
                if ($desc === '' || $amt <= 0) {
                    throw ValidationException::withMessages([
                        "items.$index.description" => "Rincian #$rowNum (Other): Keterangan dan nominal wajib diisi.",
                    ]);
                }
                if ($requirePhotosForSubmit && !$hasNoReceiptReason && !$hasBon) {
                    throw ValidationException::withMessages([
                        "items.$index.bon" => "Rincian #$rowNum (Other): Foto bon wajib diupload (atau isi alasan tanpa bon).",
                    ]);
                }
                $result['title'] = "Other · $desc";
                $result['description'] = $desc;
                $result['base_amount'] = $amt;
                $result['amount'] = $amt;
                break;
        }

        return $result;
    }

    public function validatePhotoFile(UploadedFile $file, string $context): void
    {
        if (!$file->isValid()) {
            throw ValidationException::withMessages([
                'photo' => "$context: Gagal mengupload file gambar.",
            ]);
        }

        $mime = strtolower((string) $file->getMimeType());
        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            throw ValidationException::withMessages([
                'photo' => "$context: Format file harus JPEG, PNG, atau WebP.",
            ]);
        }

        if ($file->getSize() > 15 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'photo' => "$context: Ukuran file melebihi batas maksimal 15 MB.",
            ]);
        }

        // Verify actual image header bytes to block disguised/polyglot files
        $imageInfo = @getimagesize($file->getRealPath());
        if (!$imageInfo || !in_array($imageInfo[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages([
                'photo' => "$context: Konten file bukan gambar JPEG, PNG, atau WebP yang valid.",
            ]);
        }
    }
}
