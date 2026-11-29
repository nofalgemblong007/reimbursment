<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dokumen Persetujuan {{ $claim->claim_number }} — PT Pukka Indonusa</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-pukka.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page {
            size: A4 portrait;
            margin: 12mm;
        }
        @media print {
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .a4-sheet {
                box-shadow: none !important;
                border: none !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                page-break-after: always;
                break-after: page;
            }
            .a4-sheet:last-child {
                page-break-after: auto;
                break-after: auto;
            }
            .avoid-break {
                page-break-inside: avoid;
                break-inside: avoid;
            }
        }
    </style>
</head>
<body class="bg-slate-200 text-slate-900 antialiased py-6 px-3 sm:px-6">
    <!-- Top Action Bar (Hidden on Print) -->
    <div class="no-print max-w-[210mm] mx-auto mb-5 bg-white rounded-2xl border border-slate-300 p-4 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="text-xs font-extrabold uppercase tracking-wider text-blue-600">Dokumen Persetujuan Resmi (A4 per Kategori)</div>
            <div class="text-sm font-bold text-slate-900">
                {{ $claim->claim_number }} · {{ $claim->user->name }} ({{ $claim->division_code }})
            </div>
            <div class="text-xs text-slate-500">
                Dikelompokkan berdasarkan pengajuan dan kategori ({{ count($groups) }} dokumen kategori). Gunakan tombol Cetak / Save as PDF.
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if(count($allCategories) > 1)
                <a href="{{ route('documents.print', $claim) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-bold {{ !$selectedCategory ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' }}">
                    Semua Kategori ({{ count($allCategories) }})
                </a>
                @foreach($allCategories as $catKey)
                    <a href="{{ route('documents.print', [$claim, $catKey]) }}"
                       class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $selectedCategory === $catKey ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-700' }}">
                        {{ \App\Models\Claim::CATEGORY_LABELS[$catKey] ?? strtoupper($catKey) }}
                    </a>
                @endforeach
            @endif

            <button type="button" onclick="window.print()"
                    class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-extrabold shadow-xs cursor-pointer">
                Cetak / Save as PDF (A4)
            </button>
        </div>
    </div>

    <!-- One A4 Document Section Per Category -->
    <div class="space-y-8">
        @foreach($groups as $catCode => $group)
            <section class="a4-sheet max-w-[210mm] mx-auto bg-white rounded-xl border border-slate-300 shadow-lg p-8 sm:p-10 space-y-6">
                <!-- Document Header with Official PT Pukka Indonusa Logo & Category Title -->
                <header class="border-b-2 border-slate-900 pb-4 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <img src="{{ asset('images/logo-pukka.png') }}" alt="Logo Resmi PT Pukka Indonusa"
                             class="w-16 h-16 object-contain shrink-0">
                        <div>
                            <div class="text-xs font-extrabold uppercase tracking-widest text-blue-700">PT Pukka Indonusa</div>
                            <h1 class="text-lg sm:text-xl font-extrabold text-slate-900 uppercase tracking-tight">
                                Dokumen Persetujuan · {{ $group['label'] }}
                            </h1>
                            <div class="text-xs text-slate-600">
                                Formulir Klaim Reimbursement Karyawan (Dikelompokkan per Kategori)
                            </div>
                        </div>
                    </div>

                    <div class="text-right text-xs space-y-0.5">
                        <div class="font-extrabold text-sm text-slate-900">{{ $claim->claim_number }}</div>
                        <div class="text-slate-600">Status: <strong>{{ $claim->statusLabel() }}</strong></div>
                        <div class="text-slate-600">Tanggal ACC: <strong>{{ $claim->approved_at?->format('d/m/Y') }}</strong></div>
                    </div>
                </header>

                <!-- Employee Identity & Division -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 rounded-xl border border-slate-200 p-3.5 text-xs">
                    <div>
                        <div class="text-slate-500">Nama Karyawan</div>
                        <div class="font-bold text-slate-900 mt-0.5">{{ $claim->user->name }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">NIK Karyawan</div>
                        <div class="font-bold text-slate-900 mt-0.5">{{ $claim->user->nik ?? '-' }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Divisi</div>
                        <div class="font-bold text-slate-900 mt-0.5">{{ $claim->division_code }} ({{ $claim->division_name }})</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Judul Pengajuan</div>
                        <div class="font-bold text-slate-900 mt-0.5">{{ $claim->title }}</div>
                    </div>
                </div>

                <!-- Category Line Items Table -->
                <div>
                    <table class="w-full text-xs border border-slate-300 border-collapse">
                        <thead>
                            <tr class="bg-slate-100 text-slate-800 border-b border-slate-300">
                                <th class="border border-slate-300 px-2.5 py-2 text-left w-8">No</th>
                                <th class="border border-slate-300 px-2.5 py-2 text-left w-28">Tanggal &amp; Hari</th>
                                <th class="border border-slate-300 px-2.5 py-2 text-left">Rincian Pengeluaran ({{ $group['label'] }})</th>
                                <th class="border border-slate-300 px-2.5 py-2 text-right w-32">Nominal (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($group['items'] as $idx => $item)
                                <tr class="border-b border-slate-200 align-top">
                                    <td class="border border-slate-300 px-2.5 py-2">{{ $idx + 1 }}</td>
                                    <td class="border border-slate-300 px-2.5 py-2 whitespace-nowrap">
                                        <div class="font-bold text-slate-900">{{ $item->expense_date->format('d/m/Y') }}</div>
                                        <div class="text-slate-500">{{ $item->day_name }}</div>
                                    </td>
                                    <td class="border border-slate-300 px-2.5 py-2">
                                        <div class="font-bold text-slate-900">{{ $item->title }}</div>
                                        @if($item->description)
                                            <div class="text-slate-600 mt-0.5">{{ $item->description }}</div>
                                        @endif
                                        @if($item->category === 'um' && $item->customer_name)
                                            <div class="text-slate-600">Customer: {{ $item->customer_name }}</div>
                                        @endif
                                        @if($item->category === 'transport_pribadi' && $item->extras->isNotEmpty())
                                            <div class="mt-1 pt-1 border-t border-slate-200 text-[11px] text-slate-700">
                                                <strong>Biaya lainnya:</strong>
                                                @foreach($item->extras as $ex)
                                                    <span>{{ $ex->description }} (Rp{{ number_format((float) $ex->amount, 0, ',', '.') }}){{ !$loop->last ? '; ' : '' }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </td>
                                    <td class="border border-slate-300 px-2.5 py-2 text-right font-bold text-slate-900 whitespace-nowrap">
                                        Rp{{ number_format((float) $item->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-blue-50/70 font-extrabold text-slate-900">
                                <td colspan="3" class="border border-slate-300 px-3 py-2.5 text-right uppercase">
                                    Total Kategori {{ $group['label'] }}
                                </td>
                                <td class="border border-slate-300 px-2.5 py-2.5 text-right text-blue-800 whitespace-nowrap">
                                    Rp{{ number_format($group['subtotal'], 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Related Receipt & Odometer Photos for This Category -->
                @php
                    $categoryPhotos = [];
                    foreach ($group['items'] as $it) {
                        foreach ($it->attachments as $att) {
                            $categoryPhotos[] = [
                                'url' => $att->url(),
                                'label' => $att->slotLabel() . ' · ' . $it->expense_date->format('d/m/Y'),
                                'sub' => $it->title,
                            ];
                        }
                    }
                @endphp

                @if(count($categoryPhotos) > 0)
                    <div class="space-y-2">
                        <div class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                            Lampiran Foto Bon &amp; Bukti Transaksi ({{ count($categoryPhotos) }} Bukti)
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                            @foreach($categoryPhotos as $photo)
                                <div class="avoid-break border border-slate-300 rounded-xl p-2 bg-slate-50 flex flex-col justify-between">
                                    <div class="h-36 bg-white rounded-lg border border-slate-200 flex items-center justify-center overflow-hidden">
                                        <img src="{{ $photo['url'] }}" alt="{{ $photo['label'] }}" class="max-h-36 w-auto object-contain">
                                    </div>
                                    <div class="mt-1.5 text-[10px]">
                                        <div class="font-bold text-slate-800 truncate">{{ $photo['label'] }}</div>
                                        <div class="text-slate-500 truncate">{{ $photo['sub'] }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- Proportional Signature & Approval Block -->
                <div class="avoid-break pt-4 border-t border-slate-300 grid grid-cols-2 gap-6 text-xs">
                    <div>
                        <div class="text-slate-500 font-semibold">Diajukan Oleh Karyawan,</div>
                        <div class="h-20 flex items-end pb-1">
                            <span class="text-[11px] text-slate-400 italic">Diajukan secara elektronik melalui Klaimku</span>
                        </div>
                        <div class="font-extrabold text-slate-900 underline">{{ $claim->user->name }}</div>
                        <div class="text-slate-600">NIK: {{ $claim->user->nik ?? '-' }} · Divisi {{ $claim->division_code }}</div>
                    </div>

                    <div class="text-center">
                        <div class="text-slate-600 font-semibold">
                            Disetujui Atasan ({{ $claim->approved_at?->format('d/m/Y H:i') }}),
                        </div>
                        <!-- Proportional signature container: object-fit contain so aspect ratio is never stretched -->
                        <div class="h-20 my-1 flex items-center justify-center">
                            @if($claim->signatureSnapshotUrl())
                                <img src="{{ $claim->signatureSnapshotUrl() }}"
                                     alt="Tanda Tangan Atasan"
                                     class="max-h-16 max-w-[200px] w-auto h-auto object-contain mx-auto">
                            @endif
                        </div>
                        <div class="font-extrabold text-slate-900 underline">{{ $claim->approver_name_snapshot }}</div>
                        <div class="text-slate-600">Atasan Pemeriksa · Divisi {{ $claim->approver_division_snapshot ?? $claim->division_code }}</div>
                    </div>
                </div>
            </section>
        @endforeach
    </div>
</body>
</html>
