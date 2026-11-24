<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('industries', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('category')->nullable();
            $t->text('description')->nullable();
            $t->longText('page_content')->nullable(); // marketing industry-detail page
            $t->string('icon', 60)->nullable();
            $t->json('default_products')->nullable();
            $t->json('default_services')->nullable();
            $t->text('ai_context')->nullable();
            $t->json('supported_languages')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('question_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('industry_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->unsignedInteger('version')->default(1);
            $t->json('questions'); // [{question,type,options,required,allow_other,...}]
            $t->string('language', 5)->default('en');
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('business_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_account_id')->constrained();
            $t->foreignId('industry_id')->nullable()->constrained()->nullOnDelete();
            $t->string('custom_industry')->nullable();
            $t->string('name');
            $t->string('category')->nullable();
            $t->text('description')->nullable();
            $t->string('logo_path')->nullable();
            $t->string('address')->nullable();
            $t->string('city', 100)->nullable();
            $t->string('state', 100)->nullable();
            $t->string('country', 80)->default('India');
            $t->string('website')->nullable();
            $t->string('contact_number', 20)->nullable();
            $t->string('preferred_language', 5)->default('en');
            $t->string('google_review_url', 500)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('business_products_services', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_profile_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10)->default('service'); // product, service
            $t->string('name');
            $t->string('description', 500)->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('review_campaigns', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_account_id')->constrained();
            $t->foreignId('business_profile_id')->constrained();
            $t->string('name');
            $t->string('public_id', 32)->unique(); // permanent, never reassigned
            $t->string('google_review_url', 500)->nullable(); // overrides profile URL
            $t->text('welcome_message')->nullable();
            $t->text('thank_you_message')->nullable();
            $t->string('brand_color', 9)->default('#4f46e5');
            $t->json('languages')->nullable();
            $t->json('ai_settings')->nullable(); // review_length, tone
            $t->unsignedBigInteger('active_questionnaire_version_id')->nullable();
            $t->string('status', 20)->default('draft'); // draft, active, paused, archived
            $t->timestamp('activated_at')->nullable();
            $t->timestamps();
            $t->index(['business_account_id', 'status']);
        });

        Schema::create('campaign_product_service', function (Blueprint $t) {
            $t->foreignId('review_campaign_id')->constrained()->cascadeOnDelete();
            $t->foreignId('business_products_service_id')->constrained('business_products_services')->cascadeOnDelete();
            $t->primary(['review_campaign_id', 'business_products_service_id'], 'cps_primary');
        });

        Schema::create('questionnaire_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('review_campaign_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->string('status', 20)->default('draft'); // draft, published, superseded
            $t->timestamp('published_at')->nullable();
            $t->timestamps();
            $t->unique(['review_campaign_id', 'version']);
        });

        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('questionnaire_version_id')->constrained()->cascadeOnDelete();
            $t->string('title', 300);
            $t->string('type', 30);
            $t->json('options')->nullable();
            $t->string('placeholder')->nullable();
            $t->string('help_text')->nullable();
            $t->boolean('is_required')->default(false);
            $t->boolean('allow_other')->default(false);
            $t->boolean('allow_neutral')->default(false);
            $t->unsignedSmallInteger('min_select')->nullable();
            $t->unsignedSmallInteger('max_select')->nullable();
            $t->unsignedSmallInteger('max_chars')->nullable();
            $t->unsignedTinyInteger('scale')->default(5);
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->string('source', 10)->default('manual'); // ai, manual, template
            $t->timestamps();
        });

        Schema::create('feedback_sessions', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('review_campaign_id')->constrained();
            $t->foreignId('questionnaire_version_id')->nullable()->constrained();
            $t->foreignId('business_products_service_id')->nullable()->constrained('business_products_services')->nullOnDelete();
            $t->string('language', 5)->default('en');
            $t->text('additional_comments')->nullable();
            $t->decimal('sentiment_score', 4, 2)->nullable(); // 0..1, from rating questions
            $t->string('sentiment', 10)->nullable(); // positive, neutral, negative, mixed
            $t->string('ip_hash', 64)->nullable()->index();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('feedback_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('feedback_session_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained();
            $t->json('value');
            $t->string('other_text', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('review_drafts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('feedback_session_id')->constrained()->cascadeOnDelete();
            $t->text('content');
            $t->string('language', 5);
            $t->unsignedTinyInteger('attempt')->default(1);
            $t->timestamps();
        });

        Schema::create('review_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('review_campaign_id')->constrained();
            $t->foreignId('feedback_session_id')->nullable()->constrained()->nullOnDelete();
            // visit, started, completed, ai_requested, ai_success, ai_failed, regenerated, copied, google_click, direct_google_click
            $t->string('type', 30);
            $t->date('event_date');
            $t->timestamp('created_at')->useCurrent();
            $t->index(['review_campaign_id', 'type', 'event_date']);
        });
    }

    public function down(): void
    {
        foreach (['review_events', 'review_drafts', 'feedback_answers', 'feedback_sessions', 'questions', 'questionnaire_versions',
            'campaign_product_service', 'review_campaigns', 'business_products_services', 'business_profiles',
            'question_templates', 'industries'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
