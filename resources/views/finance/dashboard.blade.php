@extends('layouts.app')

@section('title', 'Portal Finance — Pemeriksaan & ELA')
@section('heading', 'Dashboard Verifikasi Finance')
@section('subheading', 'Antrean verifikasi bukti transaksi pengajuan yang telah di-ACC Atasan beserta analisis ELA')

@section('content')
<div class="space-y-6 animate-slide-in">
    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('finance.claims.index', ['status' => 'approved_atasan']) }}"
           class="bg-white rounded-2xl border border-blue-200 p-5 hover:border-[#155EEF] transition-ui shadow-xs no-underline">
            <div class="text-xs font-bold uppercase tracking-wider text-[#155EEF]">Antrean Verifikasi</div>
            <div class="text-2xl font-extrabold text-[#151923] mt-1">{{ $counts['approved_atasan'] }} Pengajuan</div>
            <div class="text-xs text-slate-500 mt-0.5">Menunggu pemeriksaan bukti &amp; ELA</div>
        </a>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Nominal Antrean</div>
            <div class="text-2xl font-extrabold text-[#123566] mt-1">Rp{{ number_format($counts['nominal_antrean'], 0, ',', '.') }}</div>
            <div class="text-xs text-slate-500 mt-0.5">Terkunci sesuai ACC Atasan</div>
        </div>

        <a href="{{ route('finance.history.index', ['status' => 'verified_finance']) }}"
           class="bg-white rounded-2xl border border-emerald-200 p-5 hover:border-emerald-500 transition-ui shadow-xs no-underline">
            <div class="text-xs font-bold uppercase tracking-wider text-emerald-700">Terverifikasi Finance</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $counts['verified_finance'] }} Pengajuan</div>
            <div class="text-xs text-slate-500 mt-0.5">Selesai diverifikasi</div>
        </a>

        <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Nominal Terverifikasi</div>
            <div class="text-2xl font-extrabold text-[#155EEF] mt-1">Rp{{ number_format($counts['nominal_verified'], 0, ',', '.') }}</div>
            <div class="text-xs text-slate-500 mt-0.5">Dokumen final siap arsip</div>
        </div>
    </div>

    <!-- Verification Queue -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-bold text-[#151923] text-base m-0">Antrean Verifikasi Finance (Sudah ACC Atasan)</h3>
                <p class="text-xs text-slate-500 mt-0.5 mb-0">Gunakan fitur Analisis ELA pada detail pengajuan untuk memeriksa indikasi manipulasi foto bon.</p>
            </div>
            <a href="{{ route('finance.claims.index') }}" class="text-xs font-bold text-[#155EEF] hover:underline">Lihat Semua &rarr;</a>
        </div>

        @if($queueClaims->isEmpty())
            <div class="p-8 text-center text-sm text-slate-500">
                Belum ada pengajuan yang menunggu verifikasi Finance.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">No. Pengajuan</th>
                            <th class="px-5 py-3">Karyawan &amp; Divisi</th>
                            <th class="px-5 py-3">Judul</th>
                            <th class="px-5 py-3">ACC Atasan</th>
                            <th class="px-5 py-3">Total ACC</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($queueClaims as $claim)
                            <tr class="hover:bg-slate-50/80 transition-ui">
                                <td class="px-5 py-3.5 font-bold whitespace-nowrap text-[#123566]">{{ $claim->claim_number }}</td>
                                <td class="px-5 py-3.5">
                                    <div class="font-semibold text-[#151923]">{{ $claim->employee_name_snapshot ?: $claim->user?->name }}</div>
                                    <div class="text-xs text-slate-500">NIK {{ $claim->employee_nik_snapshot ?: $claim->user?->nik }} · {{ $claim->division_code }}</div>
                                </td>
                                <td class="px-5 py-3.5 text-[#151923]">{{ $claim->title }}</td>
                                <td class="px-5 py-3.5 text-xs">
                                    <div class="font-semibold text-slate-800">{{ $claim->approver_name_snapshot ?: $claim->approver?->name }}</div>
                                    <div class="text-slate-500">{{ $claim->approved_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td class="px-5 py-3.5 font-extrabold text-[#155EEF] whitespace-nowrap">
                                    Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <a href="{{ route('finance.claims.show', $claim) }}"
                                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold no-underline transition-ui">
                                        <i class="bi bi-shield-check"></i>
                                        <span>Periksa &amp; ELA</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <!-- Recent Verified -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-[#151923] text-base m-0">Riwayat Verifikasi Terakhir</h3>
            <a href="{{ route('finance.history.index') }}" class="text-xs font-bold text-[#155EEF] hover:underline">Semua Riwayat &rarr;</a>
        </div>

        @if($recentVerified->isEmpty())
            <div class="p-8 text-center text-xs text-slate-500">Belum ada riwayat verifikasi Finance.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">No. Pengajuan</th>
                            <th class="px-5 py-3">Karyawan</th>
                            <th class="px-5 py-3">Pemeriksa Finance</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Nominal</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($recentVerified as $claim)
                            <tr class="hover:bg-slate-50/80 transition-ui">
                                <td class="px-5 py-3 font-bold text-[#123566]">{{ $claim->claim_number }}</td>
                                <td class="px-5 py-3">{{ $claim->employee_name_snapshot ?: $claim->user?->name }} ({{ $claim->division_code }})</td>
                                <td class="px-5 py-3 text-xs">
                                    <div class="font-semibold">{{ $claim->verifier_name_snapshot ?: '-' }}</div>
                                    <div class="text-slate-500">{{ $claim->verified_at?->format('d/m/Y H:i') }}</div>
                                </td>
                                <td class="px-5 py-3">@include('partials.status-badge', ['status' => $claim->status])</td>
                                <td class="px-5 py-3 font-bold text-[#151923]">Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-1.5">
                                    @php
                                        $storyPayload = $claim->histories->map(fn ($h) => [
                                            'action' => $h->action,
                                            'actor' => $h->actor_name,
                                            'role' => $h->actor_role,
                                            'note' => $h->note,
                                            'time' => $h->created_at?->format('d/m/Y H:i') ?? '-',
                                        ])->values();
                                    @endphp
                                    <button type="button"
                                            onclick='openClaimStoryModal(@json($claim->claim_number), @json($claim->title), @json($storyPayload), @json(route("finance.claims.show", $claim)))'
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-xs font-bold text-[#155EEF] border border-blue-200 cursor-pointer transition-ui">
                                        <i class="bi bi-clock-history"></i>
                                        <span>Story</span>
                                    </button>
                                    <a href="{{ route('finance.claims.show', $claim) }}"
                                       class="inline-block px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-[#151923] no-underline">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<!-- Story / Riwayat Pengajuan Modal (Bootstrap 5) -->
<div class="modal fade" id="claimStoryModal" tabindex="-1" aria-labelledby="claimStoryModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-2xl border-0 shadow-xl overflow-hidden">
            <div class="modal-header bg-[#123566] text-white px-5 py-3.5 border-0">
                <div>
                    <h5 class="modal-title text-sm font-extrabold m-0" id="claimStoryModalTitle">Story Pengajuan</h5>
                    <div class="text-[11px] text-blue-200 mt-0.5" id="claimStoryModalSub">-</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body bg-white p-5">
                <div id="claimStoryTimeline" class="space-y-3"></div>
            </div>
            <div class="modal-footer bg-[#F4F6FA] border-t border-slate-200 px-5 py-3 flex justify-between">
                <a id="claimStoryDetailLink" href="#" class="px-4 py-2 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold no-underline">
                    Buka Detail Lengkap &rarr;
                </a>
                <button type="button" class="px-4 py-2 rounded-xl bg-white border border-slate-300 text-xs font-bold text-[#151923] cursor-pointer" data-bs-dismiss="modal">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.openClaimStoryModal = function(claimNumber, title, histories, detailUrl) {
        const titleEl = document.getElementById('claimStoryModalTitle');
        const subEl = document.getElementById('claimStoryModalSub');
        const timelineEl = document.getElementById('claimStoryTimeline');
        const linkEl = document.getElementById('claimStoryDetailLink');
        const modalEl = document.getElementById('claimStoryModal');
        if (!timelineEl || !modalEl || !window.bootstrap) return;

        titleEl.textContent = 'Story Pengajuan · ' + claimNumber;
        subEl.textContent = title || '';
        linkEl.href = detailUrl || '#';

        timelineEl.innerHTML = '';
        if (!Array.isArray(histories) || histories.length === 0) {
            timelineEl.innerHTML = '<div class="text-xs text-slate-500 text-center py-6">Belum ada catatan riwayat pada pengajuan ini.</div>';
        } else {
            histories.forEach(item => {
                const row = document.createElement('div');
                row.className = 'flex items-start gap-3 text-xs border-l-2 border-[#155EEF] pl-3.5 py-1';

                const body = document.createElement('div');
                body.className = 'flex-1';

                const head = document.createElement('div');
                head.className = 'font-bold text-[#151923]';
                head.textContent = item.action + ' ';

                const actor = document.createElement('span');
                actor.className = 'font-normal text-slate-500';
                actor.textContent = 'oleh ' + item.actor + (item.role ? ' (' + item.role + ')' : '');
                head.appendChild(actor);
                body.appendChild(head);

                if (item.note) {
                    const note = document.createElement('div');
                    note.className = 'text-slate-600 mt-0.5';
                    note.textContent = item.note;
                    body.appendChild(note);
                }

                const time = document.createElement('div');
                time.className = 'text-[11px] text-slate-400 whitespace-nowrap';
                time.textContent = item.time || '-';

                row.appendChild(body);
                row.appendChild(time);
                timelineEl.appendChild(row);
            });
        }

        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    };
</script>
@endpush
