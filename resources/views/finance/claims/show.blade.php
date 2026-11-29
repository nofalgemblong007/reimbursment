@extends('layouts.app')

@section('title', 'Verifikasi Finance & ELA — ' . $claim->claim_number)
@section('heading', 'Verifikasi Finance: ' . $claim->claim_number)
@section('subheading', 'Periksa bukti transaksi dengan Error Level Analysis (ELA) lalu berikan keputusan verifikasi')

@section('content')
<div class="space-y-6 animate-slide-in">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ $backUrl }}" class="text-xs font-bold text-slate-600 hover:text-[#155EEF] no-underline inline-flex items-center gap-1">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar</span>
        </a>
        <div class="text-xs text-slate-500 flex items-center gap-1.5">
            <i class="bi bi-shield-check text-[#155EEF]"></i>
            <span>Klik tombol <strong>Analisis ELA</strong> pada setiap foto bukti transaksi untuk melihat peta perbedaan kompresi.</span>
        </div>
    </div>

    @php
        $allClaimAttachments = $claim->items->flatMap(fn ($it) => $it->attachments);
    @endphp

    @if($allClaimAttachments->isNotEmpty())
        <section class="bg-white rounded-2xl border border-blue-200 p-4 sm:p-5 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#155EEF]">Pemeriksaan Keaslian Bukti</span>
                    <h3 class="text-sm sm:text-base font-extrabold text-[#151923] m-0">Scan Error Level Analysis (ELA) — {{ $allClaimAttachments->count() }} Foto Bon</h3>
                </div>
                <a href="{{ route('finance.ela.scanner') }}" class="text-xs font-bold text-[#155EEF] hover:underline no-underline">
                    Buka Halaman Scan Bon (ELA) &rarr;
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($allClaimAttachments as $att)
                    <div class="flex items-center justify-between gap-3 p-2.5 rounded-xl bg-[#F4F6FA] border border-slate-200">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <img src="{{ route('attachments.view', $att) }}" alt="{{ $att->original_name }}" loading="lazy"
                                 class="w-11 h-11 rounded-lg object-cover border border-slate-300 shrink-0">
                            <div class="min-w-0 text-xs">
                                <div class="font-bold text-[#151923] truncate">{{ $att->slotLabel() }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $att->original_name }}</div>
                            </div>
                        </div>
                        <button type="button"
                                onclick="runElaAnalysis({{ $att->id }}, '{{ route('finance.ela.analyze', $att) }}', '{{ e($att->slotLabel() . ' — ' . $att->original_name) }}', this)"
                                class="shrink-0 inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold border-0 cursor-pointer transition-ui">
                            <i class="bi bi-search"></i>
                            <span>Analisis ELA</span>
                        </button>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @include('partials.claim-detail-content', ['claim' => $claim])

    @if($claim->status === 'approved_atasan')
        <section class="bg-white rounded-2xl border-2 border-[#155EEF] p-5 sm:p-6 shadow-sm space-y-5">
            <div class="pb-3 border-b border-slate-100">
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#155EEF]">Keputusan Verifikasi Finance</span>
                <h3 class="text-lg font-extrabold text-[#151923] m-0">Verifikasi Bukti Transaksi &amp; Pengajuan</h3>
                <p class="text-xs text-slate-500 mt-0.5 mb-0">
                    Total pengajuan terkunci: <strong>Rp{{ number_format((float) $claim->total_amount, 0, ',', '.') }}</strong> (ACC Atasan: {{ $claim->approver_name_snapshot ?: '-' }}).
                </p>
            </div>

            <form action="{{ route('finance.claims.decide', $claim) }}" method="POST" id="finance-decision-form" class="space-y-4">
                @csrf
                <input type="hidden" name="decision" id="finance-decision-input" value="">

                <div>
                    <label for="finance_note" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Catatan Pemeriksa Finance <span class="text-slate-400 font-normal">(Wajib diisi jika Minta Revisi atau Tolak)</span>
                    </label>
                    <textarea name="finance_note" id="finance_note" rows="3" maxlength="1000"
                              placeholder="Tuliskan hasil pemeriksaan bukti bon/ELA, alasan klarifikasi/revisi, atau catatan verifikasi..."
                              class="w-full rounded-xl border border-slate-300 bg-[#F4F6FA]/50 focus:bg-white px-4 py-2.5 text-sm text-[#151923] focus:border-[#155EEF] focus:outline-none focus:ring-3 focus:ring-[#155EEF]/15">{{ old('finance_note') }}</textarea>
                </div>

                <div class="rounded-xl bg-[#F4F6FA] border border-slate-200 p-3.5">
                    <label class="flex items-start gap-2.5 text-xs text-slate-700 cursor-pointer">
                        <input type="checkbox" id="confirm_verify" name="confirm_verify" value="1" class="mt-0.5 rounded border-slate-300 text-[#155EEF]">
                        <span>Saya menyatakan telah memeriksa seluruh rincian biaya dan bukti transaksi (termasuk pemeriksaan manual/ELA) sebelum memverifikasi pengajuan ini.</span>
                    </label>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2.5 pt-2">
                    <button type="button" onclick="submitFinanceDecision('revise')"
                            class="px-4 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-bold border-0 cursor-pointer transition-ui inline-flex items-center gap-1.5">
                        <i class="bi bi-arrow-return-left"></i>
                        <span>Minta Revisi / Klarifikasi</span>
                    </button>
                    <button type="button" onclick="submitFinanceDecision('reject')"
                            class="px-4 py-2.5 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs sm:text-sm font-bold border-0 cursor-pointer transition-ui inline-flex items-center gap-1.5">
                        <i class="bi bi-x-circle"></i>
                        <span>Tolak</span>
                    </button>
                    <button type="button" onclick="submitFinanceDecision('verify')"
                            class="px-5 py-2.5 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs sm:text-sm font-bold border-0 cursor-pointer shadow-xs transition-ui inline-flex items-center gap-1.5">
                        <i class="bi bi-patch-check-fill"></i>
                        <span>Verifikasi / Setujui Finance</span>
                    </button>
                </div>
            </form>
        </section>
    @elseif($claim->verified_at)
        <section class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs text-xs sm:text-sm space-y-1">
            <div class="font-extrabold text-[#123566]">Catatan Verifikasi Finance</div>
            <div>Pemeriksa: <strong>{{ $claim->verifier_name_snapshot ?: '-' }}</strong> · Waktu: <strong>{{ $claim->verified_at?->format('d/m/Y H:i') }}</strong></div>
            @if($claim->finance_note)
                <div class="text-slate-600 mt-1">{{ $claim->finance_note }}</div>
            @endif
        </section>
    @endif
