@extends('layouts.app')

@section('title', 'Dashboard Pengelola Akun')
@section('heading', 'Dashboard Pengelola / Super Admin')
@section('subheading', 'Ringkasan akun pengguna, relasi kode divisi & atasan, serta riwayat perubahan akun')

@section('content')
<div class="space-y-6">
    <!-- Info Banner -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-blue-600">Portal Pengelola / Super Admin</div>
            <h2 class="text-xl font-extrabold text-slate-900 mt-0.5">Manajemen Akun, Divisi &amp; Struktur Pemeriksa</h2>
            <p class="text-xs text-slate-600 mt-1">
                Pengelola mengatur akun, NIK, role, kode divisi, dan hubungan karyawan dengan atasan — tanpa memiliki kewenangan ACC atau pencatatan pembayaran.
            </p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <a href="{{ route('pengelola.users.create') }}" class="px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-bold shadow-xs">
                + Tambah Akun Baru
            </a>
            <a href="{{ route('pengelola.users.index') }}" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs sm:text-sm font-semibold">
                Kelola Semua Pengguna
            </a>
        </div>
    </div>

    <!-- User Summary Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs">
            <div class="text-xs font-semibold text-slate-500">Total Akun</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $counts['total'] }}</div>
            <div class="text-[11px] text-emerald-600 mt-0.5">{{ $counts['active'] }} aktif · {{ $counts['inactive'] }} nonaktif</div>
        </div>
        <a href="{{ route('pengelola.users.index', ['role' => 'karyawan']) }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-blue-400 transition shadow-2xs">
            <div class="text-xs font-semibold text-blue-700">Karyawan</div>
            <div class="text-2xl font-extrabold text-blue-700 mt-1">{{ $counts['karyawan'] }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Pemohon klaim</div>
        </a>
        <a href="{{ route('pengelola.users.index', ['role' => 'atasan']) }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-blue-400 transition shadow-2xs">
            <div class="text-xs font-semibold text-emerald-700">Atasan</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $counts['atasan'] }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Pemeriksa &amp; ACC</div>
        </a>
        <a href="{{ route('pengelola.users.index', ['role' => 'admin']) }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-blue-400 transition shadow-2xs no-underline">
            <div class="text-xs font-semibold text-amber-700">Admin</div>
            <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ $counts['admin'] }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Pencatat pembayaran</div>
        </a>
        <a href="{{ route('pengelola.users.index', ['role' => 'pengelola']) }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-blue-400 transition shadow-2xs">
            <div class="text-xs font-semibold text-purple-700">Pengelola</div>
            <div class="text-2xl font-extrabold text-purple-700 mt-1">{{ $counts['pengelola'] }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Super Admin</div>
        </a>
        <a href="{{ route('pengelola.holidays.index') }}" class="bg-white rounded-2xl border border-slate-200 p-4 hover:border-blue-400 transition shadow-2xs">
            <div class="text-xs font-semibold text-slate-700">Hari Libur</div>
            <div class="text-2xl font-extrabold text-slate-900 mt-1">{{ $holidaysCount }}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Konfigurasi lembur</div>
        </a>
    </div>

    <!-- Recent Account Changes Log -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <div>
                <h3 class="font-bold text-slate-900">Riwayat Perubahan Akun Terbaru</h3>
                <p class="text-xs text-slate-500">Password tidak pernah disimpan atau ditampilkan di riwayat audit</p>
            </div>
            <a href="{{ route('pengelola.audit.index') }}" class="text-xs font-bold text-blue-600 hover:underline">Semua Audit Log &rarr;</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Pengelola</th>
                        <th class="px-5 py-3">Target Akun</th>
                        <th class="px-5 py-3">Aksi</th>
                        <th class="px-5 py-3">Rincian Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($recentLogs as $log)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3 font-semibold text-slate-900">{{ $log->actor_name }}</td>
                            <td class="px-5 py-3 font-mono text-xs text-blue-700">{{ $log->target_username }}</td>
                            <td class="px-5 py-3 font-bold text-slate-800">{{ $log->action }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600">{{ $log->detail }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
