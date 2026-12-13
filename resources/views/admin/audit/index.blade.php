@extends('layouts.app')

@section('title', 'Monitoring Aktivitas Sistem (Audit Log)')
@section('heading', 'Monitoring Aktivitas Sistem (Audit Log)')
@section('subheading', 'Riwayat login, pengajuan klaim, persetujuan atasan, verifikasi/ELA Finance, perubahan akun, dan konfigurasi')

@section('content')
<div class="space-y-5 animate-slide-in">
    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
        <form action="{{ route('admin.audit.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari aktor, target, tindakan, rincian..."
                   class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-[#151923] w-full sm:w-64">
            <select name="module" class="rounded-xl border border-slate-300 px-3 py-2 text-sm text-[#151923]">
                <option value="">Semua Modul Aktivitas</option>
                @foreach(\App\Models\UserAuditLog::MODULE_LABELS as $mKey => $mLabel)
                    <option value="{{ $mKey }}" {{ $moduleFilter === $mKey ? 'selected' : '' }}>{{ $mLabel }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#155EEF] text-white text-xs font-bold border-0 cursor-pointer">Filter</button>
            @if($search || $moduleFilter)
                <a href="{{ route('admin.audit.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 text-xs font-semibold text-slate-700 no-underline">Reset</a>
            @endif
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Aktor</th>
                        <th class="px-5 py-3">Modul</th>
                        <th class="px-5 py-3">Target / Referensi</th>
                        <th class="px-5 py-3">Tindakan</th>
                        <th class="px-5 py-3">Rincian</th>
                        <th class="px-5 py-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                            <td class="px-5 py-3.5">
                                <div class="font-semibold text-[#151923] text-xs">{{ $log->actor_name }}</div>
                                @if($log->actor_role)
                                    <div class="text-[11px] text-slate-500">{{ $log->actor_role }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#F4F6FA] text-[#123566] border border-slate-200">
                                    {{ $log->moduleLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 font-mono text-xs text-[#155EEF]">{{ $log->target_username }}</td>
                            <td class="px-5 py-3.5 font-bold text-xs text-[#151923]">{{ $log->action }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $log->detail }}</td>
                            <td class="px-5 py-3.5 text-[11px] font-mono text-slate-400">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-xs text-slate-500">Belum ada aktivitas yang tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-5 py-3.5 border-t border-slate-200">
            {{ $logs->links() }}
        </div>
    </div>
</div>
@endsection
