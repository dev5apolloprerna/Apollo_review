<?php

namespace App\Services\Tax;

use App\Models\BillingProfile;
use App\Models\CompanyTaxProfile;
use App\Models\TaxCategory;
use App\Support\Gstin;

class TaxService
{
    /** Effective-dated lookup: the rate in force on the supply date is used; history is never rewritten. */
    public function category(string $code, ?\DateTimeInterface $on = null): TaxCategory
    {
        $date = ($on ?? now())->format('Y-m-d');
        $cat = TaxCategory::where('code', $code)->where('is_active', true)
            ->where('effective_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date))
            ->orderByDesc('effective_from')->first();
        if (! $cat) {
            throw new \DomainException("No active tax category '{$code}' for {$date}. Configure it in Admin → GST Settings.");
        }

        return $cat;
    }

    public function company(?\DateTimeInterface $on = null): CompanyTaxProfile
    {
        $p = CompanyTaxProfile::where('effective_from', '<=', ($on ?? now())->format('Y-m-d'))->orderByDesc('effective_from')->first();
        if (! $p) {
            throw new \DomainException('Company tax profile is not configured.');
        }

        return $p;
    }

    public function supplierSnapshot(?\DateTimeInterface $on = null): array
    {
        $c = $this->company($on);

        return $c->only(['legal_name', 'trade_name', 'gstin', 'pan', 'address', 'state', 'state_code', 'country', 'billing_email', 'contact_number', 'logo_path', 'authorized_signatory', 'invoice_footer', 'invoice_prefix', 'credit_note_prefix', 'receipt_prefix', 'einvoicing_applicable', 'is_production_ready']);
    }

    public static function billingSnapshot(BillingProfile $b): array
    {
        $registered = $b->is_registered && Gstin::isValid($b->gstin);

        return [
            'legal_name' => $b->legal_name, 'gstin' => $registered ? strtoupper($b->gstin) : null, 'is_registered' => $registered,
            'address' => $b->address, 'city' => $b->city, 'state' => $b->state, 'state_code' => str_pad($b->state_code, 2, '0', STR_PAD_LEFT),
            'pin_code' => $b->pin_code, 'country' => $b->country, 'email' => $b->email, 'mobile' => $b->mobile,
        ];
    }
}
