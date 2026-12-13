<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\Claim;
use App\Models\ClaimAttachment;
use App\Models\ClaimHistory;
use App\Models\ClaimItem;
use App\Models\ClaimItemExtra;
use App\Models\UserAuditLog;
use App\Services\ClaimCalculatorService;
use App\Services\MasterDataService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClaimController extends Controller
{
    public function __construct(private readonly ClaimCalculatorService $calculator)
    {
    }

    public function dashboard(Request $request): View
    {
        $user = $request->user()->load('supervisor');

        $stats = Claim::where('user_id', $user->id)
            ->selectRaw("status, COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_sum")
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $counts = [
            'draft' => (int) ($stats['draft']->total_count ?? 0),
            'submitted' => (int) ($stats['submitted']->total_count ?? 0),
            'revision_requested' => (int) ($stats['revision_requested']->total_count ?? 0),
            'approved' => (int) (($stats['approved_atasan']->total_count ?? 0) + ($stats['verified_finance']->total_count ?? 0) + ($stats['approved']->total_count ?? 0)),
            'rejected' => (int) ($stats['rejected']->total_count ?? 0),
            'total_nominal' => (float) (($stats['approved_atasan']->total_sum ?? 0) + ($stats['verified_finance']->total_sum ?? 0) + ($stats['approved']->total_sum ?? 0)),
        ];

        $recentClaims = Claim::where('user_id', $user->id)
            ->with(['items:id,claim_id,category,amount', 'supervisor:id,name,division_code'])
            ->latest('updated_at')
            ->limit(8)
            ->get();

        return view('karyawan.dashboard', [
            'user' => $user,
            'counts' => $counts,
            'recentClaims' => $recentClaims,
        ]);
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $query = Claim::where('user_id', $user->id)
            ->with(['items:id,claim_id,category,expense_date,amount', 'supervisor:id,name,division_code', 'approver:id,name'])
            ->latest('updated_at');

        if ($status && array_key_exists($status, Claim::STATUS_LABELS)) {
            $query->where('status', $status);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%$search%")
                    ->orWhere('title', 'like', "%$search%");
            });
        }

        return view('karyawan.claims.index', [
            'claims' => $query->paginate(10)->withQueryString(),
            'statusFilter' => $status,
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }

    public function approvedDocuments(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));

        $query = Claim::where('user_id', $user->id)
            ->whereIn('status', ['approved_atasan', 'verified_finance', 'approved'])
            ->with(['items:id,claim_id,category,amount', 'approver:id,name'])
            ->latest('approved_at');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%$search%")
                    ->orWhere('title', 'like', "%$search%");
            });
        }

        return view('karyawan.documents.index', [
            'claims' => $query->paginate(10)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        return view('karyawan.claims.form', [
            'claim' => null,
            'holidays' => MasterDataService::holidayMap(),
            'rates' => ClaimCalculatorService::rates(),
            'categories' => MasterDataService::categories(),
            'googleMapsApiKey' => (string) config('klaimku.google_maps.api_key', ''),
            'tollEstimatePerKm' => (int) config('klaimku.google_maps.toll_estimate_per_km', 1200),
            'user' => $request->user()->load('supervisor'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->persistClaim($request, null);
    }

    public function show(Request $request, Claim $claim): View
    {
        abort_unless($claim->user_id === $request->user()->id, 403);

        $claim->load([
            'user.supervisor',
            'supervisor',
            'approver',
            'items.extras.attachments',
            'items.attachments',
            'histories',
        ]);

        return view('karyawan.claims.show', [
            'claim' => $claim,
            'backUrl' => $request->query('back') ?: route('karyawan.claims.index'),
        ]);
    }

    public function edit(Request $request, Claim $claim): View|RedirectResponse
    {
        abort_unless($claim->user_id === $request->user()->id, 403);

        if (!$claim->isEditableByEmployee()) {
            return redirect()->route('karyawan.claims.show', $claim)
                ->withErrors(['claim' => 'Pengajuan yang telah dikirim atau diproses tidak dapat diedit bebas.']);
        }

        $claim->load(['items.extras.attachments', 'items.attachments']);

        return view('karyawan.claims.form', [
            'claim' => $claim,
            'holidays' => MasterDataService::holidayMap(),
            'rates' => ClaimCalculatorService::rates(),
            'categories' => MasterDataService::categories(),
            'googleMapsApiKey' => (string) config('klaimku.google_maps.api_key', ''),
            'tollEstimatePerKm' => (int) config('klaimku.google_maps.toll_estimate_per_km', 1200),
            'user' => $request->user()->load('supervisor'),
        ]);
    }

    public function update(Request $request, Claim $claim): RedirectResponse
    {
        abort_unless($claim->user_id === $request->user()->id, 403);

        if (!$claim->isEditableByEmployee()) {
            return redirect()->route('karyawan.claims.show', $claim)
                ->withErrors(['claim' => 'Pengajuan ini sudah terkunci dan tidak dapat diedit.']);
        }

        return $this->persistClaim($request, $claim);
    }

    public function destroy(Request $request, Claim $claim): RedirectResponse
    {
        abort_unless($claim->user_id === $request->user()->id, 403);

        if ($claim->status !== 'draft') {
            return back()->withErrors(['claim' => 'Hanya pengajuan berstatus Draft yang dapat dihapus.']);
        }

        $claimNumber = $claim->claim_number;
        $claim->delete();

        UserAuditLog::record(
            'claim',
            'Hapus Draft Klaim',
            $claimNumber,
            'Karyawan menghapus draft pengajuan.',
            $request->user(),
            $request->user()->id
        );

        return redirect()->route('karyawan.claims.index')
            ->with('status', 'Draft pengajuan berhasil dihapus.');
    }

    public function calculateMapsDistance(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'origin' => ['required', 'string', 'max:150'],
            'destination' => ['required', 'string', 'max:150'],
            'vehicle_type' => ['nullable', 'in:mobil,motor'],
        ], [
            'origin.required' => 'Isi lokasi berangkat terlebih dahulu.',
            'destination.required' => 'Isi lokasi tujuan terlebih dahulu.',
        ]);

        $apiKey = trim((string) config('klaimku.google_maps.api_key', ''));
        if ($apiKey === '') {
            return response()->json([
                'ok' => false,
                'missing_key' => true,
                'message' => 'GOOGLE_MAPS_API_KEY belum diisi di file .env. Anda tetap dapat mengisi jarak secara manual atau membuka rute di Google Maps.',
            ], 422);
        }

        $params = [
            'origins' => $validated['origin'],
            'destinations' => $validated['destination'],
            'mode' => 'driving',
            'language' => 'id',
            'region' => 'id',
            'key' => $apiKey,
        ];
        if (($validated['vehicle_type'] ?? 'mobil') === 'motor') {
            $params['avoid'] = 'tolls';
        }

        $res = Http::timeout(8)->get('https://maps.googleapis.com/maps/api/distancematrix/json', $params);
        if (!$res->ok()) {
            return response()->json([
                'ok' => false,
                'message' => 'Gagal menghubungi layanan Google Maps Distance Matrix.',
            ], 502);
        }

        $data = $res->json();
        $element = $data['rows'][0]['elements'][0] ?? null;

        if (($data['status'] ?? '') !== 'OK' || ($element['status'] ?? '') !== 'OK') {
            return response()->json([
                'ok' => false,
                'message' => 'Rute tidak ditemukan oleh Google Maps (' . ($element['status'] ?? $data['status'] ?? 'UNKNOWN') . '). Perjelas nama alamat/kota.',
            ], 422);
        }

        $meters = (int) ($element['distance']['value'] ?? 0);
        $km = round($meters / 1000, 1);

        return response()->json([
            'ok' => true,
            'distance_km' => $km,
            'distance_text' => $element['distance']['text'] ?? ($km . ' km'),
            'duration_text' => $element['duration']['text'] ?? '-',
            'origin_address' => $data['origin_addresses'][0] ?? $validated['origin'],
            'destination_address' => $data['destination_addresses'][0] ?? $validated['destination'],
        ]);
    }

    private function persistClaim(Request $request, ?Claim $existing): RedirectResponse
    {
        $user = $request->user();
        $action = $request->input('submit_action', 'draft'); // 'draft' or 'submit'
        $isSubmit = $action === 'submit';

        $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'no_receipt_reason' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
        ], [
            'title.required' => 'Tujuan / keperluan pengajuan wajib diisi.',
            'items.required' => 'Tambahkan minimal 1 rincian pengeluaran.',
            'items.min' => 'Tambahkan minimal 1 rincian pengeluaran.',
        ]);

        if ($isSubmit && !$user->supervisor_id) {
            throw ValidationException::withMessages([
                'supervisor' => 'Akun Anda belum terhubung dengan Atasan pemeriksa. Hubungi Admin.',
            ]);
        }

        $noReceiptReason = trim((string) $request->input('no_receipt_reason', ''));
        $holidayMap = MasterDataService::holidayMap();
        $rawItems = $request->input('items', []);
        $computedItems = [];

        foreach ($rawItems as $idx => $raw) {
            $existingItemId = !empty($raw['id']) && $existing ? (int) $raw['id'] : null;
            $existingItem = $existingItemId
                ? $existing->items()->with(['attachments', 'extras.attachments'])->find($existingItemId)
                : null;

            $deletedAttachmentIds = array_map('intval', (array) ($raw['delete_attachments'] ?? []));

            $existingBonCount = $existingItem
                ? $existingItem->attachments->where('slot', 'bon')->whereNotIn('id', $deletedAttachmentIds)->count()
                : 0;
            $existingOdoStartCount = $existingItem
                ? $existingItem->attachments->where('slot', 'odo_start')->whereNotIn('id', $deletedAttachmentIds)->count()
                : 0;
            $existingOdoEndCount = $existingItem
                ? $existingItem->attachments->where('slot', 'odo_end')->whereNotIn('id', $deletedAttachmentIds)->count()
                : 0;

            $uploadedBons = $request->file("items.$idx.bon_files") ?? [];
            if (!is_array($uploadedBons)) {
                $uploadedBons = [$uploadedBons];
            }
            $uploadedOdoStart = $request->file("items.$idx.odo_start_file");
            $uploadedOdoEnd = $request->file("items.$idx.odo_end_file");

            $rawExtras = is_array($raw['extras'] ?? null) ? $raw['extras'] : [];
            foreach ($rawExtras as $exIdx => $exRow) {
                $exFiles = $request->file("items.$idx.extras.$exIdx.bon_files") ?? [];
                if (!is_array($exFiles)) {
                    $exFiles = [$exFiles];
                }
                $existingExId = !empty($exRow['id']) && $existingItem ? (int) $exRow['id'] : null;
                $existingExtra = $existingExId ? $existingItem->extras->firstWhere('id', $existingExId) : null;
                $hasExPhotos = $existingExtra
                    ? $existingExtra->attachments->whereNotIn('id', $deletedAttachmentIds)->count() > 0
                    : false;

                $rawExtras[$exIdx]['uploaded_files'] = $exFiles;
                $rawExtras[$exIdx]['has_existing_photos'] = $hasExPhotos;
            }
            $raw['extras'] = $rawExtras;

            $computed = $this->calculator->computeAndValidateItem(
                index: (int) $idx,
                raw: $raw,
                holidayMap: $holidayMap,
                userDivisionCode: $user->division_code,
                requirePhotosForSubmit: $isSubmit,
                hasExistingBonPhotos: $existingBonCount > 0,
                hasExistingOdoStartPhoto: $existingOdoStartCount > 0,
                hasExistingOdoEndPhoto: $existingOdoEndCount > 0,
                uploadedBonFiles: $uploadedBons,
                uploadedOdoStart: $uploadedOdoStart,
                uploadedOdoEnd: $uploadedOdoEnd,
                hasNoReceiptReason: $noReceiptReason !== ''
            );

            $computed['existing_item'] = $existingItem;
            $computed['deleted_attachment_ids'] = $deletedAttachmentIds;
            $computed['uploaded_bons'] = $uploadedBons;
            $computed['uploaded_odo_start'] = $uploadedOdoStart;
            $computed['uploaded_odo_end'] = $uploadedOdoEnd;

            $computedItems[] = $computed;
        }

        $claim = DB::transaction(function () use ($existing, $user, $request, $isSubmit, $noReceiptReason, $computedItems) {
            if ($existing) {
                $claim = Claim::whereKey($existing->id)->lockForUpdate()->firstOrFail();
                if (!$claim->isEditableByEmployee()) {
                    throw ValidationException::withMessages([
                        'claim' => 'Pengajuan ini sudah terkunci dan tidak dapat diubah.',
                    ]);
                }
            } else {
                $claim = new Claim();
                $claim->claim_number = $this->generateClaimNumber();
                $claim->user_id = $user->id;
            }

            $oldStatus = $existing ? $claim->status : null;
            $wasRevision = $oldStatus === 'revision_requested';
            $newStatus = $isSubmit ? 'submitted' : ($wasRevision ? 'revision_requested' : 'draft');

            $claim->supervisor_id = $user->supervisor_id;
            $claim->employee_name_snapshot = $user->name;
            $claim->employee_nik_snapshot = $user->nik;
            $claim->division_code = $user->division_code;
            $claim->division_name = $user->division_name;
            $claim->title = trim((string) $request->input('title'));
            $claim->no_receipt_reason = $noReceiptReason !== '' ? $noReceiptReason : null;
            $claim->status = $newStatus;

            $empSigData = (string) $request->input('employee_signature_data', '');
            if ($empSigData !== '' && str_starts_with($empSigData, 'data:image/png;base64,')) {
                $rawSig = base64_decode(substr($empSigData, strlen('data:image/png;base64,')), true);
                if ($rawSig !== false && strlen($rawSig) <= 5 * 1024 * 1024) {
                    $sigPath = 'signatures/emp-' . $user->id . '-' . time() . '.png';
                    Storage::disk('public')->put($sigPath, $rawSig);
                    $claim->employee_signature_snapshot = $sigPath;
                }
            }

            if ($isSubmit) {
                $claim->submitted_at = now();
                if ($wasRevision) {
                    $claim->revision_number = ((int) $claim->revision_number) + 1;
                }
                $claim->approved_by = null;
                $claim->approver_name_snapshot = null;
                $claim->approver_division_snapshot = null;
                $claim->approver_signature_snapshot = null;
                $claim->approved_at = null;
                $claim->pdf_status = null;
                $claim->pdf_path = null;
                $claim->pdf_error = null;
                $claim->pdf_generated_at = null;
            }

            $claim->total_amount = collect($computedItems)->sum('amount');
            $claim->save();

            $keptItemIds = collect($computedItems)
                ->map(fn ($c) => $c['existing_item']?->id)
                ->filter()
                ->values()
                ->all();

            if ($existing) {
                $claim->items()->whereNotIn('id', $keptItemIds)->delete();
            }

            foreach ($computedItems as $comp) {
                $item = $comp['existing_item'] ?? new ClaimItem(['claim_id' => $claim->id]);

                if (!empty($comp['deleted_attachment_ids'])) {
                    ClaimAttachment::where('claim_item_id', $item->id)
                        ->whereIn('id', $comp['deleted_attachment_ids'])
                        ->delete();
                }

                $item->fill([
                    'claim_id' => $claim->id,
                    'category' => $comp['category'],
                    'expense_date' => $comp['expense_date'],
                    'day_name' => $comp['day_name'],
                    'title' => $comp['title'],
                    'description' => $comp['description'],
                    'um_zone' => $comp['um_zone'],
                    'customer_name' => $comp['customer_name'],
                    'destination_city' => $comp['destination_city'],
                    'custom_amount_reason' => $comp['custom_amount_reason'],
                    'vehicle_type' => $comp['vehicle_type'],
                    'origin' => $comp['origin'],
                    'destination' => $comp['destination'],
                    'odo_start' => $comp['odo_start'],
                    'odo_end' => $comp['odo_end'],
                    'distance_km' => $comp['distance_km'],
                    'rate_per_km' => $comp['rate_per_km'],
                    'km_amount' => $comp['km_amount'],
                    'toll_amount' => $comp['toll_amount'] ?? 0,
                    'route_source' => $comp['route_source'] ?? null,
                    'is_holiday_overtime' => $comp['is_holiday_overtime'],
                    'overtime_basis' => $comp['overtime_basis'],
                    'base_amount' => $comp['base_amount'],
                    'extras_amount' => $comp['extras_amount'],
                    'amount' => $comp['amount'],
                ]);
                $item->save();

                if ($comp['uploaded_odo_start']) {
                    $item->attachments()->where('slot', 'odo_start')->delete();
                    $this->storeAttachment($item->id, null, 'odo_start', $comp['uploaded_odo_start']);
                }
                if ($comp['uploaded_odo_end']) {
                    $item->attachments()->where('slot', 'odo_end')->delete();
                    $this->storeAttachment($item->id, null, 'odo_end', $comp['uploaded_odo_end']);
                }
                foreach ($comp['uploaded_bons'] as $bonFile) {
                    $this->storeAttachment($item->id, null, 'bon', $bonFile);
                }

                $keptExtraIds = [];
                foreach ($comp['extras'] as $exData) {
                    $extra = !empty($exData['id'])
                        ? ClaimItemExtra::where('claim_item_id', $item->id)->find((int) $exData['id'])
                        : null;
                    if (!$extra) {
                        $extra = new ClaimItemExtra(['claim_item_id' => $item->id]);
                    }
                    $extra->description = $exData['description'];
                    $extra->amount = $exData['amount'];
                    $extra->save();
                    $keptExtraIds[] = $extra->id;

                    foreach ($exData['uploaded_files'] as $ef) {
                        $this->storeAttachment($item->id, $extra->id, 'extra_bon', $ef);
                    }
                }
                $item->extras()->whereNotIn('id', $keptExtraIds)->delete();
            }

            $actionText = match (true) {
                $isSubmit && $wasRevision => 'Mengirim ulang hasil revisi pengajuan (Revisi #' . $claim->revision_number . ')',
                $isSubmit => 'Mengirim pengajuan ke Atasan',
                !$existing => 'Menyimpan pengajuan sebagai Draft',
                default => 'Memperbarui rincian pengajuan',
            };

            ClaimHistory::create([
                'claim_id' => $claim->id,
                'actor_id' => $user->id,
                'actor_name' => $user->name,
                'actor_role' => $user->roleLabel(),
                'from_status' => $oldStatus,
                'to_status' => $claim->status,
                'action' => $actionText,
                'note' => 'Total pengajuan: Rp' . number_format((float) $claim->total_amount, 0, ',', '.'),
            ]);

            if ($isSubmit && $claim->supervisor_id) {
                AppNotification::create([
                    'user_id' => $claim->supervisor_id,
                    'claim_id' => $claim->id,
                    'title' => 'Pengajuan Baru Menunggu Pemeriksaan',
                    'message' => $user->name . ' mengirim pengajuan ' . $claim->claim_number . ' senilai Rp' . number_format((float) $claim->total_amount, 0, ',', '.') . '.',
                    'type' => 'info',
                    'url' => route('atasan.claims.show', $claim),
                ]);
            }

            return $claim;
        });

        UserAuditLog::record(
            'claim',
            $isSubmit ? ($existing ? 'Kirim Ulang Pengajuan Klaim' : 'Kirim Pengajuan Klaim') : 'Simpan Draft Klaim',
            $claim->claim_number,
            $claim->title . ' · Total: Rp' . number_format((float) $claim->total_amount, 0, ',', '.'),
            $user,
            $user->id
        );

        $msg = $isSubmit
            ? 'Pengajuan ' . $claim->claim_number . ' berhasil dikirim ke Atasan untuk diperiksa.'
            : 'Pengajuan ' . $claim->claim_number . ' berhasil disimpan sebagai Draft.';

        return redirect()->route('karyawan.claims.show', $claim)->with('status', $msg);
    }

    private function storeAttachment(int $itemId, ?int $extraId, string $slot, $file): void
    {
        $path = $file->store('receipts/' . date('Ym'), 'public');
        ClaimAttachment::create([
            'claim_item_id' => $itemId,
            'claim_item_extra_id' => $extraId,
            'slot' => $slot,
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'image/jpeg',
            'file_size' => (int) $file->getSize(),
        ]);
    }

    private function generateClaimNumber(): string
    {
        $prefix = 'KLM-' . date('Ym') . '-';
        $last = Claim::where('claim_number', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('claim_number');
        $seq = 1;
        if ($last && preg_match('/-(\d+)$/', $last, $m)) {
            $seq = ((int) $m[1]) + 1;
        }
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
