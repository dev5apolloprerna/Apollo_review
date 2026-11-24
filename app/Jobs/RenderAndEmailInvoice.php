<?php

namespace App\Jobs;

use App\Models\Invoice;
use App\Services\Billing\InvoiceService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

class RenderAndEmailInvoice implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public array $backoff = [30, 120, 600];

    public function __construct(public int $invoiceId) {}

    public function uniqueId(): string
    {
        return 'invoice-email-'.$this->invoiceId;
    }

    public function handle(InvoiceService $service): void
    {
        $invoice = Invoice::find($this->invoiceId);
        if ($invoice && ! $invoice->emailed_at) {
            $service->email($invoice);
        }
    }
}
