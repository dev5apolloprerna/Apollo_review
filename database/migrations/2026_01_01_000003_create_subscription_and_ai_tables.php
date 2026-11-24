<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_categories', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40); // saas, additional_qr, ai_allowance, extension, acrylic_stand, shipping, reseller_wholesale, reseller_commission
            $t->string('name');
            $t->string('hsn_sac', 12)->nullable();
            $t->decimal('gst_rate', 5, 2);
            $t->boolean('is_inclusive')->default(true);
            $t->date('effective_from');
            $t->date('effective_to')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['code', 'effective_from']);
        });

        Schema::create('subscription_plans', function (Blueprint $t) {
            $t->id();
            $t->string('code', 40)->unique();
            $t->string('name');
            $t->text('description')->nullable();
            $t->string('kind', 20)->default('standard'); // standard, additional_qr
            $t->unsignedBigInteger('regular_price'); // paise
            $t->unsignedBigInteger('offer_price')->nullable();
            $t->string('currency', 3)->default('INR');
            $t->string('tax_category_code', 40)->default('saas');
            $t->boolean('price_includes_gst')->default(true);
            $t->unsignedInteger('duration');
            $t->string('duration_unit', 10)->default('day');
            $t->unsignedInteger('qr_allowance')->default(1);
            $t->unsignedInteger('profile_allowance')->default(1);
            $t->unsignedInteger('ai_allowance');
            $t->unsignedInteger('question_generation_allowance')->default(10);
            $t->unsignedInteger('regeneration_allowance')->default(2); // per feedback session
            $t->string('usage_reset', 10)->default('term'); // term, monthly
            $t->json('features')->nullable();
            $t->boolean('auto_renew_eligible')->default(true);
            $t->boolean('reseller_eligible')->default(true);
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $t->boolean('is_public')->default(true);
            $t->timestamp('offer_starts_at')->nullable();
            $t->timestamp('offer_ends_at')->nullable();
            $t->unsignedInteger('offer_customer_limit')->nullable();
            $t->unsignedInteger('offer_customers_used')->default(0);
            $t->string('razorpay_plan_id')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_account_id')->constrained();
            $t->foreignId('review_campaign_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('subscription_plan_id')->nullable()->constrained();
            $t->json('plan_snapshot')->nullable(); // immutable commercial terms at purchase
            $t->boolean('is_trial')->default(false);
            $t->string('status', 20); // pending_payment, trial, active, payment_failed, grace_period, expired, suspended, cancelled
            $t->string('source', 20)->default('direct'); // direct, reseller_wallet, complimentary, trial
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('expires_at')->nullable()->index();
            $t->timestamp('grace_ends_at')->nullable();
            $t->unsignedInteger('ai_allowance')->default(0);
            $t->unsignedInteger('ai_used')->default(0);
            $t->unsignedInteger('ai_reserved')->default(0);
            $t->timestamp('usage_period_started_at')->nullable();
            $t->boolean('auto_renew')->default(false);
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
            $t->index(['business_account_id', 'status']);
        });

        Schema::create('subscription_extensions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_id')->constrained();
            $t->foreignId('admin_id')->nullable()->constrained();
            $t->string('extension_type', 20); // complimentary, paid
            $t->string('mode', 20); // days, months, until_date
            $t->timestamp('previous_expires_at')->nullable();
            $t->timestamp('new_expires_at');
            $t->unsignedInteger('previous_ai_allowance');
            $t->unsignedInteger('new_ai_allowance');
            $t->text('reason');
            $t->string('payment_reference')->nullable();
            $t->string('mandate_resolution')->nullable();
            $t->timestamps();
        });

        Schema::create('complimentary_entitlements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_account_id')->constrained();
            $t->foreignId('admin_id')->nullable()->constrained();
            $t->string('type', 30); // ai_credits, qr_campaign, subscription, trial_extension
            $t->foreignId('subscription_id')->nullable()->constrained();
            $t->unsignedInteger('quantity')->default(0);
            $t->unsignedInteger('days')->nullable();
            $t->text('reason');
            $t->boolean('consumed')->default(false); // for qr_campaign grants
            $t->timestamps();
        });

        Schema::create('payment_mandates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_id')->constrained();
            $t->string('gateway', 20)->default('razorpay');
            $t->string('gateway_customer_id')->nullable();
            $t->string('gateway_subscription_id')->unique();
            $t->unsignedBigInteger('authorized_amount');
            $t->string('billing_interval', 20);
            $t->timestamp('next_billing_at')->nullable();
            $t->string('status', 20); // created, authenticated, active, halted, cancelled, completed
            $t->timestamps();
        });

        Schema::create('ai_model_rates', function (Blueprint $t) {
            $t->id();
            $t->string('model', 80);
            $t->decimal('input_per_million_usd', 10, 4);
            $t->decimal('output_per_million_usd', 10, 4);
            $t->decimal('usd_inr', 8, 4)->default(84);
            $t->date('effective_from');
            $t->timestamps();
        });

        Schema::create('ai_prompt_versions', function (Blueprint $t) {
            $t->id();
            $t->string('purpose', 30); // question_generation, review_generation, translation
            $t->unsignedInteger('version');
            $t->longText('system_prompt');
            $t->boolean('is_active')->default(false);
            $t->timestamps();
            $t->unique(['purpose', 'version']);
        });

        Schema::create('ai_usage_reservations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('subscription_id')->constrained();
            $t->foreignId('feedback_session_id')->nullable()->constrained()->nullOnDelete();
            $t->string('idempotency_key', 64)->unique();
            $t->string('status', 12)->default('reserved'); // reserved, consumed, released
            $t->timestamps();
        });

        Schema::create('ai_usage_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_account_id')->nullable()->constrained();
            $t->foreignId('business_profile_id')->nullable()->constrained();
            $t->foreignId('review_campaign_id')->nullable()->constrained();
            $t->string('request_type', 30);
            $t->string('model', 80);
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->decimal('estimated_cost_inr', 12, 6)->default(0);
            $t->decimal('actual_cost_inr', 12, 6)->nullable();
            $t->string('status', 12); // success, failed
            $t->boolean('is_regeneration')->default(false);
            $t->unsignedInteger('duration_ms')->default(0);
            $t->string('error_code', 60)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('ai_allowance_packages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedInteger('generations');
            $t->unsignedBigInteger('price'); // paise, GST-inclusive by default
            $t->boolean('is_active')->default(true);
            $t->boolean('reseller_eligible')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ai_allowance_packages', 'ai_usage_logs', 'ai_usage_reservations', 'ai_prompt_versions', 'ai_model_rates',
            'payment_mandates', 'complimentary_entitlements', 'subscription_extensions', 'subscriptions',
            'subscription_plans', 'tax_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
