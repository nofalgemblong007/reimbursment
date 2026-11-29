<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\ClaimHistory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function dashboard(Request $request): View
    {
        $approvedClaims = Claim::whereIn('status', ['disetujui_atasan', 'dibayar'])
            ->with(['user', 'approver', 'payer', 'items'])
            ->latest('approved_at')
            ->get();

        $counts = [
            'siap_bayar' => $approvedClaims->where('status', 'disetujui_atasan')->count(),
            'nominal_siap_bayar' => $approvedClaims->where('status', 'disetujui_atasan')->sum('total_amount'),
            'sudah_dibayar' => $approvedClaims->where('status', 'dibayar')->count(),
            'nominal_dibayar' => $approvedClaims->where('status', 'dibayar')->sum('total_amount'),
        ];

        return view('finance.dashboard', [
            'counts' => $counts,
            'queueClaims' => $approvedClaims->where('status', 'disetujui_atasan')->take(10),
            'paidClaims' => $approvedClaims->where('status', 'dibayar')->take(8),
        ]);
    }

    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $query = Claim::whereIn('status', ['disetujui_atasan', 'dibayar'])
            ->with(['user', 'approver', 'payer', 'items'])
            ->latest('approved_at');

        if (in_array($status, ['disetujui_atasan', 'dibayar'], true)) {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%$search%")
                    ->orWhere('title', 'like', "%$search%")
                    ->orWhere('payment_reference', 'like', "%$search%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$search%")->orWhere('nik', 'like', "%$search%"));
            });
        }

        return view('finance.claims.index', [
            'claims' => $query->paginate(10)->withQueryString(),
            'statusFilter' => $status,
            'search' => $search,
        ]);
    }

    public function show(Claim $claim): View
    {
        abort_unless(in_array($claim->status, ['disetujui_atasan', 'dibayar'], true), 403);

        $claim->load([
            'user',
            'supervisor',
            'approver',
            'payer',
            'items.extras.attachments',
            'items.attachments',
            'histories',
        ]);

        return view('finance.claims.show', [
            'claim' => $claim,
        ]);
    }

    public function pay(Request $request, Claim $claim): RedirectResponse
    {
        if ($claim->status !== 'disetujui_atasan') {
            return back()->withErrors([
                'payment' => 'Hanya pengajuan berstatus Disetujui Atasan yang dapat dicatat pembayarannya.',
            ]);
        }

        $validated = $request->validate([
            'paid_at' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:60'],
            'payment_reference' => ['required', 'string', 'max:100'],
            'payment_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'paid_at.required' => 'Tanggal pembayaran wajib diisi.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_reference.required' => 'Nomor referensi pembayaran wajib diisi.',
        ]);

        $user = $request->user();

        DB::transaction(function () use ($claim, $user, $validated) {
            // Finance intentionally cannot modify total_amount or claim items
            $oldStatus = $claim->status;
            $claim->status = 'dibayar';
            $claim->paid_by = $user->id;
            $claim->payer_name_snapshot = $user->name;
            $claim->paid_at = $validated['paid_at'];
            $claim->payment_method = $validated['payment_method'];
            $claim->payment_reference = trim($validated['payment_reference']);
            $claim->payment_note = trim((string) ($validated['payment_note'] ?? ''));
            $claim->save();

            ClaimHistory::create([
                'claim_id' => $claim->id,
                'actor_id' => $user->id,
                'actor_name' => $user->name,
                'actor_role' => $user->roleLabel(),
                'from_status' => $oldStatus,
                'to_status' => 'dibayar',
                'action' => 'Mencatat pembayaran (' . $claim->payment_method . ' · Ref: ' . $claim->payment_reference . ')',
                'note' => $claim->payment_note ?: 'Dibayar penuh sesuai nominal persetujuan Rp' . number_format((float) $claim->total_amount, 0, ',', '.'),
            ]);
        });

        return redirect()->route('finance.claims.show', $claim)
            ->with('status', 'Pembayaran pengajuan ' . $claim->claim_number . ' berhasil dicatat dan status diubah menjadi Dibayar.');
    }
}
