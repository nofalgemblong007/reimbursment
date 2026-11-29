<?php

namespace App\Jobs;

use App\Models\Claim;
use App\Services\ApprovalPdfService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateApprovalPdfJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $claimId)
    {
    }

    public function handle(ApprovalPdfService $pdfService): void
    {
        $claim = Claim::find($this->claimId);
        if (!$claim || !$claim->isApproved()) {
            return;
        }

        $pdfService->generate($claim);
    }
}
