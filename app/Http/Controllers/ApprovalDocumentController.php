<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\ClaimAttachment;
use App\Services\ApprovalPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ApprovalDocumentController extends Controller
{
    public function show(Request $request, Claim $claim, ?string $category = null): View
    {
        $this->authorizeClaimAccess($request, $claim);
        abort_unless($claim->isApproved(), 403, 'Dokumen persetujuan hanya tersedia setelah pengajuan disetujui Atasan.');

        $claim->load([
            'user',
            'supervisor',
            'approver',
            'items.extras.attachments',
            'items.attachments',
        ]);

        $groups = $claim->groupedItemsByCategory();

        if ($category !== null) {
            abort_unless(isset($groups[$category]), 404, 'Kategori tidak ditemukan pada pengajuan ini.');
            $groups = [$category => $groups[$category]];
        }

        return view('documents.approval_print', [
            'claim' => $claim,
            'groups' => $groups,
            'selectedCategory' => $category,
            'allCategories' => array_keys($claim->groupedItemsByCategory()),
        ]);
    }

    public function downloadPdf(Request $request, Claim $claim): BinaryFileResponse|RedirectResponse
    {
        $this->authorizeClaimAccess($request, $claim);
        abort_unless($claim->isApproved(), 403, 'Dokumen PDF hanya tersedia setelah pengajuan disetujui Atasan.');

        if (!$claim->isPdfReady() || !Storage::disk('public')->exists($claim->pdf_path)) {
            return back()->withErrors([
                'pdf' => 'Dokumen PDF belum siap diunduh (status: ' . ($claim->pdf_status ?? 'pending') . ').',
            ]);
        }

        $fullPath = Storage::disk('public')->path($claim->pdf_path);
        return response()->download($fullPath, $claim->claim_number . '-Persetujuan.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function retryPdf(Request $request, Claim $claim, ApprovalPdfService $pdfService): RedirectResponse
    {
        $this->authorizeClaimAccess($request, $claim);
        abort_unless($claim->isApproved(), 403, 'Dokumen PDF hanya dapat diproses untuk pengajuan yang sudah disetujui.');

        if ($claim->isPdfReady() && Storage::disk('public')->exists($claim->pdf_path)) {
            return back()->with('status', 'Dokumen PDF sudah siap diunduh.');
        }

        $ok = $pdfService->generate($claim);

        return $ok
            ? back()->with('status', 'Dokumen PDF berhasil dibuat ulang dan siap diunduh.')
            : back()->withErrors(['pdf' => 'Gagal membuat ulang PDF. Silakan coba lagi.']);
    }

    public function viewAttachment(Request $request, ClaimAttachment $attachment): BinaryFileResponse
    {
        $attachment->loadMissing('item.claim');
        $claim = $attachment->item?->claim;
        abort_unless($claim !== null, 404);

        $this->authorizeClaimAccess($request, $claim);

        $fullPath = str_starts_with($attachment->file_path, 'images/')
            ? public_path($attachment->file_path)
            : Storage::disk('public')->path($attachment->file_path);

        abort_unless(is_file($fullPath), 404, 'File lampiran tidak ditemukan.');

        return response()->file($fullPath);
    }

    private function authorizeClaimAccess(Request $request, Claim $claim): void
    {
        $user = $request->user();
        $allowed = ($user->role === 'karyawan' && $claim->user_id === $user->id)
            || ($user->role === 'atasan' && $claim->supervisor_id === $user->id)
            || ($user->role === 'finance' && $claim->status !== 'draft')
            || ($user->role === 'admin' && $claim->status !== 'draft');

        abort_unless($allowed, 403, 'Anda tidak berwenang mengakses dokumen atau lampiran ini.');
    }
}
