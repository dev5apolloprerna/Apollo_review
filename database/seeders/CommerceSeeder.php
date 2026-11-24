<?php

namespace Database\Seeders;

use App\Models\AiAllowancePackage;
use App\Models\CompanyTaxProfile;
use App\Models\ExpenseCategory;
use App\Models\PhysicalProduct;
use App\Models\ResellerCommissionRule;
use App\Models\SubscriptionPlan;
use App\Models\TaxCategory;
use Illuminate\Database\Seeder;

/**
 * Approved default commercial configuration (all editable in Admin). Money in paise.
 * HSN/SAC codes are placeholders that MUST be confirmed by Apollo's CA before go-live.
 */
class CommerceSeeder extends Seeder
{
    public function run(): void
    {
        CompanyTaxProfile::firstOrCreate(['effective_from' => '2026-04-01'], [
            'legal_name' => 'Apollo Infotech', 'trade_name' => 'Apollo Review', 'gstin' => null,
            'address' => 'Registered address to be configured in Admin → GST Settings', 'state' => 'Gujarat', 'state_code' => '24',
            'invoice_prefix' => 'AR', 'credit_note_prefix' => 'CN', 'receipt_prefix' => 'RV', 'einvoicing_applicable' => false,
            'invoice_footer' => 'This is a computer-generated invoice.', 'is_production_ready' => false,
        ]);

        $cats = [
            ['saas', 'SaaS subscription', '998314', '18.00'], ['additional_qr', 'Additional QR subscription', '998314', '18.00'],
            ['ai_allowance', 'Additional AI allowance', '998314', '18.00'], ['extension', 'Paid subscription extension', '998314', '18.00'],
            ['acrylic_stand', 'Premium Acrylic Desk Stand (HSN to be confirmed by CA)', '3926', '18.00'], ['shipping', 'Delivery charges', '996812', '18.00'],
            ['reseller_wholesale', 'Reseller wholesale supply', '998314', '18.00'], ['reseller_commission', 'Reseller commission (inward)', '996111', '18.00'],
        ];
        foreach ($cats as [$code, $name, $hsn, $rate]) {
            TaxCategory::firstOrCreate(['code' => $code, 'effective_from' => '2026-04-01'], ['name' => $name, 'hsn_sac' => $hsn, 'gst_rate' => $rate, 'is_inclusive' => true, 'is_active' => true]);
        }

        $features = ['1 QR campaign', 'AI-generated industry questions', 'AI review drafting', 'English, Hindi & Gujarati', 'Feedback analytics', 'GST tax invoice'];
        $plans = [
            ['monthly', 'Monthly', 14900, 30, 100, 1],
            ['half_yearly', 'Half Yearly', 79900, 180, 600, 2],
            ['annual', 'Annual', 149900, 365, 1200, 3],
        ];
        foreach ($plans as [$code, $name, $price, $days, $ai, $order]) {
            SubscriptionPlan::firstOrCreate(['code' => $code], [
                'name' => $name, 'kind' => 'standard', 'regular_price' => $price, 'duration' => $days, 'duration_unit' => 'day',
                'ai_allowance' => $ai, 'qr_allowance' => 1, 'profile_allowance' => 1, 'features' => $features, 'sort_order' => $order, 'is_featured' => $code === 'annual',
            ]);
        }
        SubscriptionPlan::firstOrCreate(['code' => 'intro_annual'], [
            'name' => 'Introductory Annual', 'description' => 'Launch offer for our first qualifying paying customers.', 'kind' => 'standard',
            'regular_price' => 149900, 'offer_price' => 99900, 'duration' => 365, 'duration_unit' => 'day', 'ai_allowance' => 1200,
            'features' => $features, 'offer_customer_limit' => 100, 'sort_order' => 0, 'is_featured' => true,
        ]);
        foreach ([['additional_qr_monthly', 'Additional QR — Monthly', 14900, 30, 100], ['additional_qr_annual', 'Additional QR — Annual', 149900, 365, 1200]] as [$code, $name, $price, $days, $ai]) {
            SubscriptionPlan::firstOrCreate(['code' => $code], ['name' => $name, 'kind' => 'additional_qr', 'tax_category_code' => 'additional_qr', 'regular_price' => $price, 'duration' => $days, 'duration_unit' => 'day', 'ai_allowance' => $ai, 'features' => ['1 additional QR campaign under the same login'], 'sort_order' => 10]);
        }

        foreach ([['100 AI generations', 100, 9900], ['500 AI generations', 500, 39900]] as $i => [$name, $gen, $price]) {
            AiAllowancePackage::firstOrCreate(['name' => $name], ['generations' => $gen, 'price' => $price, 'sort_order' => $i]);
        }

        PhysicalProduct::firstOrCreate(['slug' => 'premium-acrylic-desk-stand'], [
            'name' => 'Premium Acrylic Desk Stand', 'description' => 'A premium 4 × 6 inch, 3 mm acrylic desk stand printed with your business logo, business name and your permanent Apollo Review QR code.',
            'specifications' => ['Size: 4 × 6 inches', 'Material: 3 mm premium acrylic', 'Printed business logo & name', 'Printed permanent QR code', 'Apollo Review branding'],
            'regular_price' => 34900, 'manufacturing_cost' => 11000, 'packaging_cost' => 2000, 'handling_cost' => 1500, 'shipping_charge' => 0,
            'min_quantity' => 1, 'max_quantity' => 20, 'dispatch_estimate' => 'Dispatched within 3–5 working days of artwork approval',
        ]);

        foreach ([['OpenAI API', 'openai', false], ['Hosting', 'hosting', true], ['Database', 'database', true], ['Storage', 'storage', true], ['Email', 'email', true], ['SMS', 'sms', false],
            ['WhatsApp', 'whatsapp', false], ['Payment gateway', 'payment_gateway', false], ['Manufacturing', 'manufacturing', false], ['Printing', 'printing', false],
            ['Packaging', 'packaging', false], ['Courier', 'courier', false], ['Customer support', 'support', true], ['Marketing', 'marketing', true],
            ['Reseller commissions', 'reseller_commissions', false], ['Other operating expenses', 'other', true]] as [$n, $c, $fixed]) {
            ExpenseCategory::firstOrCreate(['code' => $c], ['name' => $n, 'is_fixed' => $fixed]);
        }

        // Suggested commission model — inactive until an admin reviews and activates (approves) it.
        foreach ([['subscription_new', '20'], ['subscription_renewal', '10'], ['additional_qr', '10'], ['ai_package', '10']] as [$type, $v]) {
            ResellerCommissionRule::firstOrCreate(['reseller_id' => null, 'item_type' => $type, 'plan_id' => null], ['calc_type' => 'percent', 'value' => $v, 'is_active' => false]);
        }
    }
}
