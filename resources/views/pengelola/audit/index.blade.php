@extends('layouts.app')

@section('title', 'Riwayat Perubahan Akun')
@section('heading', 'Riwayat Perubahan Akun (Audit Log)')
@section('subheading', 'Catatan pembuatan akun, perubahan divisi/role, aktivasi, dan reset password oleh Pengelola')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600 border-b border-slate-200">
                <tr>
                    <th class="px-5 py-3">Waktu</th>
                    <th class="px-5 py-3">Pengelola</th>
                    <th class="px-5 py-3">Target Akun</th>
                    <th class="px-5 py-3">Tindakan</th>
                    <th class="px-5 py-3">Rincian</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d/m/Y H:i:s') }}</td>
                        <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $log->actor_name }}</td>
                        <td class="px-5 py-3.5 font-mono text-xs text-blue-700">{{ $log->target_username }}</td>
                        <td class="px-5 py-3.5 font-bold text-slate-800">{{ $log->action }}</td>
                        <td class="px-5 py-3.5 text-xs text-slate-600">{{ $log->detail }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="p-8 text-center text-xs text-slate-500">Belum ada riwayat perubahan akun.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-5 py-3.5 border-t border-slate-200">
        {{ $logs->links() }}
    </div>
</div>
@endsection
