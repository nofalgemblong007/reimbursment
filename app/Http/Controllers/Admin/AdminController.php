<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateApprovalPdfJob;
use App\Models\AppSetting;
use App\Models\Claim;
use App\Models\ClaimHistory;
use App\Models\ClaimItem;
use App\Models\Holiday;
use App\Models\User;
use App\Models\UserAuditLog;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

        $roleStats = User::selectRaw('role, COUNT(*) as total_count')
            ->groupBy('role')
            ->pluck('total_count', 'role');

        $activeUsers = User::where('is_active', true)->count();
        $totalUsers = User::count();

        $userCounts = [
            'total' => $totalUsers,
            'active' => $activeUsers,
            'inactive' => $totalUsers - $activeUsers,
            'karyawan' => (int) ($roleStats['karyawan'] ?? 0),
            'atasan' => (int) ($roleStats['atasan'] ?? 0),
            'finance' => (int) ($roleStats['finance'] ?? 0),
            'admin' => (int) ($roleStats['admin'] ?? 0),
        ];

        return view('admin.dashboard', [
            'statusStats' => $statusStats,
            'categoryStats' => $categoryStats,
            'recentClaims' => $recentClaims,
            'categories' => MasterDataService::categories(),
            'userCounts' => $userCounts,
            'holidaysCount' => Holiday::count(),
            'recentLogs' => UserAuditLog::latest()->limit(8)->get(),
        ]);
    }

    // =========================================================================
    // MASTER DATA: KATEGORI, TARIF, PENGATURAN, HARI LIBUR
    // =========================================================================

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

        UserAuditLog::record(
            'config',
            'Ubah Master Kategori',
            'MASTER-KATEGORI',
            'Admin memperbarui nama, deskripsi, atau status aktif kategori klaim.',
            $request->user()
        );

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

        UserAuditLog::record(
            'config',
            'Ubah Tarif Sistem',
            'MASTER-TARIF',
            sprintf(
                'UM Jabodetabek: Rp%s, UM Luar Kota: Rp%s, Mobil/km: Rp%s, Motor/km: Rp%s',
                number_format((int) $data['um_jabodetabek'], 0, ',', '.'),
                number_format((int) $data['um_luar_kota'], 0, ',', '.'),
                number_format((int) $data['mobil_per_km'], 0, ',', '.'),
                number_format((int) $data['motor_per_km'], 0, ',', '.')
            ),
            $request->user()
        );

        return back()->with('status', 'Master tarif reimbursement berhasil disimpan dan cache telah disegarkan.');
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

        UserAuditLog::record(
            'config',
            'Ubah Pengaturan Sistem',
            'PENGATURAN-SISTEM',
            "Perusahaan: {$map['company_name']}, Max Upload: {$map['max_upload_mb']} MB, Max Item: {$map['max_items_per_claim']}",
            $request->user()
        );

        return back()->with('status', 'Pengaturan sistem berhasil diperbarui.');
    }

    public function holidays(): View
    {
        return view('admin.holidays.index', [
            'holidays' => Holiday::orderBy('holiday_date')->get(),
        ]);
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date'],
            'name' => ['required', 'string', 'max:150'],
        ]);

        if (Holiday::whereDate('holiday_date', $validated['holiday_date'])->exists()) {
            throw ValidationException::withMessages([
                'holiday_date' => 'Tanggal tersebut sudah terdaftar di daftar hari libur nasional.',
            ]);
        }

        $h = Holiday::create($validated);
        MasterDataService::clearCache();

        UserAuditLog::record(
            'config',
            'Tambah Hari Libur',
            'KALENDER-LIBUR',
            $h->holiday_date->format('Y-m-d') . ' · ' . $h->name,
            $request->user()
        );

        return back()->with('status', 'Hari libur nasional berhasil ditambahkan.');
    }

    public function destroyHoliday(Request $request, Holiday $holiday): RedirectResponse
    {
        $info = $holiday->holiday_date->format('Y-m-d') . ' · ' . $holiday->name;
        $holiday->delete();
        MasterDataService::clearCache();

        UserAuditLog::record(
            'config',
            'Hapus Hari Libur',
            'KALENDER-LIBUR',
            $info,
            $request->user()
        );

        return back()->with('status', 'Hari libur nasional berhasil dihapus.');
    }

    // =========================================================================
    // PANTAU & PENYESUAIAN PENGAJUAN LINTAS DIVISI
    // =========================================================================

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

    public function showClaim(Claim $claim): View
    {
        $claim->load([
            'user',
            'supervisor',
            'approver',
            'verifier',
            'items.extras.attachments',
            'items.attachments',
            'histories',
        ]);

        return view('admin.claims.show', [
            'claim' => $claim,
            'supervisors' => User::where('role', 'atasan')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function updateClaim(Request $request, Claim $claim): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'status' => ['required', Rule::in(array_keys(Claim::STATUS_LABELS))],
            'supervisor_id' => ['nullable', 'exists:users,id'],
            'review_note' => ['nullable', 'string', 'max:1000'],
            'finance_note' => ['nullable', 'string', 'max:1000'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required', 'integer'],
            'items.*.amount' => ['required', 'numeric', 'min:0'],
        ]);

        $actor = $request->user();

        DB::transaction(function () use ($claim, $validated, $actor) {
            $locked = Claim::whereKey($claim->id)->with('items')->lockForUpdate()->firstOrFail();
            $oldStatus = $locked->status;
            $oldTotal = (float) $locked->total_amount;

            if (!empty($validated['items'])) {
                foreach ($validated['items'] as $itemInput) {
                    $item = $locked->items->firstWhere('id', (int) $itemInput['id']);
                    if ($item) {
                        $newAmount = round((float) $itemInput['amount'], 2);
                        $item->amount = $newAmount;
                        $item->base_amount = max(0, $newAmount - (float) $item->extras_amount);
                        $item->save();
                    }
                }
            }

            $recalculatedTotal = (float) $locked->items()->sum('amount');

            if (!empty($validated['supervisor_id'])) {
                $sup = User::find($validated['supervisor_id']);
                if ($sup && $sup->role === 'atasan') {
                    $locked->supervisor_id = $sup->id;
                    $locked->division_code = $sup->division_code;
                    $locked->division_name = $sup->division_name;
                }
            }

            $locked->title = trim($validated['title']);
            $locked->status = $validated['status'];
            $locked->review_note = $validated['review_note'] ?? $locked->review_note;
            $locked->finance_note = $validated['finance_note'] ?? $locked->finance_note;
            $locked->total_amount = $recalculatedTotal;
            $locked->save();

            ClaimHistory::create([
                'claim_id' => $locked->id,
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'actor_role' => $actor->roleLabel(),
                'from_status' => $oldStatus,
                'to_status' => $locked->status,
                'action' => 'Penyesuaian Data Klaim oleh Admin',
                'note' => sprintf(
                    'Status: %s → %s · Total: Rp%s → Rp%s',
                    $oldStatus,
                    $locked->status,
                    number_format($oldTotal, 0, ',', '.'),
                    number_format($recalculatedTotal, 0, ',', '.')
                ),
            ]);

            UserAuditLog::record(
                'claim',
                'Penyesuaian Klaim oleh Admin',
                $locked->claim_number,
                sprintf(
                    'Status: %s → %s · Total: Rp%s → Rp%s',
                    $oldStatus,
                    $locked->status,
                    number_format($oldTotal, 0, ',', '.'),
                    number_format($recalculatedTotal, 0, ',', '.')
                ),
                $actor,
                $locked->user_id
            );
        });

        $claim->refresh();
        if ($claim->isApproved()) {
            if (app()->runningUnitTests()) {
                GenerateApprovalPdfJob::dispatchSync($claim->id);
            } else {
                GenerateApprovalPdfJob::dispatchAfterResponse($claim->id);
            }
        }

        return redirect()->route('admin.claims.show', $claim)
            ->with('status', "Data pengajuan {$claim->claim_number} berhasil disesuaikan.");
    }

    // =========================================================================
    // MANAJEMEN AKUN PENGGUNA (CRUD & HAPUS PERMANEN)
    // =========================================================================

    public function users(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = $request->query('role');
        $status = $request->query('status');
        $division = trim((string) $request->query('division', ''));

        $query = User::with('supervisor')->orderBy('role')->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%$search%")
                    ->orWhere('username', 'like', "%$search%")
                    ->orWhere('nik', 'like', "%$search%")
                    ->orWhere('division_code', 'like', "%$search%");
            });
        }

        if (in_array($role, ['karyawan', 'atasan', 'finance', 'admin'], true)) {
            $query->where('role', $role);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($division !== '') {
            $query->where('division_code', strtoupper($division));
        }

        $divisions = User::select('division_code')->distinct()->orderBy('division_code')->pluck('division_code');

        return view('admin.users.index', [
            'users' => $query->paginate(10)->withQueryString(),
            'search' => $search,
            'roleFilter' => $role,
            'statusFilter' => $status,
            'divisionFilter' => $division,
            'divisions' => $divisions,
        ]);
    }

    public function createUser(): View
    {
        return view('admin.users.form', [
            'targetUser' => null,
            'supervisors' => User::where('role', 'atasan')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        return $this->saveUser($request, null);
    }

    public function editUser(User $user): View
    {
        return view('admin.users.form', [
            'targetUser' => $user,
            'supervisors' => User::where('role', 'atasan')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        return $this->saveUser($request, $user);
    }

    public function toggleActiveUser(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if ($actor->id === $user->id) {
            return back()->withErrors(['user' => 'Tidak dapat menonaktifkan akun Admin yang sedang digunakan.']);
        }

        if ($user->role === 'atasan' && $user->is_active) {
            $activeSubordinates = User::where('supervisor_id', $user->id)->where('is_active', true)->count();
            if ($activeSubordinates > 0) {
                return back()->withErrors([
                    'user' => "Atasan {$user->name} masih membawahi $activeSubordinates karyawan aktif. Pindahkan penugasan karyawan sebelum menonaktifkan akun ini.",
                ]);
            }
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $statusText = $user->is_active ? 'Mengaktifkan akun' : 'Menonaktifkan akun';
        UserAuditLog::record(
            'user',
            $statusText,
            $user->username,
            'Status akun diubah menjadi ' . ($user->is_active ? 'Aktif' : 'Nonaktif'),
            $actor,
            $user->id
        );

        return back()->with('status', "$statusText {$user->name} ({$user->username}) berhasil.");
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if ($actor->id === $user->id) {
            return back()->withErrors(['user' => 'Tidak dapat menghapus akun Admin yang sedang digunakan.']);
        }

        if ($user->role === 'atasan') {
            $subordinatesCount = User::where('supervisor_id', $user->id)->count();
            if ($subordinatesCount > 0) {
                return back()->withErrors([
                    'user' => "Atasan {$user->name} masih menaungi {$subordinatesCount} karyawan. Pindahkan penugasan karyawan ke Atasan lain terlebih dahulu sebelum menghapus akun ini.",
                ]);
            }
        }

        $targetName = $user->name;
        $targetUsername = $user->username;
        $targetRole = $user->roleLabel();

        if ($user->avatar_path && !str_starts_with($user->avatar_path, 'images/')) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        if ($user->signature_path && !str_starts_with($user->signature_path, 'images/')) {
            Storage::disk('public')->delete($user->signature_path);
        }

        // Permanent deletion as requested
        $user->forceDelete();

        UserAuditLog::record(
            'user',
            'Hapus Akun Permanen',
            $targetUsername,
            "Akun {$targetName} ({$targetUsername}, Role: {$targetRole}) dihapus permanen dari sistem.",
            $actor,
            null
        );

        return back()->with('status', "Akun {$targetName} ({$targetUsername}) berhasil dihapus permanen.");
    }

    public function resetPasswordUser(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'new_password.required' => 'Password baru wajib diisi.',
            'new_password.min' => 'Password baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        // Never store or expose the old or new password in audit logs
        $user->password = Hash::make($validated['new_password']);
        $user->save();

        UserAuditLog::record(
            'user',
            'Reset Password',
            $user->username,
            'Password di-reset oleh Admin (nilai password tidak disimpan di log).',
            $request->user(),
            $user->id
        );

        return back()->with('status', "Password untuk akun {$user->name} ({$user->username}) berhasil di-reset.");
    }

    // =========================================================================
    // MONITORING AKTIVITAS SISTEM (AUDIT LOG)
    // =========================================================================

    public function auditLogs(Request $request): View
    {
        $module = $request->query('module');
        $search = trim((string) $request->query('q', ''));

        $query = UserAuditLog::latest();

        if ($module && array_key_exists($module, UserAuditLog::MODULE_LABELS)) {
            $query->where('module', $module);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('actor_name', 'like', "%$search%")
                    ->orWhere('target_username', 'like', "%$search%")
                    ->orWhere('action', 'like', "%$search%")
                    ->orWhere('detail', 'like', "%$search%");
            });
        }

        return view('admin.audit.index', [
            'logs' => $query->paginate(20)->withQueryString(),
            'moduleFilter' => $module,
            'search' => $search,
        ]);
    }

    private function saveUser(Request $request, ?User $existing): RedirectResponse
    {
        $actor = $request->user();

        $rules = [
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($existing?->id),
            ],
            'nik' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('users', 'nik')->ignore($existing?->id),
            ],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', 'in:karyawan,atasan,finance,admin'],
            'division_code' => [Rule::requiredIf($request->input('role') === 'atasan'), 'nullable', 'string', 'max:30'],
            'division_name' => ['nullable', 'string', 'max:100'],
            'supervisor_id' => ['nullable', 'exists:users,id'],
            'is_active' => ['nullable', 'boolean'],
        ];

        if (!$existing) {
            $rules['password'] = ['required', 'string', 'min:8', 'confirmed'];
        }

        $validated = $request->validate($rules, [
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'username.regex' => 'Username hanya boleh berisi huruf, angka, titik, garis bawah, atau strip.',
            'nik.unique' => 'NIK sudah digunakan oleh akun lain.',
            'division_code.required' => 'Kode Divisi wajib diisi untuk role Atasan Pemeriksa.',
        ]);

        $role = $validated['role'];
        $nik = trim((string) ($validated['nik'] ?? ''));

        if ($role === 'karyawan' && $nik === '') {
            throw ValidationException::withMessages([
                'nik' => 'NIK karyawan wajib diisi untuk akun dengan role Karyawan.',
            ]);
        }

        $supervisorId = $role === 'karyawan' ? ($validated['supervisor_id'] ?? null) : null;
        if ($role === 'karyawan' && !$supervisorId) {
            throw ValidationException::withMessages([
                'supervisor_id' => 'Pilih Atasan pemeriksa untuk akun Karyawan.',
            ]);
        }

        $sup = null;
        if ($supervisorId) {
            $sup = User::find($supervisorId);
            if (!$sup || $sup->role !== 'atasan' || !$sup->is_active) {
                throw ValidationException::withMessages([
                    'supervisor_id' => 'Atasan harus berupa akun aktif dengan role Atasan.',
                ]);
            }
        }

        // Aturan Kode Divisi:
        // - Atasan: menggunakan Kode Divisi yang diinput
        // - Karyawan: otomatis mengikuti Kode Divisi Atasan Pemeriksa yang ditugaskan
        // - Finance / Admin: menggunakan kode default unit masing-masing
        if ($role === 'atasan') {
            $divisionCode = strtoupper(trim((string) ($validated['division_code'] ?? '')));
            $divisionName = trim((string) ($validated['division_name'] ?? '')) ?: ('Divisi ' . $divisionCode);
        } elseif ($role === 'karyawan' && $sup) {
            $divisionCode = $sup->division_code;
            $divisionName = $sup->division_name;
        } else {
            $defaultDiv = match ($role) {
                'finance' => ['FIN', 'Finance & Verifikasi'],
                'admin' => ['ADM', 'Admin & Manajemen Sistem'],
                default => ['OPS', 'Operasional'],
            };
            $divisionCode = $existing && $existing->role === $role && $existing->division_code
                ? $existing->division_code
                : $defaultDiv[0];
            $divisionName = $existing && $existing->role === $role && $existing->division_name
                ? $existing->division_name
                : $defaultDiv[1];
        }

        $isActive = $request->boolean('is_active', true);

        if ($existing && $existing->id === $actor->id && ($role !== $existing->role || !$isActive)) {
            throw ValidationException::withMessages([
                'role' => 'Tidak dapat mengubah role atau menonaktifkan akun sendiri.',
            ]);
        }

        if ($existing && $existing->role === 'atasan' && ($role !== 'atasan' || !$isActive)) {
            $subCount = User::where('supervisor_id', $existing->id)->where('is_active', true)->count();
            if ($subCount > 0) {
                throw ValidationException::withMessages([
                    'role' => 'Pindahkan penugasan karyawan terlebih dahulu sebelum mengubah role atau menonaktifkan Atasan ini.',
                ]);
            }
        }

        $user = $existing ?? new User();
        $oldSnapshot = $existing ? $existing->only(['username', 'nik', 'name', 'role', 'division_code', 'division_name', 'supervisor_id', 'is_active']) : [];

        $user->username = strtolower(trim($validated['username']));
        $user->nik = $nik !== '' ? strtoupper($nik) : null;
        $user->name = trim($validated['name']);
        $user->email = $validated['email'] ?? null;
        $user->phone = $validated['phone'] ?? null;
        $user->role = $role;
        $user->division_code = $divisionCode;
        $user->division_name = $divisionName;
        $user->supervisor_id = $supervisorId;
        $user->is_active = $isActive;

        if ($role === 'admin') {
            $user->permissions = [
                'manage_accounts',
                'manage_categories',
                'manage_rates',
                'view_reports',
                'manage_settings',
                'manage_holidays',
                'view_audit_logs',
                'manage_claims',
            ];
        } else {
            $user->permissions = [];
        }

        if (!$existing) {
            $user->password = Hash::make($validated['password']);
            if ($role === 'atasan') {
                $user->signature_path = 'images/demo/ttd-budi.png';
            }
        }

        $user->save();

        // Sync subordinates' division_code & division_name when an Atasan's division is updated
        if ($role === 'atasan') {
            User::where('supervisor_id', $user->id)
                ->where('role', 'karyawan')
                ->update([
                    'division_code' => $divisionCode,
                    'division_name' => $divisionName,
                ]);
        }

        // Record safe diff without password
        $changes = [];
        if ($existing) {
            foreach (['username', 'nik', 'name', 'role', 'division_code', 'division_name', 'supervisor_id', 'is_active'] as $field) {
                $before = $oldSnapshot[$field] ?? null;
                $after = $user->{$field};
                if ((string) $before !== (string) $after) {
                    $changes[] = "$field: " . ($before ?? '-') . ' → ' . ($after ?? '-');
                }
            }
        } else {
            $changes[] = "Role: {$user->role}, Divisi: {$user->division_code}, NIK: " . ($user->nik ?? '-');
        }

        UserAuditLog::record(
            'user',
            $existing ? 'Edit Akun' : 'Buat Akun Baru',
            $user->username,
            implode('; ', $changes) ?: 'Tidak ada perubahan field utama',
            $actor,
            $user->id
        );

        return redirect()->route('admin.users.index')
            ->with('status', ($existing ? 'Perubahan akun ' : 'Akun baru ') . $user->name . ' (' . $user->username . ') berhasil disimpan.');
    }
}
