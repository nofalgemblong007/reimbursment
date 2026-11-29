<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Claim;
use App\Models\ClaimItem;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $statusStats = Claim::selectRaw('status, COUNT(*) as total_count, COALESCE(SUM(total_amount), 0) as total_sum')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $categoryStats = ClaimItem::selectRaw('category, COUNT(*) as item_count, COALESCE(SUM(amount), 0) as total_sum')
            ->groupBy('category')
            ->get()
            ->keyBy('category');

        $recentClaims = Claim::with(['user:id,name,nik,division_code', 'supervisor:id,name'])
            ->where('status', '!=', 'draft')
            ->latest('updated_at')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'statusStats' => $statusStats,
            'categoryStats' => $categoryStats,
            'recentClaims' => $recentClaims,
            'categories' => MasterDataService::categories(),
        ]);
    }

    public function categories(): View
    {
        return view('admin.categories', [
            'categories' => MasterDataService::categories(),
        ]);
    }

    public function updateCategories(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'categories' => ['required', 'array'],
            'categories.*.name' => ['required', 'string', 'max:80'],
            'categories.*.description' => ['nullable', 'string', 'max:250'],
            'categories.*.active' => ['nullable', 'boolean'],
        ]);

        foreach (['um', 'transport_pribadi', 'transport_umum', 'lembur', 'other'] as $code) {
            if (!isset($data['categories'][$code])) {
                continue;
            }
            $row = $data['categories'][$code];
            AppSetting::updateOrCreate(
                ['key' => "category.$code.name"],
                ['group' => 'categories', 'label' => "Nama Kategori $code", 'value' => trim($row['name']), 'type' => 'string']
            );
            AppSetting::updateOrCreate(
                ['key' => "category.$code.description"],
                ['group' => 'categories', 'label' => "Deskripsi Kategori $code", 'value' => trim((string) ($row['description'] ?? '')), 'type' => 'string']
            );
            AppSetting::updateOrCreate(
                ['key' => "category.$code.active"],
                ['group' => 'categories', 'label' => "Status Kategori $code", 'value' => !empty($row['active']) ? '1' : '0', 'type' => 'boolean']
            );
        }

        MasterDataService::clearCache();

        return back()->with('status', 'Master kategori berhasil diperbarui dan cache telah disegarkan.');
    }

    public function rates(): View
    {
        return view('admin.rates', [
            'rates' => MasterDataService::rates(),
        ]);
    }

    public function updateRates(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'um_jabodetabek' => ['required', 'integer', 'min:0'],
            'um_luar_kota' => ['required', 'integer', 'min:0'],
            'mobil_per_km' => ['required', 'integer', 'min:0'],
            'motor_per_km' => ['required', 'integer', 'min:0'],
        ]);

        $labels = [
            'um_jabodetabek' => 'Tarif UM Jabodetabek',
            'um_luar_kota' => 'Tarif UM Luar Kota',
            'mobil_per_km' => 'Tarif Transport Mobil / km',
            'motor_per_km' => 'Tarif Transport Motor / km',
        ];

        foreach ($data as $k => $v) {
            AppSetting::updateOrCreate(
                ['key' => "rate.$k"],
                ['group' => 'rates', 'label' => $labels[$k] ?? $k, 'value' => (string) $v, 'type' => 'integer']
            );
        }

        MasterDataService::clearCache();

        return back()->with('status', 'Master tarif reimbursement berhasil disimpan dan cache telah disegarkan.');
    }

    public function reports(Request $request): View
    {
        $status = $request->query('status');
        $division = trim((string) $request->query('division', ''));
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');
        $search = trim((string) $request->query('q', ''));

        $query = Claim::with(['user:id,name,nik,division_code', 'supervisor:id,name', 'approver:id,name', 'items:id,claim_id,category,amount'])
            ->where('status', '!=', 'draft')
            ->latest('updated_at');

        if ($status && array_key_exists($status, Claim::STATUS_LABELS)) {
            $query->where('status', $status);
        }
        if ($division !== '') {
            $query->where('division_code', strtoupper($division));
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
                    ->orWhere('title', 'like', "%$search%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$search%")->orWhere('nik', 'like', "%$search%"));
            });
        }

        $totalNominal = (clone $query)->sum('total_amount');
        $divisions = Claim::select('division_code')->distinct()->orderBy('division_code')->pluck('division_code');

        return view('admin.reports', [
            'claims' => $query->paginate(12)->withQueryString(),
            'totalNominal' => $totalNominal,
            'divisions' => $divisions,
            'statusFilter' => $status,
            'divisionFilter' => $division,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'search' => $search,
        ]);
    }

    public function settings(): View
    {
        return view('admin.settings', [
            'settings' => MasterDataService::settings(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'max_upload_mb' => ['required', 'integer', 'min:1', 'max:20'],
            'max_items_per_claim' => ['required', 'integer', 'min:1', 'max:50'],
            'require_receipt_note' => ['nullable', 'boolean'],
        ]);

        $map = [
            'company_name' => $data['company_name'],
            'max_upload_mb' => (string) $data['max_upload_mb'],
            'max_items_per_claim' => (string) $data['max_items_per_claim'],
            'require_receipt_note' => !empty($data['require_receipt_note']) ? '1' : '0',
        ];

        foreach ($map as $k => $v) {
            AppSetting::updateOrCreate(
                ['key' => "general.$k"],
                ['group' => 'general', 'label' => $k, 'value' => $v, 'type' => 'string']
            );
        }

        MasterDataService::clearCache();

        return back()->with('status', 'Pengaturan sistem berhasil diperbarui.');
    }
}
