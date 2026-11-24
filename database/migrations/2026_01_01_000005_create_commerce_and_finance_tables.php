<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function amounts(Blueprint $t): void
    {
        // All money in integer paise.
        $t->bigInteger('gross_amount')->default(0);
        $t->bigInteger('discount_amount')->default(0);
        $t->bigInteger('taxable_amount')->default(0);
        $t->bigInteger('cgst_amount')->default(0);
        $t->bigInteger('sgst_amount')->default(0);
        $t->bigInteger('igst_amount')->default(0);
        $t->bigInteger('total_amount')->default(0);
    }

    public function up(): void
    {
        Schema::create('company_tax_profiles', function (Blueprint $t) {
            $t->id();
            $t->string('legal_name');
            $t->string('trade_name')->nullable();
            $t->string('gstin', 15)->nullable();
            $t->string('pan', 10)->nullable();
            $t->text('address');
            $t->string('state', 60)->default('Gujarat');
            $t->string('state_code', 2)->default('24');
            $t->string('country', 60)->default('India');
            $t->string('billing_email')->nullable();
            $t->string('contact_number', 20)->nullable();
            $t->string('logo_path')->nullable();
            $t->string('authorized_signatory')->nullable();
            $t->string('invoice_prefix', 10)->default('AR');
            $t->string('credit_note_prefix', 10)->default('CN');
            $t->string('receipt_prefix', 10)->default('RV');
            $t->boolean('einvoicing_applicable')->default(false);
            $t->text('invoice_footer')->nullable();
            $t->date('effective_from');
            $t->boolean('is_production_ready')->default(false); // live invoices blocked until true
            $t->timestamps();
        });

        Schema::create('billing_profiles', function (Blueprint $t) {
            $t->id();
            $t->morphs('owner'); // BusinessAccount or Reseller
            $t->boolean('is_registered')->default(false);
            $t->string('legal_name');
            $t->string('gstin', 15)->nullable();
            $t->string('address');
            $t->string('city', 100);
            $t->string('state', 100);
            $t->string('state_code', 2);
            $t->string('pin_code', 10);
            $t->string('country', 60)->default('India');
            $t->string('email');
            $t->string('mobile', 20)->nullable();
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });

        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('type', 10); // percent, fixed
            $t->decimal('value', 10, 2);
            $t->unsignedBigInteger('max_discount')->nullable();
            $t->unsignedBigInteger('min_order')->nullable();
            $t->json('applicable_item_types')->nullable();
            $t->json('applicable_plan_ids')->nullable();
            $t->foreignId('reseller_id')->nullable()->constrained();
            $t->string('channel', 20)->nullable(); // direct, reseller
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->unsignedInteger('usage_limit')->nullable();
            $t->unsignedInteger('per_customer_limit')->default(1);
            $t->unsignedInteger('times_used')->default(0);
            $t->boolean('new_customers_only')->default(false);
            $t->boolean('commission_eligible')->default(true);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->unique();
            $t->foreignId('business_account_id')->nullable()->constrained();
            $t->foreignId('reseller_id')->nullable()->constrained(); // attributed / purchasing reseller
            $t->string('purchaser_type', 10); // customer, reseller
            $t->string('channel', 20); // direct, reseller_referral, reseller_wallet
            $t->string('payment_method', 20)->default('gateway'); // gateway, wallet, none
            // pending_payment, paid, fulfilled, cancelled, failed, partially_refunded, refunded
            $t->string('status', 25)->default('pending_payment')->index();
            $t->json('billing_snapshot');
            $t->json('shipping_snapshot')->nullable();
            $t->string('place_of_supply', 2);
            $t->boolean('is_interstate');
            $t->boolean('is_b2b');
            $t->foreignId('coupon_id')->nullable()->constrained();
            $this->amounts($t);
            $t->bigInteger('shipping_amount')->default(0);
            $t->bigInteger('refunded_amount')->default(0);
            $t->boolean('auto_renew_requested')->default(false);
            $t->string('gateway_order_id')->nullable()->unique();
            $t->timestamp('paid_at')->nullable();
            $t->timestamp('fulfilled_at')->nullable();
            $t->timestamps();
        });

        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            // subscription_new, subscription_renewal, additional_qr, ai_package, extension, acrylic_stand, shipping, wallet_topup
            $t->string('item_type', 30);
            $t->unsignedBigInteger('item_id')->nullable(); // plan / package / product id
            $t->foreignId('subscription_id')->nullable()->constrained();
            $t->foreignId('review_campaign_id')->nullable()->constrained();
            $t->string('description');
            $t->string('tax_category_code', 40)->nullable();
            $t->string('hsn_sac', 12)->nullable();
            $t->unsignedInteger('quantity')->default(1);
            $t->bigInteger('unit_price')->default(0);
            $t->decimal('gst_rate', 5, 2)->default(0);
            $this->amounts($t);
            $t->json('meta')->nullable();
            $t->timestamp('fulfilled_at')->nullable();
            $t->timestamps();
        });

        Schema::create('coupon_usages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('coupon_id')->constrained();
            $t->foreignId('order_id')->unique()->constrained();
            $t->foreignId('business_account_id')->nullable()->constrained();
            $t->bigInteger('discount_amount');
            $t->timestamps();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->nullable()->constrained();
            $t->string('gateway', 20)->default('razorpay');
            $t->string('gateway_payment_id')->unique();
            $t->string('gateway_order_id')->nullable()->index();
            $t->string('gateway_subscription_id')->nullable()->index();
            $t->bigInteger('amount');
            $t->string('currency', 3)->default('INR');
            // initiated, pending, authorized, captured, failed, partially_refunded, refunded, disputed
            $t->string('status', 20);
            $t->string('method', 30)->nullable();
            $t->bigInteger('gateway_fee')->nullable();
            $t->bigInteger('gateway_fee_tax')->nullable();
            $t->bigInteger('refunded_amount')->default(0);
            $t->timestamp('captured_at')->nullable();
            $t->json('raw')->nullable();
            $t->timestamps();
        });

        Schema::create('payment_webhooks', function (Blueprint $t) {
            $t->id();
            $t->string('gateway', 20)->default('razorpay');
            $t->string('event_id')->unique(); // idempotency
            $t->string('event', 60);
            $t->boolean('signature_valid');
            $t->json('payload');
            $t->timestamp('processed_at')->nullable();
            $t->text('error')->nullable();
            $t->timestamps();
        });

        Schema::create('invoice_sequences', function (Blueprint $t) {
            $t->id();
            $t->string('series', 20); // AR, CN, RV
            $t->string('financial_year', 4); // 2627
            $t->unsignedInteger('last_number')->default(0);
            $t->timestamps();
            $t->unique(['series', 'financial_year']);
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('number', 16)->unique(); // GST limit 16 chars
            $t->string('financial_year', 4);
            $t->foreignId('order_id')->unique()->constrained(); // one tax invoice per order => no duplicates
            $t->foreignId('business_account_id')->nullable()->constrained();
            $t->foreignId('reseller_id')->nullable()->constrained();
            $t->json('supplier_snapshot');
            $t->json('recipient_snapshot');
            $t->json('shipping_snapshot')->nullable();
            $t->string('place_of_supply', 2);
            $t->boolean('is_interstate');
            $t->boolean('is_b2b');
            $t->boolean('reverse_charge')->default(false);
            $this->amounts($t);
            $t->bigInteger('shipping_amount')->default(0);
            $t->bigInteger('round_off')->default(0);
            $t->bigInteger('credited_amount')->default(0);
            $t->string('status', 20)->default('issued'); // draft, issued, partially_credited, fully_credited, cancelled
            $t->json('payment_snapshot')->nullable();
            $t->string('subscription_validity')->nullable();
            $t->string('irn', 64)->nullable();
            $t->string('ack_no', 30)->nullable();
            $t->timestamp('ack_date')->nullable();
            $t->text('signed_qr')->nullable();
            $t->string('pdf_path')->nullable();
            $t->timestamp('issued_at');
            $t->timestamp('emailed_at')->nullable();
            $t->timestamps();
            $t->index(['financial_year', 'issued_at']);
        });

        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained();
            $t->foreignId('order_item_id')->nullable()->constrained();
            $t->string('description');
            $t->string('hsn_sac', 12)->nullable();
            $t->unsignedInteger('quantity');
            $t->bigInteger('unit_price');
            $t->decimal('gst_rate', 5, 2);
            $t->decimal('cgst_rate', 5, 2)->default(0);
            $t->decimal('sgst_rate', 5, 2)->default(0);
            $t->decimal('igst_rate', 5, 2)->default(0);
            $this->amounts($t);
            $t->timestamps();
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->foreignId('payment_id')->nullable()->constrained();
            $t->bigInteger('amount');
            $t->json('item_allocation')->nullable(); // [{order_item_id, amount}]
            $t->string('status', 20)->default('requested'); // requested, approved, processing, processed, failed, rejected
            $t->string('gateway_refund_id')->nullable()->unique();
            $t->text('reason');
            $t->boolean('revoke_entitlement')->default(true);
            $t->unsignedBigInteger('requested_by_admin')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamp('processed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('credit_notes', function (Blueprint $t) {
            $t->id();
            $t->string('number', 16)->unique();
            $t->string('financial_year', 4);
            $t->foreignId('invoice_id')->constrained();
            $t->foreignId('refund_id')->nullable()->unique()->constrained();
            $t->text('reason');
            $t->json('supplier_snapshot');
            $t->json('recipient_snapshot');
            $this->amounts($t);
            $t->boolean('is_gst_adjustment')->default(true); // false = commercial credit only
            $t->string('pdf_path')->nullable();
            $t->timestamp('issued_at');
            $t->timestamps();
        });

        Schema::create('credit_note_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('credit_note_id')->constrained();
            $t->foreignId('invoice_item_id')->constrained();
            $t->string('description');
            $t->string('hsn_sac', 12)->nullable();
            $t->decimal('gst_rate', 5, 2);
            $this->amounts($t);
            $t->timestamps();
        });

        Schema::create('receipt_vouchers', function (Blueprint $t) {
            $t->id();
            $t->string('number', 16)->unique();
            $t->string('financial_year', 4);
            $t->foreignId('reseller_id')->constrained();
            $t->foreignId('payment_id')->unique()->constrained();
            $t->bigInteger('amount');
            $t->json('recipient_snapshot');
            $t->string('pdf_path')->nullable();
            $t->timestamp('issued_at');
            $t->timestamps();
        });

        Schema::create('gateway_settlements', function (Blueprint $t) {
            $t->id();
            $t->string('settlement_id')->unique();
            $t->date('settlement_date')->nullable();
            $t->string('utr')->nullable();
            $t->bigInteger('amount')->default(0);
            $t->bigInteger('fees')->default(0);
            $t->bigInteger('tax')->default(0);
            $t->string('status', 25)->default('pending'); // pending, settled, partially_reconciled, reconciled, discrepancy
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('gateway_settlement_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gateway_settlement_id')->constrained()->cascadeOnDelete();
            $t->string('entity_type', 20); // payment, refund, adjustment, chargeback
            $t->string('entity_id');
            $t->foreignId('payment_id')->nullable()->constrained();
            $t->bigInteger('amount');
            $t->bigInteger('fee')->default(0);
            $t->bigInteger('tax')->default(0);
            $t->bigInteger('settled_amount')->default(0);
            $t->boolean('matched')->default(false);
            $t->text('discrepancy')->nullable();
            $t->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('code', 40)->unique();
            $t->boolean('is_fixed')->default(false);
            $t->timestamps();
        });

        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->date('expense_date');
            $t->foreignId('expense_category_id')->constrained();
            $t->string('vendor');
            $t->string('vendor_gstin', 15)->nullable();
            $t->string('invoice_number', 60)->nullable();
            $t->string('description')->nullable();
            $t->bigInteger('taxable_amount');
            $t->decimal('gst_rate', 5, 2)->default(0);
            $t->bigInteger('cgst_amount')->default(0);
            $t->bigInteger('sgst_amount')->default(0);
            $t->bigInteger('igst_amount')->default(0);
            $t->bigInteger('total_amount');
            $t->string('payment_status', 15)->default('paid');
            $t->string('payment_method', 30)->nullable();
            $t->string('attachment_path')->nullable();
            $t->boolean('itc_eligible')->default(false);
            $t->string('itc_status', 20)->default('not_claimed'); // not_claimed, claimed, ineligible
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->unique(['vendor', 'invoice_number'], 'expenses_vendor_invoice_unique');
        });

        Schema::create('report_exports', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('admin_id')->nullable();
            $t->unsignedBigInteger('reseller_id')->nullable();
            $t->string('report', 60);
            $t->json('filters')->nullable();
            $t->string('format', 5);
            $t->string('status', 15)->default('queued'); // queued, processing, ready, failed
            $t->string('path')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->text('error')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['report_exports', 'expenses', 'expense_categories', 'gateway_settlement_items', 'gateway_settlements',
            'receipt_vouchers', 'credit_note_items', 'credit_notes', 'refunds', 'invoice_items', 'invoices', 'invoice_sequences',
            'payment_webhooks', 'payments', 'coupon_usages', 'order_items', 'orders', 'coupons', 'billing_profiles',
            'company_tax_profiles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
