<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_products', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->text('description')->nullable();
            $t->json('images')->nullable();
            $t->json('specifications')->nullable();
            $t->unsignedBigInteger('regular_price');
            $t->unsignedBigInteger('offer_price')->nullable();
            $t->unsignedBigInteger('manufacturing_cost')->default(0);
            $t->unsignedBigInteger('packaging_cost')->default(0);
            $t->unsignedBigInteger('handling_cost')->default(0);
            $t->string('tax_category_code', 40)->default('acrylic_stand');
            $t->unsignedBigInteger('shipping_charge')->default(0); // per order, GST-inclusive
            $t->unsignedInteger('min_quantity')->default(1);
            $t->unsignedInteger('max_quantity')->default(10);
            $t->boolean('is_available')->default(true);
            $t->string('design_template', 60)->default('classic');
            $t->boolean('reseller_eligible')->default(true);
            $t->string('dispatch_estimate')->nullable();
            $t->timestamps();
        });

        Schema::create('approved_print_designs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('review_campaign_id')->constrained();
            $t->json('snapshot'); // business name, logo path, qr url, template, headline
            $t->string('artwork_path')->nullable(); // print-ready PDF
            $t->timestamp('approved_at');
            $t->timestamps();
        });

        Schema::create('physical_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained();
            $t->foreignId('physical_product_id')->constrained();
            $t->foreignId('review_campaign_id')->constrained();
            $t->foreignId('approved_print_design_id')->constrained();
            $t->unsignedInteger('quantity');
            // payment_pending, payment_confirmed, order_received, design_approved, printing, quality_check, packed,
            // dispatched, delivered, cancelled, refund_requested, partially_refunded, refunded
            $t->string('status', 25)->default('payment_pending')->index();
            $t->json('shipping_address');
            $t->timestamps();
        });

        Schema::create('shipments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('physical_order_id')->constrained();
            $t->string('courier')->nullable();
            $t->string('tracking_number')->nullable();
            $t->string('tracking_url', 500)->nullable();
            $t->date('dispatched_on')->nullable();
            $t->date('estimated_delivery')->nullable();
            $t->date('delivered_on')->nullable();
            $t->unsignedBigInteger('shipping_cost')->default(0); // our actual courier cost
            $t->timestamps();
        });

        Schema::create('blog_categories', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->timestamps();
        });

        Schema::create('blogs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('blog_category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->longText('content');
            $t->json('tags')->nullable();
            $t->string('featured_image')->nullable();
            $t->string('author')->nullable();
            $t->string('seo_title')->nullable();
            $t->string('meta_description', 300)->nullable();
            $t->string('canonical_url')->nullable();
            $t->string('og_image')->nullable();
            $t->string('status', 15)->default('draft'); // draft, scheduled, published, unpublished, archived
            $t->timestamp('published_at')->nullable()->index();
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60)->unique(); // home, about, features, how_it_works, reseller_program, contact, footer, seo
            $t->string('title')->nullable();
            $t->json('content'); // structured sections
            $t->string('seo_title')->nullable();
            $t->string('meta_description', 300)->nullable();
            $t->timestamps();
        });

        Schema::create('policy_pages', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->unsignedBigInteger('current_version_id')->nullable();
            $t->boolean('is_published')->default(true);
            $t->boolean('show_in_footer')->default(true);
            $t->boolean('require_customer_signup')->default(false);
            $t->boolean('require_reseller_signup')->default(false);
            $t->boolean('require_checkout')->default(false);
            $t->string('seo_title')->nullable();
            $t->string('meta_description', 300)->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('policy_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('policy_page_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->longText('content');
            $t->date('effective_date');
            $t->boolean('requires_reacceptance')->default(false);
            $t->timestamps();
            $t->unique(['policy_page_id', 'version']);
        });

        Schema::create('policy_acceptances', function (Blueprint $t) {
            $t->id();
            $t->string('user_type', 20); // customer, reseller, admin
            $t->unsignedBigInteger('user_id');
            $t->foreignId('policy_page_id')->constrained();
            $t->foreignId('policy_version_id')->constrained();
            $t->string('context', 30); // signup, reseller_signup, checkout, reacceptance
            $t->string('ip', 45)->nullable();
            $t->timestamp('accepted_at');
            $t->index(['user_type', 'user_id']);
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('question');
            $t->text('answer');
            $t->string('audience', 20)->default('general'); // general, reseller, pricing
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('business')->nullable();
            $t->text('quote');
            $t->boolean('is_verified')->default(false); // only verified, genuine testimonials are shown
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('contact_enquiries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->string('mobile', 20)->nullable();
            $t->string('subject')->nullable();
            $t->text('message');
            $t->string('status', 15)->default('new');
            $t->timestamps();
        });

        Schema::create('notification_templates', function (Blueprint $t) {
            $t->id();
            $t->string('key', 60)->unique();
            $t->string('audience', 15); // customer, reseller, admin
            $t->string('subject');
            $t->longText('body'); // supports {{variables}}
            $t->json('channels'); // ["mail","database"]
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('notification_logs', function (Blueprint $t) {
            $t->id();
            $t->string('template_key', 60);
            $t->string('dedupe_key', 120)->unique(); // prevents duplicate notifications
            $t->string('recipient');
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('support_tickets', function (Blueprint $t) {
            $t->id();
            $t->string('requester_type', 20); // customer, reseller
            $t->unsignedBigInteger('requester_id');
            $t->string('subject');
            $t->string('status', 15)->default('open'); // open, pending, resolved, closed
            $t->string('priority', 10)->default('normal');
            $t->timestamps();
            $t->index(['requester_type', 'requester_id']);
        });

        Schema::create('support_ticket_messages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('support_ticket_id')->constrained()->cascadeOnDelete();
            $t->string('author_type', 20);
            $t->unsignedBigInteger('author_id');
            $t->text('body');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['support_ticket_messages', 'support_tickets', 'notification_logs', 'notification_templates',
            'contact_enquiries', 'testimonials', 'faqs', 'policy_acceptances', 'policy_versions', 'policy_pages', 'pages',
            'blogs', 'blog_categories', 'shipments', 'physical_orders', 'approved_print_designs', 'physical_products'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