</div>

<!-- Side-by-Side ELA Comparison Modal (Bootstrap 5) -->
<div class="modal fade" id="elaComparisonModal" tabindex="-1" aria-labelledby="elaModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-2xl overflow-hidden border-0 shadow-2xl">
            <div class="modal-header bg-[#123566] text-white px-5 py-3.5 border-0">
                <div>
                    <h5 class="modal-title text-sm sm:text-base font-extrabold m-0 flex items-center gap-2" id="elaModalTitle">
                        <i class="bi bi-search-heart"></i>
                        <span>Error Level Analysis (ELA) — Perbandingan Bukti Transaksi</span>
                    </h5>
                    <div class="text-[11px] text-blue-200 mt-0.5" id="elaModalSubtitle">Memuat...</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body bg-[#F4F6FA] p-4 sm:p-5 space-y-4">
                <!-- Interactive ELA + AI Prediction & EXIF Metrics -->
                <div class="bg-white rounded-xl border border-slate-200 p-3.5 space-y-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-100">
                        <div class="flex flex-wrap items-center gap-2">
                            <span id="elaPredictionBadge" class="px-3 py-1 rounded-full font-extrabold text-xs bg-slate-100 text-slate-700">-</span>
                            <span id="elaConfidenceBadge" class="px-2.5 py-1 rounded-full font-bold text-xs bg-blue-50 text-[#155EEF]">Confidence: -</span>
                            <span id="elaEngineBadge" class="px-2.5 py-0.5 rounded-full font-semibold text-[11px] bg-slate-100 text-slate-600">-</span>
                        </div>
                        <div class="text-[11px] text-slate-500" id="elaParamTiming">-</div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 font-bold" id="elaMetricFormat">Format: -</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-[#155EEF] font-bold" id="elaMetricMean">Mean Diff: -</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-[#155EEF] font-bold" id="elaMetricMax">Max Diff: -</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-bold" id="elaMetricHigh">Kontras Tinggi: -</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 font-bold" id="elaMetricZScore">Patch 20x20 Z-Score: -</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold" id="elaParamDims">Resolusi: -</span>
                    </div>

                    <div class="rounded-lg bg-[#F4F6FA] border border-slate-200 px-3 py-2 text-[11px] text-slate-700" id="elaExifInfo">EXIF: -</div>

                    <div class="flex flex-wrap items-end gap-2.5 pt-2 border-t border-slate-100">
                        <div>
                            <label for="elaQualitySelect" class="block text-[11px] font-bold text-slate-600 mb-1">Kualitas Gambar</label>
                            <select id="elaQualitySelect" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                <option value="75">75%</option>
                                <option value="85" selected>85% (Default)</option>
                                <option value="90">90%</option>
                                <option value="92">92%</option>
                                <option value="95">95%</option>
                            </select>
                        </div>
                        <div>
                            <label for="elaScaleSelect" class="block text-[11px] font-bold text-slate-600 mb-1">Faktor Penguatan</label>
                            <select id="elaScaleSelect" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                <option value="10">10x</option>
                                <option value="18" selected>18x (Default)</option>
                                <option value="25">25x</option>
                                <option value="40">40x (Maksimal)</option>
                            </select>
                        </div>
                        <div>
                            <label for="elaModeSelect" class="block text-[11px] font-bold text-slate-600 mb-1">Mode Visualisasi</label>
                            <select id="elaModeSelect" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                <option value="rgb" selected>RGB Standar</option>
                                <option value="heatmap">Heatmap Kontras Tinggi</option>
                            </select>
                        </div>
                        <button type="button" onclick="reRunCurrentEla()" id="elaReanalyzeBtn"
                                class="px-3.5 py-1.5 rounded-lg bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold border-0 cursor-pointer transition-ui">
                            Terapkan Parameter
                        </button>
                    </div>

                    <div class="rounded-lg bg-blue-50/70 border border-blue-200 px-3 py-2 text-[11px] text-[#123566]" id="elaForensicNote">-</div>
                </div>

                <!-- Side-by-Side Images -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-[#151923]">1. Foto Bon Asli</span>
                            <button type="button" onclick="openZoomedImage('orig')" class="text-[11px] font-bold text-[#155EEF] hover:underline bg-transparent border-0 p-0 cursor-pointer">
                                <i class="bi bi-arrows-fullscreen"></i> Perbesar
                            </button>
                        </div>
                        <div class="p-3 bg-slate-900/95 flex items-center justify-center min-h-[280px] sm:min-h-[360px]">
                            <img id="elaOriginalImg" src="" alt="Foto Bon Asli" class="max-h-[420px] w-auto object-contain rounded-lg">
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
                        <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                            <span class="text-xs font-extrabold uppercase tracking-wider text-[#155EEF]">2. Visualisasi Peta ELA</span>
                            <button type="button" onclick="openZoomedImage('ela')" class="text-[11px] font-bold text-[#155EEF] hover:underline bg-transparent border-0 p-0 cursor-pointer">
                                <i class="bi bi-arrows-fullscreen"></i> Perbesar
                            </button>
                        </div>
                        <div class="p-3 bg-black flex items-center justify-center min-h-[280px] sm:min-h-[360px]">
                            <img id="elaResultImg" src="" alt="Visualisasi Peta ELA" class="max-h-[420px] w-auto object-contain rounded-lg">
                        </div>
                    </div>
                </div>

                <!-- Mandatory Disclaimer -->
                <div class="rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-xs text-amber-950 flex items-start gap-2.5">
                    <i class="bi bi-exclamation-triangle-fill text-amber-600 text-sm mt-0.5 shrink-0"></i>
                    <div>
                        <div class="font-extrabold uppercase tracking-wider text-[11px] text-amber-900">Catatan / Disclaimer Analisis ELA</div>
                        <p class="mt-0.5 mb-0 leading-relaxed" id="elaDisclaimerText">
                            Hasil analisis ELA merupakan alat bantu informasi pendukung untuk mendeteksi indikasi awal manipulasi citra berdasarkan perbedaan tingkat kompresi, bukan bukti mutlak. Tetap lakukan pemeriksaan manual bersama data pengajuan.
                        </p>
                    </div>
                </div>
            </div>

            <div class="modal-footer bg-white border-t border-slate-200 px-5 py-3">
                <button type="button" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-[#151923] border-0 cursor-pointer" data-bs-dismiss="modal">
                    Tutup Perbandingan
                </button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let currentElaOrigUrl = '';
    let currentElaMapUrl = '';
    let currentElaAttachmentId = null;
    let currentElaAnalyzeUrl = '';
    let currentElaLabel = '';

    window.submitFinanceDecision = function(decision) {
        const noteEl = document.getElementById('finance_note');
        const confirmEl = document.getElementById('confirm_verify');
        const decisionInput = document.getElementById('finance-decision-input');
        const form = document.getElementById('finance-decision-form');

        const note = (noteEl.value || '').trim();

        if ((decision === 'revise' || decision === 'reject') && !note) {
            alert(decision === 'revise'
                ? 'Harap isi alasan permintaan revisi / klarifikasi pada catatan pemeriksa Finance.'
                : 'Harap isi alasan penolakan pada catatan pemeriksa Finance.');
            noteEl.focus();
            return;
        }

        if (decision === 'verify' && confirmEl && !confirmEl.checked) {
            alert('Centang kotak konfirmasi pemeriksaan bukti transaksi sebelum memverifikasi pengajuan.');
            confirmEl.focus();
            return;
        }

        if (decision === 'reject' && !confirm('Anda yakin ingin MENOLAK pengajuan ini secara permanen?')) {
            return;
        }

        decisionInput.value = decision;
        form.submit();
    };

    window.runElaAnalysis = async function(attachmentId, analyzeUrl, label, btnEl, customParams = null) {
        if (btnEl && btnEl.dataset.loading === '1') return;
        const origHtml = btnEl ? btnEl.innerHTML : '';
        if (btnEl) {
            btnEl.dataset.loading = '1';
            btnEl.disabled = true;
            btnEl.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menganalisis...';
        }

        const quality = customParams?.quality || document.getElementById('elaQualitySelect')?.value || 85;
        const scale = customParams?.scale || document.getElementById('elaScaleSelect')?.value || 18;
        const mode = customParams?.mode || document.getElementById('elaModeSelect')?.value || 'rgb';

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(analyzeUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ quality: Number(quality), scale: Number(scale), mode })
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Gagal melakukan analisis ELA.');
            }

            currentElaAttachmentId = attachmentId;
            currentElaAnalyzeUrl = analyzeUrl;
            currentElaLabel = label;
            currentElaOrigUrl = data.original_url;
            currentElaMapUrl = data.ela_image_url;

            document.getElementById('elaModalSubtitle').textContent = (label || data.original_name || 'Bukti Transaksi');
            const predBadge = document.getElementById('elaPredictionBadge');
            if (predBadge) {
                const isManip = Boolean(data.is_manipulated);
                predBadge.textContent = data.prediction || (isManip ? 'Terindikasi Manipulasi' : 'Cenderung Asli');
                predBadge.className = isManip
                    ? 'px-3 py-1 rounded-full font-extrabold text-xs bg-red-100 text-red-700 border border-red-200'
                    : 'px-3 py-1 rounded-full font-extrabold text-xs bg-emerald-100 text-emerald-700 border border-emerald-200';
            }
            document.getElementById('elaConfidenceBadge').textContent = 'Confidence: ' + (data.confidence_pct ?? '-') + '%';
            document.getElementById('elaEngineBadge').textContent = 'Engine: ' + (data.model_engine || '-');

            const exif = data.exif || {};
            const exifParts = [];
            if (exif.software) exifParts.push('Software: ' + exif.software);
            if (exif.camera) exifParts.push('Kamera: ' + exif.camera);
            if (exif.datetime) exifParts.push('Waktu: ' + exif.datetime);
            if (exif.notes) exifParts.push(exif.notes);
            document.getElementById('elaExifInfo').textContent = 'Metadata EXIF: ' + (exifParts.length ? exifParts.join(' · ') : 'Tidak tersedia');

            document.getElementById('elaMetricFormat').textContent = 'Format: ' + (data.source_format || '-');
            document.getElementById('elaMetricMean').textContent = 'Mean Diff: ' + data.mean_diff;
            document.getElementById('elaMetricMax').textContent = 'Max Diff: ' + data.max_diff;
            document.getElementById('elaMetricHigh').textContent = 'Kontras Tinggi: ' + data.high_diff_pct + '%';
            document.getElementById('elaMetricZScore').textContent = 'Patch 20x20 Z-Score: ' + (data.peak_z_score ?? '-') + ' (Rasio ' + (data.max_to_median_ratio ?? data.block_anomaly_ratio ?? '-') + 'x)';
            document.getElementById('elaParamDims').textContent = 'Resolusi: ' + data.width + ' × ' + data.height + ' px';
            document.getElementById('elaParamTiming').textContent = (data.cached ? 'Dari Cache' : 'Diproses baru') + ' (' + data.processing_ms + ' ms)';
            document.getElementById('elaForensicNote').textContent = data.forensic_note || '';
            document.getElementById('elaOriginalImg').src = data.original_url;
            document.getElementById('elaResultImg').src = data.ela_image_url;
            if (data.disclaimer) {
                document.getElementById('elaDisclaimerText').textContent = data.disclaimer;
            }

            const modalEl = document.getElementById('elaComparisonModal');
            if (modalEl && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        } catch (err) {
            alert(err.message || 'Terjadi kesalahan saat memproses analisis ELA. Silakan coba lagi.');
        } finally {
            if (btnEl) {
                btnEl.dataset.loading = '0';
                btnEl.disabled = false;
                btnEl.innerHTML = origHtml;
            }
        }
    };

    window.reRunCurrentEla = function() {
        if (!currentElaAnalyzeUrl) return;
        const btn = document.getElementById('elaReanalyzeBtn');
        window.runElaAnalysis(currentElaAttachmentId, currentElaAnalyzeUrl, currentElaLabel, btn, {
            quality: document.getElementById('elaQualitySelect')?.value,
            scale: document.getElementById('elaScaleSelect')?.value,
            mode: document.getElementById('elaModeSelect')?.value
        });
    };

    window.openZoomedImage = function(which) {
        const url = which === 'ela' ? currentElaMapUrl : currentElaOrigUrl;
        const title = which === 'ela' ? 'Visualisasi Peta ELA (Zoom)' : 'Foto Bon Asli (Zoom)';
        if (url && typeof window.openPhotoLightbox === 'function') {
            window.openPhotoLightbox(url, title);
        }
    };
</script>
@endpush
