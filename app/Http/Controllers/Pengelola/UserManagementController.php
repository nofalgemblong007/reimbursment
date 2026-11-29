<?php

namespace App\Http\Controllers\Pengelola;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Models\User;
use App\Models\UserAuditLog;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function dashboard(): View
    {
        $roleStats = User::selectRaw('role, COUNT(*) as total_count')
            ->groupBy('role')
            ->pluck('total_count', 'role');

        $activeCount = User::where('is_active', true)->count();
        $totalCount = User::count();

        $counts = [
            'total' => $totalCount,
            'active' => $activeCount,
            'inactive' => $totalCount - $activeCount,
            'karyawan' => (int) ($roleStats['karyawan'] ?? 0),
            'atasan' => (int) ($roleStats['atasan'] ?? 0),
            'finance' => (int) ($roleStats['finance'] ?? 0),
            'admin' => (int) ($roleStats['admin'] ?? 0),
            'pengelola' => (int) ($roleStats['pengelola'] ?? 0),
        ];

        return view('pengelola.dashboard', [
            'counts' => $counts,
            'recentLogs' => UserAuditLog::latest()->limit(10)->get(),
            'holidaysCount' => Holiday::count(),
        ]);
    }

    public function index(Request $request): View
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

        if (in_array($role, ['karyawan', 'atasan', 'finance', 'admin', 'pengelola'], true)) {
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

        return view('pengelola.users.index', [
            'users' => $query->paginate(8)->withQueryString(),
            'search' => $search,
            'roleFilter' => $role,
            'statusFilter' => $status,
            'divisionFilter' => $division,
            'divisions' => $divisions,
        ]);
    }

    public function create(): View
    {
        return view('pengelola.users.form', [
            'targetUser' => null,
            'supervisors' => User::where('role', 'atasan')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->saveUser($request, null);
    }

    public function edit(User $user): View
    {
        return view('pengelola.users.form', [
            'targetUser' => $user,
            'supervisors' => User::where('role', 'atasan')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        return $this->saveUser($request, $user);
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if ($actor->id === $user->id) {
            return back()->withErrors(['user' => 'Tidak dapat menonaktifkan akun Pengelola yang sedang digunakan.']);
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
        UserAuditLog::create([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'target_user_id' => $user->id,
            'target_username' => $user->username,
            'action' => $statusText,
            'detail' => "Status akun diubah menjadi " . ($user->is_active ? 'Aktif' : 'Nonaktif'),
        ]);

        return back()->with('status', "$statusText {$user->name} ({$user->username}) berhasil.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();

        if ($actor->id === $user->id) {
            return back()->withErrors(['user' => 'Tidak dapat menghapus akun Pengelola yang sedang digunakan.']);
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

        $user->is_active = false;
        $user->save();
        $user->delete();

        UserAuditLog::create([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'target_user_id' => $user->id,
            'target_username' => $targetUsername,
            'action' => 'Hapus Akun (Soft Delete)',
            'detail' => "Akun {$targetName} ({$targetUsername}, Role: {$targetRole}) dihapus dari akses login. Riwayat pengajuan & PDF tetap terjaga.",
        ]);

        return back()->with('status', "Akun {$targetName} ({$targetUsername}) berhasil dihapus. Riwayat pengajuan & PDF lama tetap aman.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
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

        $actor = $request->user();
        UserAuditLog::create([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'target_user_id' => $user->id,
            'target_username' => $user->username,
            'action' => 'Reset Password',
            'detail' => 'Password di-reset oleh Pengelola (nilai password tidak disimpan di log).',
        ]);

        return back()->with('status', "Password untuk akun {$user->name} ({$user->username}) berhasil di-reset.");
    }

    public function auditLogs(): View
    {
        return view('pengelola.audit.index', [
            'logs' => UserAuditLog::latest()->paginate(15),
        ]);
    }

    public function holidays(): View
    {
        return view('pengelola.holidays.index', [
            'holidays' => Holiday::orderBy('holiday_date')->get(),
        ]);
    }

    public function storeHoliday(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', 'unique:holidays,holiday_date'],
            'name' => ['required', 'string', 'max:150'],
        ], [
            'holiday_date.unique' => 'Tanggal tersebut sudah terdaftar di daftar hari libur nasional.',
        ]);

        $h = Holiday::create($validated);
        MasterDataService::clearCache();

        UserAuditLog::create([
            'actor_id' => $request->user()->id,
            'actor_name' => $request->user()->name,
            'target_user_id' => null,
            'target_username' => 'KALENDER-LIBUR',
            'action' => 'Tambah Hari Libur',
            'detail' => $h->holiday_date->format('Y-m-d') . ' · ' . $h->name,
        ]);

        return back()->with('status', 'Hari libur nasional berhasil ditambahkan.');
    }

    public function destroyHoliday(Request $request, Holiday $holiday): RedirectResponse
    {
        $info = $holiday->holiday_date->format('Y-m-d') . ' · ' . $holiday->name;
        $holiday->delete();
        MasterDataService::clearCache();

        UserAuditLog::create([
            'actor_id' => $request->user()->id,
            'actor_name' => $request->user()->name,
            'target_user_id' => null,
            'target_username' => 'KALENDER-LIBUR',
            'action' => 'Hapus Hari Libur',
            'detail' => $info,
        ]);

        return back()->with('status', 'Hari libur nasional berhasil dihapus.');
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
            'role' => ['required', 'in:karyawan,atasan,finance,admin,pengelola'],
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
        // - Finance / Admin / Pengelola: menggunakan kode default unit masing-masing
        if ($role === 'atasan') {
            $divisionCode = strtoupper(trim((string) ($validated['division_code'] ?? '')));
            $divisionName = trim((string) ($validated['division_name'] ?? '')) ?: ('Divisi ' . $divisionCode);
        } elseif ($role === 'karyawan' && $sup) {
            $divisionCode = $sup->division_code;
            $divisionName = $sup->division_name;
        } else {
            $defaultDiv = match ($role) {
                'finance' => ['FIN', 'Finance & Verifikasi'],
                'admin' => ['ADM', 'Admin Master Data'],
                'pengelola' => ['MGT', 'Pengelola Akun'],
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

        UserAuditLog::create([
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'target_user_id' => $user->id,
            'target_username' => $user->username,
            'action' => $existing ? 'Edit Akun' : 'Buat Akun Baru',
            'detail' => implode('; ', $changes) ?: 'Tidak ada perubahan field utama',
        ]);

        return redirect()->route('pengelola.users.index')
            ->with('status', ($existing ? 'Perubahan akun ' : 'Akun baru ') . $user->name . ' (' . $user->username . ') berhasil disimpan.');
    }
}
