<div class="space-y-6">
    <!-- Header Info Card -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-[#155EEF]">{{ $claim->claim_number }}</span>
                    @include('partials.status-badge', ['status' => $claim->status])
                    @if($claim->revision_number > 0)
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 border border-slate-300 text-xs font-bold text-slate-700">
                            Revisi #{{ $claim->revision_number }}
                        </span>
                    @endif
                </div>
                <h2 class="text-xl font-extrabold text-[#151923] mt-1">{{ $claim->title }}</h2>
                <div class="text-xs sm:text-sm text-slate-600 mt-1 flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span>Pemohon: <strong>{{ $claim->employee_name_snapshot ?: $claim->user->name }}</strong> (NIK: {{ $claim->employee_nik_snapshot ?: ($claim->user->nik ?? '-') }})</span>
                    <span>·</span>
                    <span>Divisi: <strong>{{ $claim->division_code }} ({{ $claim->division_name }})</strong></span>
                    <span>·</span>
                    <span>Atasan Pemeriksa: <strong>{{ $claim->supervisor?->name ?? '-' }}</strong></span>
                </div>
                @if($claim->no_receipt_reason)
                    <div class="mt-2.5 inline-flex items-start gap-2 rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-900">
                        <i class="bi bi-info-circle-fill text-amber-600 mt-0.5"></i>
                        <span><strong>Alasan Tanpa Bon:</strong> {{ $claim->no_receipt_reason }}</span>
                    </div>
                @endif
            </div>

            <div class="text-left sm:text-right">
                <div class="text-xs font-semibold text-slate-500">Total Pengajuan</div>
                <div class="text-2xl font-extrabold text-[#155EEF]">Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}</div>
                <div class="text-[11px] text-slate-400">{{ $claim->items->count() }} rincian pengeluaran</div>
            </div>
        </div>

        @if(in_array($claim->status, ['revision_requested', 'rejected']) && $claim->review_note)
            <div class="mt-4 p-4 rounded-xl {{ $claim->status === 'revision_requested' ? 'bg-amber-50 border border-amber-300 text-amber-950' : 'bg-red-50 border border-red-300 text-red-950' }}">
                <div class="text-xs font-extrabold uppercase tracking-wider">
                    {{ $claim->status === 'revision_requested' ? 'Catatan Permintaan Revisi dari Atasan' : 'Alasan Penolakan dari Atasan' }}
                </div>
                <p class="text-sm font-medium mt-1 mb-0">{{ $claim->review_note }}</p>
            </div>
        @endif

        @if($claim->isApproved())
            <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-slate-600 space-y-1">
                    <div>
                        Disetujui oleh <strong>{{ $claim->approver_name_snapshot ?: $claim->approver?->name }}</strong>
                        pada {{ $claim->approved_at?->format('d/m/Y H:i') }}
                    </div>
                    <div class="flex items-center gap-2">
                        <span>Status Dokumen PDF:</span>
                        @if($claim->isPdfReady())
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold text-[11px]">Siap Diunduh (Ready)</span>
                        @elseif($claim->isPdfFailed())
                            <span class="px-2 py-0.5 rounded-full bg-red-50 border border-red-200 text-red-700 font-bold text-[11px]">Gagal Dibuat (Failed)</span>
                        @else
                            <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 font-bold text-[11px]">Sedang Diproses (Pending)</span>
                        @endif
                    </div>
                    @if($claim->isPdfFailed() && $claim->pdf_error)
                        <div class="text-[11px] text-red-600">{{ $claim->pdf_error }}</div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if($claim->isPdfReady())
                        <a href="{{ route('documents.download', $claim) }}"
                           class="px-4 py-2 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold shadow-xs no-underline inline-flex items-center gap-1.5">
                            <i class="bi bi-file-earmark-pdf"></i>
                            <span>Unduh PDF Persetujuan (1 Hal A4)</span>
                        </a>
                    @else
                        <form action="{{ route('documents.retry-pdf', $claim) }}" method="POST" class="m-0">
                            @csrf
                            <button type="submit"
                                    class="px-4 py-2 rounded-xl {{ $claim->isPdfFailed() ? 'bg-red-600 hover:bg-red-700' : 'bg-amber-500 hover:bg-amber-600' }} text-white text-xs font-bold shadow-xs cursor-pointer border-0 inline-flex items-center gap-1.5">
                                <i class="bi bi-arrow-clockwise"></i>
                                <span>{{ $claim->isPdfFailed() ? 'Coba Lagi Buat PDF' : 'Buat PDF Sekarang' }}</span>
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('documents.print', $claim) }}" target="_blank"
                       class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-[#151923] text-xs font-semibold no-underline inline-flex items-center gap-1.5">
                        <i class="bi bi-printer"></i>
                        <span>Pratinjau Cetak</span>
                    </a>
                </div>
            </div>
        @endif
    </div>

    <!-- Items Grouped by Category -->
    @foreach($claim->groupedItemsByCategory() as $catCode => $group)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-[#F4F6FA] border-b border-slate-200 flex items-center justify-between">
                <div class="font-extrabold text-sm text-[#151923]">
                    Kategori: {{ $group['label'] }}
                    <span class="ml-2 text-xs font-normal text-slate-500">({{ count($group['items']) }} rincian)</span>
                </div>
                <div class="text-sm font-extrabold text-[#155EEF]">
                    Subtotal: Rp{{ number_format($group['subtotal'], 0, ',', '.') }}
                </div>
            </div>

            <div class="divide-y divide-slate-100">
                @foreach($group['items'] as $item)
                    <div class="p-5 space-y-3">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <div class="text-xs font-semibold text-[#155EEF]">
                                    {{ $item->expense_date->format('d/m/Y') }} ({{ $item->day_name }})
                                </div>
                                <div class="font-bold text-[#151923] text-sm sm:text-base">{{ $item->title }}</div>
                                @if($item->description)
                                    <div class="text-xs text-slate-600 mt-0.5">{{ $item->description }}</div>
                                @endif

                                @if($item->category === 'um')
                                    <div class="text-xs text-slate-500 mt-1">
                                        Jenis: <strong>{{ strtoupper($item->um_zone ?? '-') }}</strong>
                                        @if($item->customer_name) · Customer: <strong>{{ $item->customer_name }}</strong> @endif
                                        @if($item->destination_city) · Kota: <strong>{{ $item->destination_city }}</strong> @endif
                                        @if($item->custom_amount_reason) · Alasan: <strong>{{ $item->custom_amount_reason }}</strong> @endif
                                    </div>
                                @elseif($item->category === 'transport_pribadi')
                                    <div class="text-xs text-slate-500 mt-1">
                                        Kendaraan: <strong>{{ ucfirst($item->vehicle_type ?? '-') }}</strong> ·
                                        Rute: <strong>{{ $item->origin }} &rarr; {{ $item->destination }}</strong> ·
                                        Jarak: <strong>{{ number_format((float) $item->distance_km, 2, ',', '.') }} km</strong>
                                        @if($item->toll_amount > 0) · Tol: <strong>Rp{{ number_format((float) $item->toll_amount, 0, ',', '.') }}</strong> @endif
                                    </div>
                                @elseif($item->category === 'lembur' && $item->overtime_basis)
                                    <div class="text-xs text-slate-500 mt-1">
                                        Keterangan Hari: <strong>{{ $item->overtime_basis }}</strong>
                                    </div>
                                @endif
                            </div>

                            <div class="text-right font-extrabold text-[#151923]">
                                Rp{{ number_format((float) $item->amount, 0, ',', '.') }}
                            </div>
                        </div>

                        @if($item->extras->isNotEmpty())
                            <div class="rounded-xl bg-[#F4F6FA] border border-slate-200 p-3.5 space-y-2">
                                <div class="text-xs font-bold text-slate-700">Rincian Biaya Tambahan:</div>
                                @foreach($item->extras as $extra)
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs border-t border-slate-200/70 pt-2 first:border-0 first:pt-0">
                                        <div>
                                            <span class="font-semibold text-[#151923]">{{ $extra->description }}</span>
                                            <span class="text-slate-600">· Rp{{ number_format((float) $extra->amount, 0, ',', '.') }}</span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            @foreach($extra->attachments as $att)
                                                <button type="button" onclick="openPhotoLightbox('{{ route('attachments.view', $att) }}', '{{ e('Foto Bon: ' . $extra->description) }}')"
                                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-300 hover:border-[#155EEF] text-xs font-semibold text-[#155EEF] cursor-pointer">
                                                    <img src="{{ route('attachments.view', $att) }}" alt="Bon" loading="lazy" class="w-5 h-5 rounded object-cover">
                                                    <span>Lihat Foto Bon</span>
                                                </button>
                                                @if(auth()->user()?->role === 'finance')
                                                    <button type="button"
                                                            onclick="runElaAnalysis({{ $att->id }}, '{{ route('finance.ela.analyze', $att) }}', '{{ e($extra->description . ' (' . $att->original_name . ')') }}', this)"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#123566] hover:bg-[#155EEF] text-white text-xs font-bold border-0 cursor-pointer transition-ui">
                                                        <i class="bi bi-search"></i>
                                                        <span>Analisis ELA</span>
                                                    </button>
                                                @endif
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @php
                            $directAttachments = $item->attachments->whereNull('claim_item_extra_id');
                        @endphp
                        @if($directAttachments->isNotEmpty())
                            <div class="flex flex-wrap gap-2.5 pt-1">
                                @foreach($directAttachments as $att)
                                    <div class="inline-flex items-center gap-2.5 p-2 pr-3 rounded-xl bg-[#F4F6FA] border border-slate-200">
                                        <img src="{{ route('attachments.view', $att) }}" alt="{{ $att->original_name }}" loading="lazy"
                                             onclick="openPhotoLightbox('{{ route('attachments.view', $att) }}', '{{ e($att->slotLabel() . ' — ' . $item->title) }}')"
                                             class="w-14 h-14 rounded-lg object-cover border border-slate-300 cursor-pointer">
                                        <div class="text-xs">
                                            <div class="font-bold text-[#151923]">{{ $att->slotLabel() }}</div>
                                            <div class="text-[11px] text-slate-500 truncate max-w-[160px]">{{ $att->original_name }}</div>
                                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                                <button type="button"
                                                        onclick="openPhotoLightbox('{{ route('attachments.view', $att) }}', '{{ e($att->slotLabel() . ' — ' . $item->title) }}')"
                                                        class="text-[11px] font-bold text-[#155EEF] hover:underline cursor-pointer bg-transparent border-0 p-0">
                                                    Perbesar Bukti
                                                </button>
                                                @if(auth()->user()?->role === 'finance')
                                                    <button type="button"
                                                            onclick="runElaAnalysis({{ $att->id }}, '{{ route('finance.ela.analyze', $att) }}', '{{ e($att->slotLabel() . ' — ' . $att->original_name) }}', this)"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#123566] hover:bg-[#155EEF] text-white text-[11px] font-bold border-0 cursor-pointer transition-ui">
                                                        <i class="bi bi-search"></i>
                                                        <span>Analisis ELA</span>
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach

    <!-- Status Audit History -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs">
        <h3 class="font-bold text-sm text-[#151923] mb-3">Riwayat Perubahan Status</h3>
        <div class="space-y-3">
            @foreach($claim->histories as $hist)
                <div class="flex items-start gap-3 text-xs border-l-2 border-[#155EEF] pl-3.5 py-0.5">
                    <div class="flex-1">
                        <div class="font-bold text-[#151923]">
                            {{ $hist->action }}
                            <span class="font-normal text-slate-500">oleh {{ $hist->actor_name }} ({{ $hist->actor_role }})</span>
                        </div>
                        @if($hist->note)
                            <div class="text-slate-600 mt-0.5">{{ $hist->note }}</div>
                        @endif
                    </div>
                    <div class="text-[11px] text-slate-400 whitespace-nowrap">
                        {{ $hist->created_at?->format('d/m/Y H:i') }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Bootstrap 5 Lightbox Modal (Zoom In/Out, Rotate 90°, Reset, Navigasi Antar-Bon) -->
<div class="modal fade" id="photoLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content rounded-2xl overflow-hidden border-0 shadow-xl">
            <div class="modal-header border-b border-slate-200 px-4 sm:px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-0">
                    <h5 class="modal-title text-sm font-extrabold text-[#151923] truncate m-0" id="photoLightboxTitle">Pratinjau Bukti</h5>
                    <div class="text-[11px] text-slate-500" id="photoLightboxCounter"></div>
                </div>
                <div class="flex items-center gap-1.5 flex-wrap">
                    <button type="button" onclick="lightboxPrev()" id="lbPrevBtn" title="Bon Sebelumnya"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-[#151923] border-0 cursor-pointer disabled:opacity-40">
                        <i class="bi bi-chevron-left"></i>
                    </button>
                    <button type="button" onclick="lightboxNext()" id="lbNextBtn" title="Bon Berikutnya"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-[#151923] border-0 cursor-pointer disabled:opacity-40">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                    <span class="mx-1 text-slate-300">|</span>
                    <button type="button" onclick="lightboxZoom(-0.25)" title="Zoom Out"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-[#151923] border-0 cursor-pointer">
                        <i class="bi bi-zoom-out"></i>
                    </button>
                    <span id="lbZoomLabel" class="text-[11px] font-bold text-slate-600 min-w-[42px] text-center">100%</span>
                    <button type="button" onclick="lightboxZoom(0.25)" title="Zoom In"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-[#151923] border-0 cursor-pointer">
                        <i class="bi bi-zoom-in"></i>
                    </button>
                    <button type="button" onclick="lightboxRotate()" title="Putar 90°"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-bold text-[#151923] border-0 cursor-pointer inline-flex items-center gap-1">
                        <i class="bi bi-arrow-clockwise"></i> 90°
                    </button>
                    <button type="button" onclick="lightboxReset()" title="Reset Tampilan"
                            class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 border-0 cursor-pointer">
                        Reset
                    </button>
                    <button type="button" class="btn-close ms-2" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
            </div>
            <div class="modal-body bg-slate-900 p-4 text-center overflow-auto" style="max-height: 78vh; min-height: 360px;">
                <div class="flex items-center justify-center min-h-[320px]">
                    <img id="photoLightboxImg" src="" alt="Bukti" class="max-h-[70vh] w-auto mx-auto rounded-lg object-contain transition-transform duration-150">
                </div>
            </div>
        </div>
    </div>
</div>

@php
    $lightboxItems = [];
    foreach ($claim->items as $it) {
        foreach ($it->attachments as $att) {
            $lightboxItems[] = [
                'url' => route('attachments.view', $att),
                'title' => $att->slotLabel() . ' — ' . $it->title . ' (' . $att->original_name . ')',
            ];
        }
    }
@endphp

@push('scripts')
<script>
    const __lightboxGallery = @json($lightboxItems);
    let __lbIndex = -1;
    let __lbZoom = 1;
    let __lbRot = 0;

    function applyLightboxTransform() {
        const img = document.getElementById('photoLightboxImg');
        const zoomLbl = document.getElementById('lbZoomLabel');
        if (img) {
            img.style.transform = `scale(${__lbZoom}) rotate(${__lbRot}deg)`;
        }
        if (zoomLbl) {
            zoomLbl.textContent = Math.round(__lbZoom * 100) + '%';
        }
    }

    function updateLightboxNav() {
        const prevBtn = document.getElementById('lbPrevBtn');
        const nextBtn = document.getElementById('lbNextBtn');
        const counter = document.getElementById('photoLightboxCounter');
        const hasGallery = __lightboxGallery.length > 0 && __lbIndex >= 0;
        if (prevBtn) prevBtn.disabled = !hasGallery || __lbIndex <= 0;
        if (nextBtn) nextBtn.disabled = !hasGallery || __lbIndex >= __lightboxGallery.length - 1;
        if (counter) {
            counter.textContent = hasGallery ? `Lampiran ${__lbIndex + 1} dari ${__lightboxGallery.length}` : '';
        }
    }

    window.lightboxZoom = function(delta) {
        __lbZoom = Math.min(3, Math.max(0.5, Number((__lbZoom + delta).toFixed(2))));
        applyLightboxTransform();
    };

    window.lightboxRotate = function() {
        __lbRot = (__lbRot + 90) % 360;
        applyLightboxTransform();
    };

    window.lightboxReset = function() {
        __lbZoom = 1;
        __lbRot = 0;
        applyLightboxTransform();
    };

    window.lightboxPrev = function() {
        if (__lbIndex > 0) {
            __lbIndex--;
            const item = __lightboxGallery[__lbIndex];
            window.openPhotoLightbox(item.url, item.title, __lbIndex);
        }
    };

    window.lightboxNext = function() {
        if (__lbIndex >= 0 && __lbIndex < __lightboxGallery.length - 1) {
            __lbIndex++;
            const item = __lightboxGallery[__lbIndex];
            window.openPhotoLightbox(item.url, item.title, __lbIndex);
        }
    };

    window.openPhotoLightbox = function(url, title, explicitIndex = null) {
        const img = document.getElementById('photoLightboxImg');
        const ttl = document.getElementById('photoLightboxTitle');
        const modalEl = document.getElementById('photoLightboxModal');
        if (!img || !modalEl || !window.bootstrap) return;

        if (explicitIndex !== null) {
            __lbIndex = explicitIndex;
        } else {
            __lbIndex = __lightboxGallery.findIndex(item => item.url === url);
        }

        __lbZoom = 1;
        __lbRot = 0;
        img.src = url;
        if (ttl) ttl.textContent = title || 'Pratinjau Bukti';
        applyLightboxTransform();
        updateLightboxNav();

        const modal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();
    };
</script>
@endpush
