<?php

namespace App\Services;

use App\Models\ClaimAttachment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ElaAnalysisService
{
    public const DISCLAIMER = 'Hasil analisis Hybrid ELA + AI merupakan alat bantu informasi pendukung untuk mendeteksi indikasi awal manipulasi citra berdasarkan perbedaan tingkat kompresi, bukan bukti mutlak. Tetap lakukan verifikasi manual terhadap nominal, tanggal, dan kelengkapan data pengajuan.';

    public function resolveAttachmentPath(ClaimAttachment $attachment): string
    {
        $fullPath = str_starts_with($attachment->file_path, 'images/')
            ? public_path($attachment->file_path)
            : Storage::disk('public')->path($attachment->file_path);

        if (!is_file($fullPath) || !is_readable($fullPath)) {
            throw new RuntimeException('File bukti transaksi tidak ditemukan atau tidak dapat dibaca.');
        }

        return $fullPath;
    }

    /**
     * Perform Hybrid ELA + Deep Learning (via FastAPI microservice with local PHP GD fallback)
     * on an attachment and cache the resulting visualization + AI/EXIF metrics.
     */
    public function analyze(
        ClaimAttachment $attachment,
        ?int $quality = null,
        ?int $scale = null,
        string $mode = 'rgb'
    ): array {
        $quality = max(50, min(98, $quality ?? (int) config('klaimku.ela.quality', 90)));
        $scale = max(5, min(50, $scale ?? (int) config('klaimku.ela.scale', 18)));
        $mode = in_array($mode, ['rgb', 'heatmap'], true) ? $mode : 'rgb';
        $maxDim = max(400, (int) config('klaimku.ela.max_dimension', 1600));

        $sourcePath = $this->resolveAttachmentPath($attachment);
        $mtime = @filemtime($sourcePath) ?: 0;
        $baseKey = sprintf('ela-cache/ela-v2-%d-q%d-s%d-%s-%d', $attachment->id, $quality, $scale, $mode, $mtime);
        $cachePath = $baseKey . '.png';
        $metaPath = $baseKey . '.json';

        $startedAt = microtime(true);

        if (Storage::disk('local')->exists($cachePath) && Storage::disk('local')->exists($metaPath)) {
            $meta = json_decode((string) Storage::disk('local')->get($metaPath), true) ?: [];
            return [
                'cache_path' => $cachePath,
                'quality' => $quality,
                'scale' => $scale,
                'mode' => $mode,
                'width' => (int) ($meta['width'] ?? 0),
                'height' => (int) ($meta['height'] ?? 0),
                'cached' => true,
                'processing_ms' => round((microtime(true) - $startedAt) * 1000, 1),
                'mean_diff' => (float) ($meta['mean_diff'] ?? 0.0),
                'max_diff' => (int) ($meta['max_diff'] ?? 0),
                'high_diff_pct' => (float) ($meta['high_diff_pct'] ?? 0.0),
                'block_anomaly_ratio' => (float) ($meta['block_anomaly_ratio'] ?? 1.0),
                'source_format' => (string) ($meta['source_format'] ?? 'UNKNOWN'),
                'prediction' => (string) ($meta['prediction'] ?? 'Cenderung Asli'),
                'is_manipulated' => (bool) ($meta['is_manipulated'] ?? false),
                'confidence_pct' => (float) ($meta['confidence_pct'] ?? 75.0),
                'tamper_score' => (float) ($meta['tamper_score'] ?? 0.25),
                'model_engine' => (string) ($meta['model_engine'] ?? 'php_gd_statistical_fallback'),
                'exif' => $meta['exif'] ?? ['has_exif' => false, 'software' => null, 'camera' => null, 'datetime' => null, 'suspicious_software' => false, 'notes' => '-'],
                'forensic_note' => (string) ($meta['forensic_note'] ?? ''),
                'disclaimer' => self::DISCLAIMER,
            ];
        }

        $computed = $this->runHybridAnalysis($sourcePath, (string) ($attachment->original_name ?? 'receipt.jpg'), $quality, $scale, $mode, $maxDim);
        Storage::disk('local')->put($cachePath, $computed['png_bytes']);
        Storage::disk('local')->put($metaPath, json_encode([
            'width' => $computed['width'],
            'height' => $computed['height'],
            'mean_diff' => $computed['mean_diff'],
            'max_diff' => $computed['max_diff'],
            'high_diff_pct' => $computed['high_diff_pct'],
            'block_anomaly_ratio' => $computed['block_anomaly_ratio'],
            'source_format' => $computed['source_format'],
            'prediction' => $computed['prediction'],
            'is_manipulated' => $computed['is_manipulated'],
            'confidence_pct' => $computed['confidence_pct'],
            'tamper_score' => $computed['tamper_score'],
            'model_engine' => $computed['model_engine'],
            'exif' => $computed['exif'],
            'forensic_note' => $computed['forensic_note'],
        ]));

        return [
            'cache_path' => $cachePath,
            'quality' => $quality,
            'scale' => $scale,
            'mode' => $mode,
            'width' => $computed['width'],
            'height' => $computed['height'],
            'cached' => false,
            'processing_ms' => round((microtime(true) - $startedAt) * 1000, 1),
            'mean_diff' => $computed['mean_diff'],
            'max_diff' => $computed['max_diff'],
            'high_diff_pct' => $computed['high_diff_pct'],
            'block_anomaly_ratio' => $computed['block_anomaly_ratio'],
            'source_format' => $computed['source_format'],
            'prediction' => $computed['prediction'],
            'is_manipulated' => $computed['is_manipulated'],
            'confidence_pct' => $computed['confidence_pct'],
            'tamper_score' => $computed['tamper_score'],
            'model_engine' => $computed['model_engine'],
            'exif' => $computed['exif'],
            'forensic_note' => $computed['forensic_note'],
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    /**
     * Perform Hybrid ELA + AI directly on a local file path and return base64 data URI (for ad-hoc scanner).
     */
    public function analyzeRawPath(
        string $sourcePath,
        ?int $quality = null,
        ?int $scale = null,
        string $mode = 'rgb',
        string $originalName = 'receipt.jpg'
    ): array {
        $quality = max(50, min(98, $quality ?? (int) config('klaimku.ela.quality', 90)));
        $scale = max(5, min(50, $scale ?? (int) config('klaimku.ela.scale', 18)));
        $mode = in_array($mode, ['rgb', 'heatmap'], true) ? $mode : 'rgb';
        $maxDim = max(400, (int) config('klaimku.ela.max_dimension', 1600));

        $startedAt = microtime(true);
        $computed = $this->runHybridAnalysis($sourcePath, $originalName, $quality, $scale, $mode, $maxDim);

        return [
            'ela_data_uri' => 'data:image/png;base64,' . base64_encode($computed['png_bytes']),
            'quality' => $quality,
            'scale' => $scale,
            'mode' => $mode,
            'width' => $computed['width'],
            'height' => $computed['height'],
            'processing_ms' => round((microtime(true) - $startedAt) * 1000, 1),
            'mean_diff' => $computed['mean_diff'],
            'max_diff' => $computed['max_diff'],
            'high_diff_pct' => $computed['high_diff_pct'],
            'block_anomaly_ratio' => $computed['block_anomaly_ratio'],
            'source_format' => $computed['source_format'],
            'prediction' => $computed['prediction'],
            'is_manipulated' => $computed['is_manipulated'],
            'confidence_pct' => $computed['confidence_pct'],
            'tamper_score' => $computed['tamper_score'],
            'model_engine' => $computed['model_engine'],
            'exif' => $computed['exif'],
            'forensic_note' => $computed['forensic_note'],
            'disclaimer' => self::DISCLAIMER,
        ];
    }

    private function runHybridAnalysis(
        string $sourcePath,
        string $originalName,
        int $quality,
        int $scale,
        string $mode,
        int $maxDim
    ): array {
        $fastApiResult = $this->callPythonFastApi($sourcePath, $originalName, $quality, $scale, $mode, $maxDim);
        if ($fastApiResult !== null) {
            return $fastApiResult;
        }

        if (!extension_loaded('gd')) {
            throw new RuntimeException('Layanan Python ELA tidak terjangkau dan ekstensi PHP GD tidak aktif.');
        }

        return $this->computeLocalGdFallback($sourcePath, $quality, $scale, $mode, $maxDim);
    }

    private function callPythonFastApi(
        string $sourcePath,
        string $originalName,
        int $quality,
        int $scale,
        string $mode,
        int $maxDim
    ): ?array {
        $serviceUrl = (string) config('klaimku.ela.service_url', '');
        if ($serviceUrl === '' || app()->runningUnitTests()) {
            return null;
        }

        $timeout = max(2, (int) config('klaimku.ela.timeout', 10));

        try {
            $stream = fopen($sourcePath, 'r');
            if ($stream === false) {
                return null;
            }

            $response = Http::timeout($timeout)
                ->attach('file', $stream, $originalName ?: basename($sourcePath))
                ->post($serviceUrl . '/analyze', [
                    'quality' => $quality,
                    'alpha' => $scale,
                    'mode' => $mode,
                    'max_dimension' => $maxDim,
                ]);

            if (is_resource($stream)) {
                fclose($stream);
            }

            if (!$response->successful()) {
                return null;
            }

            $data = $response->json();
            if (!is_array($data) || empty($data['ok']) || empty($data['ela_data_uri'])) {
                return null;
            }

            $prefix = 'data:image/png;base64,';
            $uri = (string) $data['ela_data_uri'];
            $pngBytes = str_starts_with($uri, $prefix)
                ? base64_decode(substr($uri, strlen($prefix)), true)
                : false;

            if ($pngBytes === false) {
                return null;
            }

            return [
                'png_bytes' => $pngBytes,
                'width' => (int) ($data['width'] ?? 0),
                'height' => (int) ($data['height'] ?? 0),
                'mean_diff' => (float) ($data['mean_diff'] ?? 0.0),
                'max_diff' => (int) ($data['max_diff'] ?? 0),
                'high_diff_pct' => (float) ($data['high_diff_pct'] ?? 0.0),
                'block_anomaly_ratio' => (float) ($data['block_anomaly_ratio'] ?? 1.0),
                'source_format' => (string) ($data['source_format'] ?? 'UNKNOWN'),
                'prediction' => (string) ($data['prediction'] ?? 'Cenderung Asli'),
                'is_manipulated' => (bool) ($data['is_manipulated'] ?? false),
                'confidence_pct' => (float) ($data['confidence_pct'] ?? 75.0),
                'tamper_score' => (float) ($data['tamper_score'] ?? 0.25),
                'model_engine' => (string) ($data['model_engine'] ?? 'fastapi_ela_cnn'),
                'exif' => is_array($data['exif'] ?? null) ? $data['exif'] : [],
                'forensic_note' => (string) ($data['forensic_note'] ?? ''),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    private function computeLocalGdFallback(string $sourcePath, int $quality, int $scale, string $mode, int $maxDim): array
    {
        [$origImg, $sourceFormat] = $this->loadGdImage($sourcePath);
        $exifInfo = $this->extractLocalExif($sourcePath, $sourceFormat);

        $origW = imagesx($origImg);
        $origH = imagesy($origImg);

        if ($origW > $maxDim || $origH > $maxDim) {
            $ratio = min($maxDim / $origW, $maxDim / $origH);
            $newW = max(1, (int) round($origW * $ratio));
            $newH = max(1, (int) round($origH * $ratio));
            $resized = imagescale($origImg, $newW, $newH, IMG_BILINEAR_FIXED);
            imagedestroy($origImg);
            if ($resized === false) {
                throw new RuntimeException('Gagal menyesuaikan ukuran citra untuk analisis ELA.');
            }
            $origImg = $resized;
        }

        $w = imagesx($origImg);
        $h = imagesy($origImg);

        $flatOrig = imagecreatetruecolor($w, $h);
        $white = imagecolorallocate($flatOrig, 255, 255, 255);
        imagefill($flatOrig, 0, 0, $white);
        imagecopy($flatOrig, $origImg, 0, 0, 0, 0, $w, $h);
        imagedestroy($origImg);

        ob_start();
        imagejpeg($flatOrig, null, $quality);
        $recompressedBytes = ob_get_clean();

        $recompImg = $recompressedBytes ? @imagecreatefromstring($recompressedBytes) : false;
        if ($recompImg === false) {
            imagedestroy($flatOrig);
            throw new RuntimeException('Gagal melakukan kompresi ulang JPEG untuk analisis ELA.');
        }

        $elaImg = imagecreatetruecolor($w, $h);
        $sumDiff = 0.0;
        $maxDiff = 0;
        $highDiffPixels = 0;
        $totalPixels = max(1, $w * $h);

        // 8x8 block grid sums for localized tampering detection
        $gridCols = 8;
        $gridRows = 8;
        $blockSums = array_fill(0, $gridRows * $gridCols, 0.0);
        $blockCounts = array_fill(0, $gridRows * $gridCols, 0);

        for ($y = 0; $y < $h; $y++) {
            $gy = min($gridRows - 1, (int) floor(($y / $h) * $gridRows));
            for ($x = 0; $x < $w; $x++) {
                $gx = min($gridCols - 1, (int) floor(($x / $w) * $gridCols));
                $rgb1 = imagecolorat($flatOrig, $x, $y);
                $rgb2 = imagecolorat($recompImg, $x, $y);

                $dr = abs((($rgb1 >> 16) & 0xFF) - (($rgb2 >> 16) & 0xFF));
                $dg = abs((($rgb1 >> 8) & 0xFF) - (($rgb2 >> 8) & 0xFF));
                $db = abs(($rgb1 & 0xFF) - ($rgb2 & 0xFF));

                $avgPixelDiff = ($dr + $dg + $db) / 3;
                $sumDiff += $avgPixelDiff;

                $bIdx = ($gy * $gridCols) + $gx;
                $blockSums[$bIdx] += $avgPixelDiff;
                $blockCounts[$bIdx]++;

                $pixelMax = max($dr, $dg, $db);
                if ($pixelMax > $maxDiff) {
                    $maxDiff = $pixelMax;
                }
                if ($avgPixelDiff >= 6.0) {
                    $highDiffPixels++;
                }

                if ($mode === 'heatmap') {
                    $intensity = min(255, (int) round($avgPixelDiff * $scale));
                    [$er, $eg, $eb] = $this->heatmapColor($intensity);
                } else {
                    $er = min(255, $dr * $scale);
                    $eg = min(255, $dg * $scale);
                    $eb = min(255, $db * $scale);
                }

                imagesetpixel($elaImg, $x, $y, ($er << 16) | ($eg << 8) | $eb);
            }
        }

        ob_start();
        imagepng($elaImg, null, 6);
        $elaPngBytes = ob_get_clean();

        imagedestroy($flatOrig);
        imagedestroy($recompImg);
        imagedestroy($elaImg);

        if (!$elaPngBytes) {
            throw new RuntimeException('Gagal menyimpan hasil visualisasi ELA.');
        }

        $meanDiff = round($sumDiff / $totalPixels, 2);
        $highDiffPct = round(($highDiffPixels / $totalPixels) * 100, 2);

        $blockMeans = [];
        foreach ($blockSums as $idx => $bSum) {
            if ($blockCounts[$idx] > 0) {
                $blockMeans[] = $bSum / $blockCounts[$idx];
            }
        }
        sort($blockMeans);
        $medianBlock = count($blockMeans) > 0 ? $blockMeans[(int) floor(count($blockMeans) / 2)] : 0.0;
        $p95Block = count($blockMeans) > 0 ? $blockMeans[max(0, (int) floor(count($blockMeans) * 0.95) - 1)] : 0.0;
        $blockRatio = round($p95Block / max(0.35, $medianBlock), 2);

        $score = 0.14;
        if (!empty($exifInfo['suspicious_software'])) {
            $score += 0.42;
        }
        if ($blockRatio >= 3.2) {
            $score += 0.24;
        } elseif ($blockRatio >= 2.2) {
            $score += 0.12;
        }
        if ($highDiffPct >= 18.0) {
            $score += 0.22;
        } elseif ($highDiffPct >= 9.0) {
            $score += 0.12;
        } elseif ($highDiffPct >= 4.0) {
            $score += 0.05;
        }
        if ($maxDiff >= 45) {
            $score += 0.14;
        } elseif ($maxDiff >= 28) {
            $score += 0.07;
        }
        if ($sourceFormat !== 'JPEG' && empty($exifInfo['suspicious_software'])) {
            $score -= 0.08;
        }
        $tamperScore = max(0.05, min(0.97, $score));
        $isManipulated = $tamperScore >= 0.50;
        $prediction = $isManipulated ? 'Terindikasi Manipulasi' : 'Cenderung Asli';
        $confidencePct = round(max(50.0, min(99.5, ($isManipulated ? $tamperScore : 1.0 - $tamperScore) * 100)), 1);

        $forensicNote = $this->buildForensicNote($sourceFormat, $meanDiff, $maxDiff, $highDiffPct, $blockRatio, $prediction, $confidencePct, $exifInfo);

        return [
            'png_bytes' => $elaPngBytes,
            'width' => $w,
            'height' => $h,
            'mean_diff' => $meanDiff,
            'max_diff' => $maxDiff,
            'high_diff_pct' => $highDiffPct,
            'block_anomaly_ratio' => $blockRatio,
            'source_format' => $sourceFormat,
            'prediction' => $prediction,
            'is_manipulated' => $isManipulated,
            'confidence_pct' => $confidencePct,
            'tamper_score' => round($tamperScore, 4),
            'model_engine' => 'php_gd_statistical_fallback',
            'exif' => $exifInfo,
            'forensic_note' => $forensicNote,
        ];
    }

    private function extractLocalExif(string $sourcePath, string $sourceFormat): array
    {
        $software = null;
        $camera = null;
        $datetime = null;
        $hasExif = false;
        $suspicious = false;

        if ($sourceFormat === 'JPEG' && function_exists('exif_read_data')) {
            $raw = @exif_read_data($sourcePath, 'ANY_TAG', true);
            if (is_array($raw)) {
                $hasExif = true;
                $ifd0 = $raw['IFD0'] ?? [];
                $exif = $raw['EXIF'] ?? [];
                $sw = trim((string) ($ifd0['Software'] ?? $ifd0['ProcessingSoftware'] ?? ''));
                if ($sw !== '') {
                    $software = $sw;
                    foreach (['photoshop', 'canva', 'gimp', 'lightroom', 'picsart', 'snapseed', 'pixelmator', 'corel', 'figma', 'editor'] as $kw) {
                        if (str_contains(strtolower($sw), $kw)) {
                            $suspicious = true;
                            break;
                        }
                    }
                }
                $cam = trim(((string) ($ifd0['Make'] ?? '')) . ' ' . ((string) ($ifd0['Model'] ?? '')));
                $camera = $cam !== '' ? $cam : null;
                $dt = trim((string) ($exif['DateTimeOriginal'] ?? $ifd0['DateTime'] ?? ''));
                $datetime = $dt !== '' ? $dt : null;
            }
        }

        $notes = $suspicious
            ? "Metadata software editor terdeteksi: {$software}."
            : ($camera ? "Perangkat kamera tercatat: {$camera}." : ($hasExif ? 'Metadata EXIF standar.' : 'Metadata EXIF tidak ditemukan.'));

        return [
            'has_exif' => $hasExif,
            'software' => $software,
            'camera' => $camera,
            'datetime' => $datetime,
            'suspicious_software' => $suspicious,
            'notes' => $notes,
        ];
    }

    /**
     * Map 0..255 intensity to a forensic heatmap (black -> blue -> cyan -> yellow -> red).
     *
     * @return array{0:int,1:int,2:int}
     */
    private function heatmapColor(int $v): array
    {
        if ($v < 64) {
            return [0, 0, $v * 4];
        }
        if ($v < 128) {
            $t = $v - 64;
            return [0, $t * 4, 255];
        }
        if ($v < 192) {
            $t = $v - 128;
            return [$t * 4, 255, 255 - ($t * 4)];
        }
        $t = $v - 192;
        return [255, max(0, 255 - ($t * 4)), 0];
    }

    private function buildForensicNote(
        string $format,
        float $meanDiff,
        int $maxDiff,
        float $highDiffPct,
        float $blockRatio,
        string $prediction,
        float $confidencePct,
        array $exifInfo
    ): string {
        $base = "Prediksi AI/ELA: {$prediction} (Confidence {$confidencePct}%). Mean Diff {$meanDiff}, Max Diff {$maxDiff}, Area Kontras Tinggi {$highDiffPct}%, Rasio Blok {$blockRatio}x.";
        if ($format !== 'JPEG') {
            $base .= " Format asli {$format} (non-JPEG); perbedaan tepi teks/objek wajar muncul.";
        }
        if (!empty($exifInfo['notes'])) {
            $base .= ' ' . $exifInfo['notes'];
        }
        return $base;
    }

    /**
     * @return array{0:\GdImage,1:string}
     */
    private function loadGdImage(string $path): array
    {
        $info = @getimagesize($path);
        if (!$info) {
            throw new RuntimeException('Format file gambar tidak valid atau rusak.');
        }

        $format = match ($info[2]) {
            IMAGETYPE_JPEG => 'JPEG',
            IMAGETYPE_PNG => 'PNG',
            IMAGETYPE_WEBP => 'WEBP',
            default => 'UNKNOWN',
        };

        $img = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG => @imagecreatefrompng($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };

        if ($img === false) {
            throw new RuntimeException('Gagal membaca citra. Pastikan file berformat JPEG, PNG, atau WebP yang valid.');
        }

        return [$img, $format];
    }
}
