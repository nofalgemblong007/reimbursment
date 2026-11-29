<?php

namespace App\Services;

use App\Models\Claim;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ApprovalPdfService
{
    public const MAX_A4_ITEMS = 15;
    public const MAX_A4_RECEIPTS = 12;

    /**
     * Validate that a claim fits cleanly on 1 A4 portrait page before Atasan ACC.
     */
    public function validateCapacity(Claim $claim): ?string
    {
        $claim->loadMissing(['items.attachments', 'items.extras.attachments']);
        $itemCount = $claim->items->count();
        $receiptCount = $claim->items->sum(fn ($it) => $it->attachments->count());

        if ($itemCount > self::MAX_A4_ITEMS) {
            return "Jumlah rincian ({$itemCount} item) melebihi kapasitas 1 halaman A4 (maksimal " . self::MAX_A4_ITEMS . " item). Minta karyawan memecah pengajuan.";
        }

        if ($receiptCount > self::MAX_A4_RECEIPTS) {
            return "Jumlah lampiran bon ({$receiptCount} foto) melebihi kapasitas 1 halaman A4 (maksimal " . self::MAX_A4_RECEIPTS . " foto). Minta karyawan memecah pengajuan.";
        }

        return null;
    }

    public function generate(Claim $claim): bool
    {
        try {
            $claim->load([
                'user',
                'supervisor',
                'approver',
                'items.extras.attachments',
                'items.attachments',
            ]);

            $logoDataUri = $this->toDataUri(public_path('images/logo-pukka.png'));
            $signatureDataUri = null;
            if ($claim->approver_signature_snapshot) {
                $sigFullPath = str_starts_with($claim->approver_signature_snapshot, 'images/')
                    ? public_path($claim->approver_signature_snapshot)
                    : storage_path('app/public/' . ltrim($claim->approver_signature_snapshot, '/'));
                $signatureDataUri = $this->toDataUri($sigFullPath);
            }

            $employeeSignatureDataUri = null;
            if ($claim->employee_signature_snapshot) {
                $empSigFullPath = str_starts_with($claim->employee_signature_snapshot, 'images/')
                    ? public_path($claim->employee_signature_snapshot)
                    : storage_path('app/public/' . ltrim($claim->employee_signature_snapshot, '/'));
                $employeeSignatureDataUri = $this->toDataUri($empSigFullPath);
            }

            $receiptImages = [];
            foreach ($claim->items as $item) {
                foreach ($item->attachments as $att) {
                    $fullPath = str_starts_with($att->file_path, 'images/')
                        ? public_path($att->file_path)
                        : storage_path('app/public/' . ltrim($att->file_path, '/'));
                    $uri = $this->toDataUri($fullPath);
                    if ($uri) {
                        $receiptImages[] = [
                            'label' => $item->categoryLabel() . ' · ' . ($att->slot === 'odo_start' ? 'Odo Awal' : ($att->slot === 'odo_end' ? 'Odo Akhir' : 'Bon')),
                            'name' => $att->original_name,
                            'uri' => $uri,
                        ];
                    }
                }
            }

            $html = view('documents.approval_pdf', [
                'claim' => $claim,
                'logoDataUri' => $logoDataUri,
                'signatureDataUri' => $signatureDataUri,
                'employeeSignatureDataUri' => $employeeSignatureDataUri,
                'receiptImages' => $receiptImages,
            ])->render();

            $options = new Options();
            $options->set('isRemoteEnabled', false);
            $options->set('isHtml5ParserEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');

            $dompdf = new Dompdf($options);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            $relativePath = 'pdfs/' . $claim->claim_number . '-' . $claim->id . '.pdf';
            Storage::disk('public')->put($relativePath, $dompdf->output());

            $claim->forceFill([
                'pdf_status' => 'ready',
                'pdf_path' => $relativePath,
                'pdf_error' => null,
                'pdf_generated_at' => now(),
            ])->save();

            return true;
        } catch (Throwable $e) {
            report($e);
            $claim->forceFill([
                'pdf_status' => 'failed',
                'pdf_error' => 'Gagal membuat PDF: ' . $e->getMessage(),
            ])->save();

            return false;
        }
    }

    private function toDataUri(string $fullPath): ?string
    {
        if (!is_file($fullPath) || !is_readable($fullPath)) {
            return null;
        }
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

        // Convert WebP or downscale large images via GD so DomPDF renders all formats cleanly on 1 A4 page
        if (extension_loaded('gd')) {
            $info = @getimagesize($fullPath);
            if ($info) {
                $gd = match ($info[2]) {
                    IMAGETYPE_JPEG => @imagecreatefromjpeg($fullPath),
                    IMAGETYPE_PNG => @imagecreatefrompng($fullPath),
                    IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($fullPath) : false,
                    default => false,
                };
                if ($gd !== false) {
                    $w = imagesx($gd);
                    $h = imagesy($gd);
                    $maxDim = 900;
                    if ($w > $maxDim || $h > $maxDim) {
                        $ratio = min($maxDim / $w, $maxDim / $h);
                        $scaled = imagescale($gd, max(1, (int) round($w * $ratio)), max(1, (int) round($h * $ratio)), IMG_BILINEAR_FIXED);
                        if ($scaled !== false) {
                            imagedestroy($gd);
                            $gd = $scaled;
                        }
                    }

                    if ($ext === 'png') {
                        imagesavealpha($gd, true);
                        ob_start();
                        imagepng($gd, null, 6);
                        $bytes = ob_get_clean();
                        imagedestroy($gd);
                        return $bytes ? 'data:image/png;base64,' . base64_encode($bytes) : null;
                    }

                    // Flatten & output JPEG for JPG/WEBP to keep DomPDF compatible and fast
                    $flat = imagecreatetruecolor(imagesx($gd), imagesy($gd));
                    $white = imagecolorallocate($flat, 255, 255, 255);
                    imagefill($flat, 0, 0, $white);
                    imagecopy($flat, $gd, 0, 0, 0, 0, imagesx($gd), imagesy($gd));
                    imagedestroy($gd);

                    ob_start();
                    imagejpeg($flat, null, 85);
                    $bytes = ob_get_clean();
                    imagedestroy($flat);
                    return $bytes ? 'data:image/jpeg;base64,' . base64_encode($bytes) : null;
                }
            }
        }

        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            default => 'image/png',
        };
        $data = file_get_contents($fullPath);
        if ($data === false) {
            return null;
        }
        return 'data:' . $mime . ';base64,' . base64_encode($data);
    }
}
