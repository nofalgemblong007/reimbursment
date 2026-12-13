<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateApprovalPdfJob;
use App\Models\AppNotification;
use App\Models\Claim;
use App\Models\ClaimAttachment;
use App\Models\ClaimHistory;
use App\Models\UserAuditLog;
use App\Services\ElaAnalysisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class FinanceController extends Controller
{
    public function __construct(private readonly ElaAnalysisService $elaService)
    {
    }

    public function dashboard(): View
    {
        $stats = Claim::whereIn('status', ['approved_atasan', 'verified_finance', 'revision_requested', 'rejected'])
            ->selectRaw('status, COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_sum')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $counts = [
            'approved_atasan' => (int) ($stats['approved_atasan']->total_count ?? 0),
            'nominal_antrean' => (float) ($stats['approved_atasan']->total_sum ?? 0),
            'verified_finance' => (int) ($stats['verified_finance']->total_count ?? 0),
            'nominal_verified' => (float) ($stats['verified_finance']->total_sum ?? 0),
        ];

        $queueClaims = Claim::where('status', 'approved_atasan')
            ->with(['user:id,name,nik,division_code', 'approver:id,name', 'items:id,claim_id,category,amount'])
            ->latest('approved_at')
            ->limit(10)
            ->get();

        $recentVerified = Claim::whereIn('status', ['verified_finance', 'revision_requested', 'rejected'])
            ->whereNotNull('approved_at')
            ->with([
                'user:id,name,nik,division_code',
                'verifier:id,name',
                'items:id,claim_id,category,amount',
                'histories:id,claim_id,actor_name,actor_role,action,note,created_at',
            ])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        return view('finance.dashboard', [
            'counts' => $counts,
            'queueClaims' => $queueClaims,
            'recentVerified' => $recentVerified,
        ]);
    }

    public function index(Request $request): View
    {
        $status = $request->query('status', 'approved_atasan');
        $search = trim((string) $request->query('q', ''));

        $query = Claim::whereIn('status', ['approved_atasan', 'verified_finance', 'revision_requested', 'rejected'])
            ->with(['user:id,name,nik,division_code', 'approver:id,name', 'verifier:id,name', 'items:id,claim_id,category,amount'])
            ->latest('approved_at');

        if ($status && $status !== 'all' && in_array($status, ['approved_atasan', 'verified_finance', 'revision_requested', 'rejected'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%$search%")
                    ->orWhere('title', 'like', "%$search%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$search%")->orWhere('nik', 'like', "%$search%"));
            });
        }

        return view('finance.claims.index', [
            'claims' => $query->paginate(10)->withQueryString(),
            'statusFilter' => $status,
            'search' => $search,
            'pageMode' => 'queue',
        ]);
    }

    public function history(Request $request): View
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $query = Claim::whereIn('status', ['verified_finance', 'revision_requested', 'rejected'])
            ->whereNotNull('verified_at')
            ->with(['user:id,name,nik,division_code', 'approver:id,name', 'verifier:id,name', 'items:id,claim_id,category,amount'])
            ->latest('verified_at');

        if ($status && in_array($status, ['verified_finance', 'revision_requested', 'rejected'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%$search%")
                    ->orWhere('title', 'like', "%$search%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$search%")->orWhere('nik', 'like', "%$search%"));
            });
        }

        return view('finance.claims.index', [
            'claims' => $query->paginate(10)->withQueryString(),
            'statusFilter' => $status,
            'search' => $search,
            'pageMode' => 'history',
        ]);
    }

    public function approvedDocuments(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $query = Claim::whereIn('status', ['approved_atasan', 'verified_finance'])
            ->with(['user:id,name,nik,division_code', 'approver:id,name', 'verifier:id,name', 'items:id,claim_id,category,amount'])
            ->latest('approved_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%$search%")
                    ->orWhere('title', 'like', "%$search%");
            });
        }

        return view('finance.documents.index', [
            'claims' => $query->paginate(10)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function show(Request $request, Claim $claim): View
    {
        abort_unless($claim->status !== 'draft', 403, 'Pengajuan draft belum dapat diakses oleh Finance.');

        $claim->load([
            'user',
            'supervisor',
            'approver',
            'verifier',
            'items.extras.attachments',
            'items.attachments',
            'histories',
        ]);

        return view('finance.claims.show', [
            'claim' => $claim,
            'backUrl' => $request->query('back') ?: route('finance.claims.index'),
        ]);
    }

    public function decide(Request $request, Claim $claim): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:verify,revise,reject'],
            'finance_note' => ['nullable', 'string', 'max:1000'],
            'confirm_verify' => ['nullable', 'boolean'],
        ], [
            'decision.required' => 'Pilih keputusan verifikasi Finance.',
        ]);

        $decision = $validated['decision'];
        $note = trim((string) ($validated['finance_note'] ?? ''));

        if (in_array($decision, ['revise', 'reject'], true) && $note === '') {
            throw ValidationException::withMessages([
                'finance_note' => $decision === 'revise'
                    ? 'Alasan permintaan revisi/klarifikasi wajib diisi.'
                    : 'Alasan penolakan wajib diisi saat menolak pengajuan.',
            ]);
        }

        $user = $request->user();

        $updatedClaim = DB::transaction(function () use ($claim, $user, $decision, $note) {
            $locked = Claim::whereKey($claim->id)->with('user:id,name,nik')->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'approved_atasan') {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan ini tidak dalam antrean verifikasi Finance (status saat ini: ' . $locked->statusLabel() . ').',
                ]);
            }

            $oldStatus = $locked->status;
            $locked->verified_by = $user->id;
            $locked->verifier_name_snapshot = $user->name;
            $locked->verified_at = now();

            if ($decision === 'verify') {
                $locked->status = 'verified_finance';
                $locked->finance_note = $note ?: 'Bukti transaksi telah diverifikasi dan disetujui oleh tim Finance.';
                $locked->pdf_status = 'pending';
                $locked->pdf_error = null;
                $actionLabel = 'Memverifikasi & menyetujui pengajuan (Finance)';
                $notifTitle = 'Pengajuan Diverifikasi Finance';
                $notifMsg = 'Pengajuan ' . $locked->claim_number . ' telah diverifikasi dan disetujui oleh Finance (' . $user->name . ').';
                $notifType = 'success';
            } elseif ($decision === 'revise') {
                $locked->status = 'revision_requested';
                $locked->finance_note = $note;
                $locked->review_note = '[Finance] ' . $note;
                $actionLabel = 'Meminta revisi / klarifikasi (Finance)';
                $notifTitle = 'Klarifikasi / Revisi dari Finance';
                $notifMsg = 'Pengajuan ' . $locked->claim_number . ' memerlukan revisi/klarifikasi Finance: ' . $note;
                $notifType = 'warning';
            } else {
                $locked->status = 'rejected';
                $locked->finance_note = $note;
                $locked->review_note = '[Finance] ' . $note;
                $actionLabel = 'Menolak pengajuan (Finance)';
                $notifTitle = 'Pengajuan Ditolak Finance';
                $notifMsg = 'Pengajuan ' . $locked->claim_number . ' ditolak oleh Finance: ' . $note;
                $notifType = 'danger';
            }

            $locked->save();

            ClaimHistory::create([
                'claim_id' => $locked->id,
                'actor_id' => $user->id,
                'actor_name' => $user->name,
                'actor_role' => $user->roleLabel(),
                'from_status' => $oldStatus,
                'to_status' => $locked->status,
                'action' => $actionLabel,
                'note' => $locked->finance_note,
            ]);

            AppNotification::create([
                'user_id' => $locked->user_id,
                'claim_id' => $locked->id,
                'title' => $notifTitle,
                'message' => $notifMsg,
                'type' => $notifType,
                'url' => route('karyawan.claims.show', $locked),
            ]);

            return $locked;
        });

        if ($decision === 'verify') {
            if (app()->runningUnitTests()) {
                GenerateApprovalPdfJob::dispatchSync($updatedClaim->id);
            } else {
                GenerateApprovalPdfJob::dispatchAfterResponse($updatedClaim->id);
            }
        }

        UserAuditLog::record(
            'finance_ela',
            match ($decision) {
                'verify' => 'Verifikasi Pengajuan Klaim (Finance)',
                'revise' => 'Minta Revisi Klaim (Finance)',
                default => 'Tolak Pengajuan Klaim (Finance)',
            },
            $updatedClaim->claim_number,
            'Karyawan: ' . ($updatedClaim->employee_name_snapshot ?: '-') . ($note ? ' · Catatan: ' . $note : ''),
            $user,
            $updatedClaim->user_id
        );

        $msg = match ($decision) {
            'verify' => 'Pengajuan ' . $updatedClaim->claim_number . ' berhasil diverifikasi Finance. Dokumen PDF diperbarui.',
            'revise' => 'Pengajuan ' . $updatedClaim->claim_number . ' dikembalikan kepada Karyawan untuk revisi/klarifikasi.',
            default => 'Pengajuan ' . $updatedClaim->claim_number . ' telah ditolak oleh Finance.',
        };

        return redirect()->route('finance.claims.show', $updatedClaim)->with('status', $msg);
    }

    public function elaScanner(): View
    {
        $attachments = ClaimAttachment::with(['item.claim.user:id,name,nik,division_code'])
            ->whereHas('item.claim', fn ($q) => $q->whereIn('status', ['approved_atasan', 'verified_finance']))
            ->latest('id')
            ->paginate(12);

        return view('finance.ela-scanner', [
            'attachments' => $attachments,
            'elaQuality' => (int) config('klaimku.ela.quality', 85),
            'elaScale' => (int) config('klaimku.ela.scale', 18),
        ]);
    }

    public function analyzeUploadedEla(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'receipt_image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'quality' => ['nullable', 'integer', 'min:50', 'max:98'],
            'scale' => ['nullable', 'integer', 'min:5', 'max:50'],
            'mode' => ['nullable', 'in:rgb,heatmap'],
        ], [
            'receipt_image.required' => 'Pilih foto bon (JPEG/PNG/WebP) terlebih dahulu.',
            'receipt_image.mimes' => 'Format foto bon harus JPEG, PNG, atau WebP.',
            'receipt_image.max' => 'Ukuran foto bon maksimal 15 MB.',
        ]);

        try {
            $file = $validated['receipt_image'];
            $result = $this->elaService->analyzeRawPath(
                $file->getRealPath(),
                isset($validated['quality']) ? (int) $validated['quality'] : null,
                isset($validated['scale']) ? (int) $validated['scale'] : null,
                $validated['mode'] ?? 'rgb',
                $file->getClientOriginalName()
            );

            UserAuditLog::record(
                'finance_ela',
                'Analisis ELA Upload Manual',
                $file->getClientOriginalName(),
                'Hasil: ' . ($result['prediction'] ?? '-') . ' (Skor: ' . ($result['tamper_score'] ?? 0) . '%)',
                $request->user()
            );

            return response()->json([
                'ok' => true,
                'original_name' => $file->getClientOriginalName(),
                'ela_data_uri' => $result['ela_data_uri'],
                'quality' => $result['quality'],
                'scale' => $result['scale'],
                'mode' => $result['mode'],
                'width' => $result['width'],
                'height' => $result['height'],
                'processing_ms' => $result['processing_ms'],
                'mean_diff' => $result['mean_diff'],
                'max_diff' => $result['max_diff'],
                'high_diff_pct' => $result['high_diff_pct'],
                'block_anomaly_ratio' => $result['block_anomaly_ratio'],
                'max_to_median_ratio' => $result['max_to_median_ratio'] ?? $result['block_anomaly_ratio'],
                'peak_z_score' => $result['peak_z_score'] ?? 0.0,
                'flat_blocks' => $result['flat_blocks'] ?? 0,
                'source_format' => $result['source_format'],
                'prediction' => $result['prediction'],
                'is_manipulated' => $result['is_manipulated'],
                'confidence_pct' => $result['confidence_pct'],
                'tamper_score' => $result['tamper_score'],
                'model_engine' => $result['model_engine'],
                'exif' => $result['exif'],
                'forensic_note' => $result['forensic_note'],
                'disclaimer' => $result['disclaimer'],
            ]);
        } catch (Throwable $e) {
            report($e);
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage() ?: 'Gagal memproses analisis ELA pada gambar ini.',
            ], 422);
        }
    }

    public function analyzeEla(Request $request, ClaimAttachment $attachment): JsonResponse
    {
        $attachment->loadMissing('item.claim');
        $claim = $attachment->item?->claim;
        abort_unless($claim !== null && $claim->status !== 'draft', 404);

        $quality = $request->input('quality') ? (int) $request->input('quality') : null;
        $scale = $request->input('scale') ? (int) $request->input('scale') : null;
        $mode = (string) $request->input('mode', 'rgb');

        try {
            $result = $this->elaService->analyze($attachment, $quality, $scale, $mode);

            UserAuditLog::record(
                'finance_ela',
                'Analisis ELA Lampiran Klaim',
                $claim->claim_number,
                'File: ' . $attachment->original_name . ' · Hasil: ' . ($result['prediction'] ?? '-') . ' (Skor: ' . ($result['tamper_score'] ?? 0) . '%)',
                $request->user(),
                $claim->user_id
            );

            return response()->json([
                'ok' => true,
                'attachment_id' => $attachment->id,
                'original_name' => $attachment->original_name,
                'original_url' => route('attachments.view', $attachment),
                'ela_image_url' => route('finance.ela.image', [
                    'attachment' => $attachment,
                    'q' => $result['quality'],
                    's' => $result['scale'],
                    'm' => $result['mode'],
                ]) . '&v=' . time(),
                'quality' => $result['quality'],
                'scale' => $result['scale'],
                'mode' => $result['mode'],
                'width' => $result['width'],
                'height' => $result['height'],
                'cached' => $result['cached'],
                'processing_ms' => $result['processing_ms'],
                'mean_diff' => $result['mean_diff'],
                'max_diff' => $result['max_diff'],
                'high_diff_pct' => $result['high_diff_pct'],
                'block_anomaly_ratio' => $result['block_anomaly_ratio'],
                'max_to_median_ratio' => $result['max_to_median_ratio'] ?? $result['block_anomaly_ratio'],
                'peak_z_score' => $result['peak_z_score'] ?? 0.0,
                'flat_blocks' => $result['flat_blocks'] ?? 0,
                'source_format' => $result['source_format'],
                'prediction' => $result['prediction'],
                'is_manipulated' => $result['is_manipulated'],
                'confidence_pct' => $result['confidence_pct'],
                'tamper_score' => $result['tamper_score'],
                'model_engine' => $result['model_engine'],
                'exif' => $result['exif'],
                'forensic_note' => $result['forensic_note'],
                'disclaimer' => $result['disclaimer'],
            ]);
        } catch (Throwable $e) {
            report($e);
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage() ?: 'Gagal memproses analisis ELA pada gambar ini.',
            ], 422);
        }
    }

    public function elaImage(Request $request, ClaimAttachment $attachment): BinaryFileResponse
    {
        $attachment->loadMissing('item.claim');
        $claim = $attachment->item?->claim;
        abort_unless($claim !== null && $claim->status !== 'draft', 404);

        $quality = $request->query('q') ? (int) $request->query('q') : null;
        $scale = $request->query('s') ? (int) $request->query('s') : null;
        $mode = (string) $request->query('m', 'rgb');

        $result = $this->elaService->analyze($attachment, $quality, $scale, $mode);
        $fullPath = Storage::disk('local')->path($result['cache_path']);
        abort_unless(is_file($fullPath), 404);

        return response()->file($fullPath, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
