<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reseller_pricing_profiles', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('resellers', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->nullable()->unique(); // generated on approval
            $t->string('contact_name');
            $t->string('company_name');
            $t->string('business_type', 60)->nullable();
            $t->string('email');
            $t->string('mobile', 20);
            $t->string('website')->nullable();
            $t->string('address')->nullable();
            $t->string('city', 100)->nullable();
            $t->string('state', 100)->nullable();
            $t->string('state_code', 2)->nullable();
            $t->string('pin_code', 10)->nullable();
            $t->string('country', 80)->default('India');
            $t->boolean('gst_registered')->default(false);
            $t->string('gstin', 15)->nullable();
            $t->text('pan')->nullable(); // encrypted
            $t->string('expected_volume', 60)->nullable();
            $t->text('reason_for_joining')->nullable();
            // pending_verification, pending_approval, approved, active, suspended, rejected, terminated
            $t->string('status', 25)->default('pending_approval')->index();
            $t->boolean('commission_enabled')->default(true);   // Model A
            $t->boolean('wallet_enabled')->default(false);      // Model B — needs legal/tax approval
            $t->boolean('renewal_commission_enabled')->default(true);
            $t->foreignId('reseller_pricing_profile_id')->nullable()->constrained()->nullOnDelete();
            $t->text('rejection_reason')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });

        Schema::create('reseller_users', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reseller_id')->constrained();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->string('role', 20)->default('owner');
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('reseller_customer_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reseller_id')->constrained();
            $t->foreignId('business_account_id')->constrained();
            $t->string('source', 20); // referral_link, referral_code, reseller_onboarding, admin
            $t->timestamp('attributed_at');
            $t->timestamp('ends_at')->nullable();
            $t->boolean('is_current')->default(true);
            $t->timestamps();
            $t->index(['business_account_id', 'is_current']);
        });

        Schema::create('reseller_customer_transfer_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_account_id')->constrained();
            $t->unsignedBigInteger('from_reseller_id')->nullable();
            $t->unsignedBigInteger('to_reseller_id')->nullable();
            $t->foreignId('admin_id')->constrained();
            $t->text('reason');
            $t->timestamps();
        });

        Schema::create('reseller_referral_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reseller_id')->constrained();
            $t->string('type', 20); // click, signup, rejected_self, rejected_existing
            $t->foreignId('business_account_id')->nullable()->constrained();
            $t->string('ip_hash', 64)->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('reseller_plan_prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reseller_pricing_profile_id')->constrained()->cascadeOnDelete();
            $t->string('item_type', 20); // plan, ai_package, physical_product
            $t->unsignedBigInteger('item_id');
            $t->unsignedBigInteger('wholesale_price'); // paise, GST-inclusive
            $t->unsignedBigInteger('max_resale_price')->nullable();
            $t->unsignedInteger('min_quantity')->default(1);
            $t->date('effective_from');
            $t->date('effective_to')->nullable();
            $t->timestamps();
        });

        Schema::create('reseller_commission_rules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reseller_id')->nullable()->constrained(); // null = global default
            // subscription_new, subscription_renewal, additional_qr, ai_package, acrylic_stand
            $t->string('item_type', 30);
            $t->unsignedBigInteger('plan_id')->nullable();
            $t->string('calc_type', 10); // percent, fixed
            $t->decimal('value', 10, 2); // percent or rupees
            $t->boolean('deduct_gateway_fees')->default(false);
            $t->boolean('is_active')->default(false); // requires admin activation
            $t->timestamp('approved_at')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamps();
        });

        Schema::create('reseller_payout_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reseller_id')->unique()->constrained();
            $t->text('account_holder')->nullable();
            $t->text('bank_name')->nullable();
            $t->text('account_number')->nullable(); // encrypted
            $t->text('ifsc')->nullable();
            $t->text('upi_id')->nullable();
            $t->boolean('verified')->default(false);
            $t->timestamps();
        });

        Schema::create('reseller_payout_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reseller_id')->constrained();
            $t->unsignedBigInteger('gross_amount');
            $t->unsignedBigInteger('gst_amount')->default(0);
            $t->unsignedBigInteger('tds_amount')->default(0);
            $t->bigInteger('adjustment_amount')->default(0);
            $t->bigInteger('net_amount')->default(0);
            // requested, under_review, approved, processing, paid, failed, rejected, cancelled
            $t->string('status', 20)->default('requested');
            $t->string('payment_reference')->nullable();
            $t->text('notes')->nullable();
            $t->unsignedBigInteger('processed_by')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::create('reseller_commission_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reseller_id')->constrained();
            $t->foreignId('business_account_id')->nullable()->constrained();
            $t->unsignedBigInteger('order_id')->nullable();
            $t->unsignedBigInteger('order_item_id')->nullable();
            $t->unsignedBigInteger('refund_id')->nullable();
            $t->unsignedBigInteger('parent_id')->nullable(); // reversal points at its earning
            $t->string('entry_type', 15); // earning, reversal, adjustment
            $t->bigInteger('basis_amount')->default(0);
            $t->json('rule_snapshot')->nullable();
            $t->bigInteger('amount'); // signed paise
            // pending, on_hold, approved, available, payout_requested, processing, paid, reversed, rejected
            $t->string('status', 20)->default('pending');
            $t->timestamp('hold_until')->nullable();
            $t->foreignId('reseller_payout_request_id')->nullable()->constrained()->nullOnDelete();
            $t->string('dedupe_key', 80)->unique(); // blocks duplicate earnings from repeated webhooks
            $t->timestamps();
            $t->index(['reseller_id', 'status']);
        });

        Schema::create('reseller_wallet_transactions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('reseller_id')->constrained();
            $t->string('direction', 6); // credit, debit
            $t->unsignedBigInteger('amount');
            $t->bigInteger('balance_after');
            $t->string('type', 20); // topup, purchase, refund, adjustment
            $t->string('status', 12)->default('confirmed');
            $t->nullableMorphs('reference');
            $t->string('idempotency_key', 80)->unique();
            $t->text('reason')->nullable();
            $t->unsignedBigInteger('admin_id')->nullable();
            $t->string('supporting_reference')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('reseller_marketing_materials', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('type', 30); // brochure, presentation, video, demo_link, screenshot, creative, whatsapp_template, email_template, pitch, faq
            $t->text('description')->nullable();
            $t->string('file_path')->nullable();
            $t->string('url')->nullable();
            $t->longText('template_body')->nullable(); // supports {{referral_link}}
            $t->foreignId('industry_id')->nullable()->constrained()->nullOnDelete();
            $t->boolean('is_published')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['reseller_marketing_materials', 'reseller_wallet_transactions', 'reseller_commission_transactions',
            'reseller_payout_requests', 'reseller_payout_profiles', 'reseller_commission_rules', 'reseller_plan_prices',
            'reseller_referral_events', 'reseller_customer_transfer_logs', 'reseller_customer_assignments', 'reseller_users',
            'resellers', 'reseller_pricing_profiles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
