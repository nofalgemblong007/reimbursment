@php
    $badgeClass = match ($status) {
        'draft' => 'bg-slate-100 text-slate-700 border-slate-300',
        'submitted' => 'bg-blue-50 text-[#155EEF] border-blue-200',
        'revision_requested' => 'bg-amber-50 text-amber-800 border-amber-300',
        'approved_atasan', 'approved' => 'bg-emerald-50 text-emerald-800 border-emerald-300',
        'verified_finance' => 'bg-indigo-50 text-indigo-800 border-indigo-300',
        'rejected' => 'bg-red-50 text-red-800 border-red-300',
        default => 'bg-slate-100 text-slate-700 border-slate-300',
    };
    $label = \App\Models\Claim::STATUS_LABELS[$status] ?? ucfirst($status);
@endphp
<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $badgeClass }}">
    {{ $label }}
</span>
