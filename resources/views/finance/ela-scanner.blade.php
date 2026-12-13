@extends('layouts.app')

@section('title', 'Scan Bon (ELA) — Portal Finance')
@section('heading', 'Scan Keaslian Bon (Error Level Analysis)')
@section('subheading', 'Unggah foto bon langsung atau pilih lampiran pengajuan untuk melihat peta perbedaan kompresi ELA')

@section('content')
<div class="space-y-6 animate-slide-in">
    <!-- 1. Ad-Hoc Upload & Scan ELA -->
    <section class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
            <div>
                <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#155EEF]">Alat Bantu Pemeriksaan Citra</span>
                <h2 class="text-base font-extrabold text-[#151923] m-0">Scan Foto Bon Secara Langsung (Upload)</h2>
                <p class="text-xs text-slate-500 mt-0.5 mb-0">
                    Parameter aktif: Kualitas Gambar <strong>{{ $elaQuality }}%</strong> · Faktor Penguatan <strong>{{ $elaScale }}x</strong>
                </p>
            </div>
        </div>

        <form id="ela-upload-form" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end" enctype="multipart/form-data">
            @csrf
            <div class="sm:col-span-4">
                <label for="receipt_image" class="block text-xs font-bold text-slate-700 mb-1.5">Pilih File Foto Bon (JPEG / PNG / WebP, maks 15 MB)</label>
                <input type="file" name="receipt_image" id="receipt_image" accept="image/jpeg,image/png,image/webp" required
                       class="w-full rounded-xl border border-slate-300 bg-[#F4F6FA]/50 px-3.5 py-2 text-sm text-[#151923]">
            </div>
            <div class="sm:col-span-2">
                <label for="upload_quality" class="block text-xs font-bold text-slate-700 mb-1.5">Kualitas Gambar</label>
                <select id="upload_quality" class="w-full h-11 rounded-xl border border-slate-300 px-3 text-sm">
                    <option value="75">75%</option>
                    <option value="85" selected>85% (Default)</option>
                    <option value="90">90%</option>
                    <option value="92">92%</option>
                    <option value="95">95%</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label for="upload_scale" class="block text-xs font-bold text-slate-700 mb-1.5">Penguatan</label>
                <select id="upload_scale" class="w-full h-11 rounded-xl border border-slate-300 px-3 text-sm">
                    <option value="10">10x</option>
                    <option value="18" selected>18x</option>
                    <option value="25">25x</option>
                    <option value="40">40x</option>
                </select>
            </div>
            <div class="sm:col-span-4 flex gap-2">
                <select id="upload_mode" class="h-11 rounded-xl border border-slate-300 px-3 text-xs font-semibold flex-1 min-w-0">
                    <option value="rgb">RGB Standar</option>
                    <option value="heatmap">Heatmap</option>
                </select>
                <button type="submit" id="ela-upload-btn"
                        class="h-11 px-4 rounded-xl bg-[#155EEF] hover:bg-[#123566] text-white text-xs font-bold border-0 cursor-pointer transition-ui inline-flex items-center gap-1.5 shrink-0">
                    <i class="bi bi-search"></i>
                    <span>Scan ELA</span>
                </button>
                <button type="button" id="ela-clear-btn" title="Hapus file & hasil scan"
                        class="hidden h-11 px-3.5 rounded-xl bg-slate-100 hover:bg-red-50 text-slate-700 hover:text-red-600 border border-slate-200 hover:border-red-200 text-xs font-bold cursor-pointer transition-ui inline-flex items-center gap-1.5 shrink-0">
                    <i class="bi bi-trash"></i>
                    <span>Hapus</span>
                </button>
            </div>
        </form>

        <!-- Result Container (Hidden until scanned) -->
        <div id="ela-upload-result" class="hidden space-y-4 pt-4 border-t border-slate-100">
            <div class="flex flex-wrap items-center justify-between gap-2 bg-[#F4F6FA] rounded-xl px-4 py-2.5 text-xs">
                <div class="flex flex-wrap items-center gap-2">
                    <span id="uploadPredictionBadge" class="px-3 py-1 rounded-full font-extrabold text-xs bg-slate-100 text-slate-700">-</span>
                    <span id="uploadConfidenceBadge" class="px-2.5 py-1 rounded-full bg-blue-50 text-[#155EEF] font-bold">Confidence: -</span>
                    <span class="font-bold text-[#123566]" id="uploadMetaName">-</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-blue-50 text-[#155EEF] font-semibold" id="uploadMetaParams">-</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-semibold" id="uploadMetaMetrics">-</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-slate-700 font-semibold" id="uploadMetaDims">-</span>
                </div>
                <span class="text-[11px] text-slate-500" id="uploadMetaTime">-</span>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-2 text-xs text-slate-700" id="uploadExifInfo">Metadata EXIF: -</div>
            <div class="rounded-xl bg-blue-50/70 border border-blue-200 px-4 py-2.5 text-xs text-[#123566]" id="uploadForensicNote">-</div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 overflow-hidden bg-white">
                    <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 text-xs font-extrabold uppercase text-[#151923]">1. Foto Bon Asli</div>
                    <div class="p-3 bg-slate-900 flex items-center justify-center min-h-[260px]">
                        <img id="uploadOrigPreview" src="" alt="Foto Bon Asli" class="max-h-[380px] w-auto object-contain rounded-lg">
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 overflow-hidden bg-white">
                    <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 text-xs font-extrabold uppercase text-[#155EEF]">2. Visualisasi Peta ELA</div>
                    <div class="p-3 bg-black flex items-center justify-center min-h-[260px]">
                        <img id="uploadElaPreview" src="" alt="Visualisasi Peta ELA" class="max-h-[380px] w-auto object-contain rounded-lg">
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-xs text-amber-950 flex items-start gap-2.5">
                <i class="bi bi-exclamation-triangle-fill text-amber-600 text-sm mt-0.5 shrink-0"></i>
                <div>
                    <div class="font-extrabold uppercase tracking-wider text-[11px] text-amber-900">Disclaimer Analisis ELA</div>
                    <p class="mt-0.5 mb-0" id="uploadElaDisclaimer">-</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Existing Claim Receipt Attachments -->
    <section class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h3 class="font-bold text-[#151923] text-base m-0">Daftar Foto Bon dari Pengajuan</h3>
            <p class="text-xs text-slate-500 mt-0.5 mb-0">Klik tombol <strong>Analisis ELA</strong> untuk membandingkan foto bon asli dengan peta ELA.</p>
        </div>

        @if($attachments->isEmpty())
            <div class="p-8 text-center text-sm text-slate-500">Belum ada lampiran foto bon pada pengajuan yang disetujui Atasan.</div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="bg-[#F4F6FA] text-xs uppercase text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3">Pratinjau</th>
                            <th class="px-5 py-3">Pengajuan &amp; Karyawan</th>
                            <th class="px-5 py-3">Keterangan Item</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($attachments as $att)
                            @php $c = $att->item?->claim; @endphp
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-5 py-3">
                                    <img src="{{ route('attachments.view', $att) }}" alt="{{ $att->original_name }}" loading="lazy"
                                         class="w-12 h-12 rounded-lg object-cover border border-slate-300">
                                </td>
                                <td class="px-5 py-3">
                                    <div class="font-bold text-[#123566]">{{ $c?->claim_number ?? '-' }}</div>
                                    <div class="text-xs text-slate-500">{{ $c?->employee_name_snapshot ?: $c?->user?->name }}</div>
                                </td>
                                <td class="px-5 py-3 text-xs">
                                    <div class="font-semibold text-[#151923]">{{ $att->slotLabel() }} — {{ $att->item?->title }}</div>
                                    <div class="text-slate-500">{{ $att->original_name }}</div>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-1.5">
                                    <button type="button"
                                            onclick="runScannerAttachmentEla({{ $att->id }}, '{{ route('finance.ela.analyze', $att) }}', '{{ e(($c?->claim_number ?? '') . ' · ' . $att->original_name) }}', this)"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-[#123566] hover:bg-[#155EEF] text-white text-xs font-bold border-0 cursor-pointer transition-ui">
                                        <i class="bi bi-search"></i>
                                        <span>Analisis ELA</span>
                                    </button>
                                    @if($c)
                                        <a href="{{ route('finance.claims.show', $c) }}"
                                           class="inline-block px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-[#151923] no-underline">
                                            Buka Pengajuan
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3.5 border-t border-slate-200">{{ $attachments->links() }}</div>
        @endif
    </section>
</div>

<!-- Side-by-Side ELA Modal -->
<div class="modal fade" id="scannerElaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-2xl overflow-hidden border-0 shadow-2xl">
            <div class="modal-header bg-[#123566] text-white px-5 py-3.5 border-0">
                <div>
                    <h5 class="modal-title text-sm sm:text-base font-extrabold m-0">Error Level Analysis (ELA) — Perbandingan Bukti</h5>
                    <div class="text-[11px] text-blue-200 mt-0.5" id="scannerModalSub">-</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body bg-[#F4F6FA] p-4 sm:p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 bg-white rounded-xl border border-slate-200 px-4 py-2.5 text-xs">
                    <span class="font-bold text-[#155EEF]" id="scannerModalParams">-</span>
                    <span class="text-slate-500" id="scannerModalTime">-</span>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 text-xs font-extrabold uppercase text-[#151923]">1. Foto Bon Asli</div>
                        <div class="p-3 bg-slate-900 flex items-center justify-center min-h-[280px]">
                            <img id="scannerModalOrig" src="" alt="Foto Bon Asli" class="max-h-[420px] w-auto object-contain rounded-lg">
                        </div>
                    </div>
                    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
                        <div class="px-4 py-2 bg-slate-50 border-b border-slate-200 text-xs font-extrabold uppercase text-[#155EEF]">2. Visualisasi Peta ELA</div>
                        <div class="p-3 bg-black flex items-center justify-center min-h-[280px]">
                            <img id="scannerModalEla" src="" alt="Visualisasi Peta ELA" class="max-h-[420px] w-auto object-contain rounded-lg">
                        </div>
                    </div>
                </div>
                <div class="rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-xs text-amber-950" id="scannerModalDisclaimer"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('ela-upload-form');
        const fileInput = document.getElementById('receipt_image');
        const btn = document.getElementById('ela-upload-btn');
        const clearBtn = document.getElementById('ela-clear-btn');
        const resultBox = document.getElementById('ela-upload-result');

        const syncClearBtnVisibility = () => {
            if (!clearBtn) return;
            const hasFile = Boolean(fileInput && fileInput.files && fileInput.files.length > 0);
            const hasResult = Boolean(resultBox && !resultBox.classList.contains('hidden'));
            clearBtn.classList.toggle('hidden', !hasFile && !hasResult);
        };

        const resetUploadScan = () => {
            if (fileInput) fileInput.value = '';
            if (resultBox) resultBox.classList.add('hidden');
            const origPreview = document.getElementById('uploadOrigPreview');
            const elaPreview = document.getElementById('uploadElaPreview');
            if (origPreview) origPreview.removeAttribute('src');
            if (elaPreview) elaPreview.removeAttribute('src');

            const upBadge = document.getElementById('uploadPredictionBadge');
            if (upBadge) {
                upBadge.textContent = '-';
                upBadge.className = 'px-3 py-1 rounded-full font-extrabold text-xs bg-slate-100 text-slate-700';
            }
            const resetIds = [
                ['uploadConfidenceBadge', 'Confidence: -'],
                ['uploadMetaName', '-'],
                ['uploadMetaParams', '-'],
                ['uploadMetaMetrics', '-'],
                ['uploadMetaDims', '-'],
                ['uploadMetaTime', '-'],
                ['uploadExifInfo', 'Metadata EXIF: -'],
                ['uploadForensicNote', '-'],
                ['uploadElaDisclaimer', '-'],
            ];
            resetIds.forEach(([id, text]) => {
                const el = document.getElementById(id);
                if (el) el.textContent = text;
            });

            syncClearBtnVisibility();
        };

        if (fileInput) {
            fileInput.addEventListener('change', syncClearBtnVisibility);
        }

        if (clearBtn) {
            clearBtn.addEventListener('click', resetUploadScan);
        }

        if (form) {
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                if (!fileInput.files.length) return;

                const origHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span><span>Memproses ELA...</span>';

                try {
                    const fd = new FormData();
                    fd.append('receipt_image', fileInput.files[0]);
                    fd.append('quality', document.getElementById('upload_quality').value);
                    fd.append('scale', document.getElementById('upload_scale').value);
                    fd.append('mode', document.getElementById('upload_mode').value);
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

                    const res = await fetch('{{ route("finance.ela.analyze-upload") }}', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                        body: fd
                    });
                    const data = await res.json();
                    if (!res.ok || !data.ok) {
                        throw new Error(data.message || 'Gagal menganalisis foto bon.');
                    }

                    const reader = new FileReader();
                    reader.onload = () => {
                        document.getElementById('uploadOrigPreview').src = reader.result;
                    };
                    reader.readAsDataURL(fileInput.files[0]);

                    document.getElementById('uploadElaPreview').src = data.ela_data_uri;
                    const upBadge = document.getElementById('uploadPredictionBadge');
                    if (upBadge) {
                        const isManip = Boolean(data.is_manipulated);
                        upBadge.textContent = data.prediction || (isManip ? 'Terindikasi Manipulasi' : 'Cenderung Asli');
                        upBadge.className = isManip
                            ? 'px-3 py-1 rounded-full font-extrabold text-xs bg-red-100 text-red-700 border border-red-200'
                            : 'px-3 py-1 rounded-full font-extrabold text-xs bg-emerald-100 text-emerald-700 border border-emerald-200';
                    }
                    document.getElementById('uploadConfidenceBadge').textContent = 'Confidence: ' + (data.confidence_pct ?? '-') + '%';
                    const exif = data.exif || {};
                    const exifParts = [];
                    if (exif.software) exifParts.push('Software: ' + exif.software);
                    if (exif.camera) exifParts.push('Kamera: ' + exif.camera);
                    if (exif.notes) exifParts.push(exif.notes);
                    document.getElementById('uploadExifInfo').textContent = 'Metadata EXIF: ' + (exifParts.length ? exifParts.join(' · ') : 'Tidak tersedia');

                    document.getElementById('uploadMetaName').textContent = data.original_name + ' (' + (data.source_format || '-') + ')';
                    document.getElementById('uploadMetaParams').textContent = 'Kualitas Gambar: ' + data.quality + '% · Penguatan: ' + data.scale + 'x (' + data.mode.toUpperCase() + ')';
                    document.getElementById('uploadMetaMetrics').textContent = 'Mean Diff: ' + data.mean_diff + ' · Max Diff: ' + data.max_diff + ' · Kontras Tinggi: ' + data.high_diff_pct + '%';
                    document.getElementById('uploadMetaDims').textContent = 'Resolusi: ' + data.width + ' × ' + data.height + ' px';
                    document.getElementById('uploadMetaTime').textContent = 'Waktu proses: ' + data.processing_ms + ' ms';
                    document.getElementById('uploadForensicNote').textContent = data.forensic_note || '';
                    document.getElementById('uploadElaDisclaimer').textContent = data.disclaimer;

                    resultBox.classList.remove('hidden');
                    syncClearBtnVisibility();
                } catch (err) {
                    alert(err.message || 'Gagal memproses gambar.');
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            });
        }
    });

    window.runScannerAttachmentEla = async function(id, url, label, btnEl) {
        if (!btnEl || btnEl.dataset.loading === '1') return;
        const origHtml = btnEl.innerHTML;
        btnEl.dataset.loading = '1';
        btnEl.disabled = true;
        btnEl.innerHTML = 'Memproses...';

        try {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (!res.ok || !data.ok) throw new Error(data.message || 'Gagal memproses ELA.');

            document.getElementById('scannerModalSub').textContent = label;
            document.getElementById('scannerModalParams').textContent = 'Kualitas Gambar: ' + data.quality + '% · Faktor Penguatan: ' + data.scale + 'x · ' + data.width + '×' + data.height + ' px';
            document.getElementById('scannerModalTime').textContent = (data.cached ? 'Dari Cache' : 'Diproses baru') + ' (' + data.processing_ms + ' ms)';
            document.getElementById('scannerModalOrig').src = data.original_url;
            document.getElementById('scannerModalEla').src = data.ela_image_url;
            document.getElementById('scannerModalDisclaimer').textContent = data.disclaimer;

            const modalEl = document.getElementById('scannerElaModal');
            if (modalEl && window.bootstrap) {
                window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        } catch (err) {
            alert(err.message || 'Gagal memproses analisis ELA.');
        } finally {
            btnEl.dataset.loading = '0';
            btnEl.disabled = false;
            btnEl.innerHTML = origHtml;
        }
    };
</script>
@endpush
