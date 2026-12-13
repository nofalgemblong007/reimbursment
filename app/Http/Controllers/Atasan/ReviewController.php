<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateApprovalPdfJob;
use App\Models\AppNotification;
use App\Models\Claim;
use App\Models\ClaimHistory;
use App\Models\UserAuditLog;
use App\Services\ApprovalPdfService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();

        $stats = Claim::where('supervisor_id', $user->id)
            ->where('status', '!=', 'draft')
            ->selectRaw('status, COUNT(*) as total_count')
            ->groupBy('status')
            ->pluck('total_count', 'status');

        $counts = [
            'submitted' => (int) ($stats['submitted'] ?? 0),
            'revision_requested' => (int) ($stats['revision_requested'] ?? 0),
            'approved' => (int) (($stats['approved_atasan'] ?? 0) + ($stats['verified_finance'] ?? 0) + ($stats['approved'] ?? 0)),
            'rejected' => (int) ($stats['rejected'] ?? 0),
            'subordinates' => $user->subordinates()->where('is_active', true)->count(),
        ];

        $pendingClaims = Claim::where('supervisor_id', $user->id)
            ->where('status', 'submitted')
            ->with(['user:id,name,nik,division_code', 'items:id,claim_id,category,amount'])
            ->latest('submitted_at')
            ->limit(10)
            ->get();

        $recentReviewed = Claim::where('supervisor_id', $user->id)
            ->whereIn('status', ['approved_atasan', 'verified_finance', 'approved', 'revision_requested', 'rejected'])
            ->with(['user:id,name,nik,division_code', 'items:id,claim_id,category,amount'])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        return view('atasan.dashboard', [
            'user' => $user,
            'counts' => $counts,
            'pendingClaims' => $pendingClaims,
            'recentReviewed' => $recentReviewed,
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status', 'submitted');
        $search = trim((string) $request->query('q', ''));

        $query = Claim::where('supervisor_id', $user->id)
            ->where('status', '!=', 'draft')
            ->with(['user:id,name,nik,division_code', 'items:id,claim_id,category,amount'])
            ->latest('updated_at');

        if ($status && $status !== 'all' && array_key_exists($status, Claim::STATUS_LABELS)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%$search%")
                    ->orWhere('title', 'like', "%$search%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$search%")->orWhere('nik', 'like', "%$search%"));
            });
        }

        return view('atasan.claims.index', [
            'claims' => $query->paginate(10)->withQueryString(),
            'statusFilter' => $status,
            'search' => $search,
            'pageMode' => 'queue',
        ]);
    }

    public function history(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $query = Claim::where('supervisor_id', $user->id)
            ->whereIn('status', ['approved_atasan', 'verified_finance', 'approved', 'revision_requested', 'rejected'])
            ->with(['user:id,name,nik,division_code', 'items:id,claim_id,category,amount'])
            ->latest('updated_at');

        if ($status && in_array($status, ['approved_atasan', 'verified_finance', 'revision_requested', 'rejected'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%$search%")
                    ->orWhere('title', 'like', "%$search%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$search%")->orWhere('nik', 'like', "%$search%"));
            });
        }

        return view('atasan.claims.index', [
            'claims' => $query->paginate(10)->withQueryString(),
            'statusFilter' => $status,
            'search' => $search,
            'pageMode' => 'history',
        ]);
    }

    public function approvedDocuments(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));

        $query = Claim::where('supervisor_id', $user->id)
            ->whereIn('status', ['approved_atasan', 'verified_finance', 'approved'])
            ->with(['user:id,name,nik,division_code', 'items:id,claim_id,category,amount'])
            ->latest('approved_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%$search%")
                    ->orWhere('title', 'like', "%$search%");
            });
        }

        return view('atasan.documents.index', [
            'claims' => $query->paginate(10)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function show(Request $request, Claim $claim): View
    {
        $user = $request->user();
        abort_unless($claim->supervisor_id === $user->id && $claim->status !== 'draft', 403);

        $claim->load([
            'user',
            'supervisor',
            'approver',
            'items.extras.attachments',
            'items.attachments',
            'histories',
        ]);

        return view('atasan.claims.show', [
            'claim' => $claim,
            'user' => $user,
            'backUrl' => $request->query('back') ?: route('atasan.claims.index'),
        ]);
    }

    public function decide(Request $request, Claim $claim): RedirectResponse
    {
        $user = $request->user();
        abort_unless($claim->supervisor_id === $user->id, 403);

        $validated = $request->validate([
            'decision' => ['required', 'in:approve,revise,reject'],
            'review_note' => ['nullable', 'string', 'max:1000'],
            'confirm_approval' => ['nullable', 'boolean'],
            'signature_data' => ['nullable', 'string'],
            'signature_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ], [
            'decision.required' => 'Pilih keputusan pemeriksaan (ACC, Minta Revisi, atau Tolak).',
        ]);

        $decision = $validated['decision'];
        $note = trim((string) ($validated['review_note'] ?? ''));

        if (in_array($decision, ['revise', 'reject'], true) && $note === '') {
            throw ValidationException::withMessages([
                'review_note' => $decision === 'revise'
                    ? 'Alasan revisi wajib diisi saat meminta revisi kepada karyawan.'
                    : 'Alasan penolakan wajib diisi saat menolak pengajuan.',
            ]);
        }

        $signaturePath = $user->signature_path;

        if ($decision === 'approve') {
            if ($request->hasFile('signature_file')) {
                $signaturePath = $request->file('signature_file')->store('signatures', 'public');
                $user->signature_path = $signaturePath;
                $user->save();
            } elseif (!empty($validated['signature_data']) && str_starts_with($validated['signature_data'], 'data:image/png;base64,')) {
                $raw = base64_decode(substr($validated['signature_data'], strlen('data:image/png;base64,')));
                if ($raw !== false && strlen($raw) <= 5 * 1024 * 1024) {
                    $filename = 'signatures/acc-' . $claim->id . '-' . time() . '.png';
                    Storage::disk('public')->put($filename, $raw);
                    $signaturePath = $filename;
                    if (!$user->signature_path) {
                        $user->signature_path = $signaturePath;
                        $user->save();
                    }
                }
            }

            if (!$signaturePath && is_file(public_path('images/demo/ttd-budi.png'))) {
                $signaturePath = 'images/demo/ttd-budi.png';
            }
        }

        // Anti race condition: lock the claim row inside DB::transaction()
        $updatedClaim = DB::transaction(function () use ($claim, $user, $decision, $note, $signaturePath) {
            $locked = Claim::whereKey($claim->id)->with('user:id,name,nik')->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'submitted') {
                throw ValidationException::withMessages([
                    'decision' => 'Pengajuan ini sudah diproses sebelumnya (status saat ini: ' . $locked->statusLabel() . ').',
                ]);
            }

            $oldStatus = $locked->status;

            if ($decision === 'approve') {
                $capacityError = app(ApprovalPdfService::class)->validateCapacity($locked);
                if ($capacityError !== null) {
                    throw ValidationException::withMessages([
                        'decision' => $capacityError,
                    ]);
                }

                $locked->status = 'approved_atasan';
                $locked->approved_by = $user->id;
                $locked->employee_name_snapshot = $locked->employee_name_snapshot ?: $locked->user?->name;
                $locked->employee_nik_snapshot = $locked->employee_nik_snapshot ?: $locked->user?->nik;
                $locked->approver_name_snapshot = $user->name;
                $locked->approver_division_snapshot = $user->division_code;
                $locked->approver_signature_snapshot = $signaturePath;
                $locked->approved_at = now();
                $locked->review_note = $note ?: 'Disetujui sesuai rincian dan bukti transaksi.';
                $locked->verified_by = null;
                $locked->verifier_name_snapshot = null;
                $locked->verified_at = null;
                $locked->finance_note = null;
                $locked->pdf_status = 'pending';
                $locked->pdf_path = null;
                $locked->pdf_error = null;
                $actionLabel = 'Menyetujui pengajuan (ACC Atasan)';
                $notifTitle = 'Pengajuan Disetujui Atasan (ACC)';
                $notifMsg = 'Pengajuan ' . $locked->claim_number . ' telah disetujui oleh ' . $user->name . ' dan diteruskan ke Finance.';
                $notifType = 'success';
            } elseif ($decision === 'revise') {
                $locked->status = 'revision_requested';
                $locked->review_note = $note;
                $actionLabel = 'Meminta revisi pengajuan';
                $notifTitle = 'Pengajuan Perlu Revisi';
                $notifMsg = 'Pengajuan ' . $locked->claim_number . ' dikembalikan untuk revisi: ' . $note;
                $notifType = 'warning';
            } else {
                $locked->status = 'rejected';
                $locked->review_note = $note;
                $actionLabel = 'Menolak pengajuan';
                $notifTitle = 'Pengajuan Ditolak';
                $notifMsg = 'Pengajuan ' . $locked->claim_number . ' ditolak: ' . $note;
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
                'note' => $locked->review_note,
            ]);

            AppNotification::create([
                'user_id' => $locked->user_id,
                'claim_id' => $locked->id,
                'title' => $notifTitle,
                'message' => $notifMsg,
                'type' => $notifType,
                'url' => route('karyawan.claims.show', $locked),
            ]);

            if ($decision === 'approve') {
                $financeUsers = \App\Models\User::where('role', 'finance')->where('is_active', true)->pluck('id');
                foreach ($financeUsers as $finId) {
                    AppNotification::create([
                        'user_id' => $finId,
                        'claim_id' => $locked->id,
                        'title' => 'Pengajuan Siap Verifikasi Finance',
                        'message' => $locked->claim_number . ' (' . ($locked->employee_name_snapshot ?: 'Karyawan') . ') telah di-ACC Atasan dan menunggu verifikasi Finance.',
                        'type' => 'info',
                        'url' => route('finance.claims.show', $locked),
                    ]);
                }
            }

            return $locked;
        });

        if ($decision === 'approve') {
            if (app()->runningUnitTests()) {
                GenerateApprovalPdfJob::dispatchSync($updatedClaim->id);
            } else {
                GenerateApprovalPdfJob::dispatchAfterResponse($updatedClaim->id);
            }
        }

        UserAuditLog::record(
            'approval',
            match ($decision) {
                'approve' => 'ACC Pengajuan Klaim (Atasan)',
                'revise' => 'Minta Revisi Klaim (Atasan)',
                default => 'Tolak Pengajuan Klaim (Atasan)',
            },
            $updatedClaim->claim_number,
            'Karyawan: ' . ($updatedClaim->employee_name_snapshot ?: '-') . ($note ? ' · Catatan: ' . $note : ''),
            $user,
            $updatedClaim->user_id
        );

        $msg = match ($decision) {
            'approve' => 'Pengajuan ' . $updatedClaim->claim_number . ' telah disetujui (ACC) oleh ' . $user->name . '. Dokumen PDF sedang disiapkan.',
            'revise' => 'Pengajuan ' . $updatedClaim->claim_number . ' dikembalikan ke Karyawan dengan status Perlu Revisi.',
            default => 'Pengajuan ' . $updatedClaim->claim_number . ' telah ditolak beserta alasannya.',
        };

        return redirect()->route('atasan.claims.show', $updatedClaim)->with('status', $msg);
    }
}
