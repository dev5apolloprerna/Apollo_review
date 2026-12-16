<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Continue with Google" replaces the customer signup form, and customers manage their Google Business Profile reviews
 * from the panel (list reviews, AI-written SEO-friendly reply, post the reply to Google).
 *
 *  users.google_id / avatar_url  → the Google identity used to sign in (password stays nullable).
 *  google_accounts               → each Google account a business has connected (OAuth tokens, encrypted). One business
 *                                  account can connect several Google accounts.
 *  google_locations              → the Business Profiles (locations) under those Google accounts. Several per account.
 *  google_reviews                → the reviews of each location, synced from Google, with the owner reply and the AI draft.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'google_id')) {
                $t->string('google_id', 64)->nullable()->unique()->after('email');
            }
            if (! Schema::hasColumn('users', 'avatar_url')) {
                $t->string('avatar_url', 500)->nullable()->after('google_id');
            }
        });

        Schema::create('google_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_account_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // who connected it
            $t->string('google_id', 64);                    // OpenID "sub"
            $t->string('email');
            $t->string('name')->nullable();
            $t->string('avatar_url', 500)->nullable();
            $t->text('access_token');                       // encrypted (model cast)
            $t->text('refresh_token')->nullable();          // encrypted (model cast)
            $t->timestamp('token_expires_at')->nullable();
            $t->text('scopes')->nullable();
            $t->string('status', 20)->default('active');    // active, reconnect_required
            $t->string('last_error', 500)->nullable();
            $t->timestamp('locations_synced_at')->nullable();
            $t->timestamps();
            $t->unique(['business_account_id', 'google_id']);
        });

        Schema::create('google_locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_account_id')->constrained()->cascadeOnDelete();
            $t->foreignId('google_account_id')->constrained()->cascadeOnDelete();
            $t->foreignId('business_profile_id')->nullable()->constrained()->nullOnDelete(); // optional link to a QR business profile
            $t->string('account_name', 100);                // "accounts/123"
            $t->string('location_name', 100);               // "locations/456"
            $t->string('title');
            $t->string('address', 500)->nullable();
            $t->string('city', 100)->nullable();
            $t->string('category', 150)->nullable();
            $t->string('place_id', 100)->nullable();
            $t->string('review_url', 500)->nullable();      // "write a review" link
            $t->string('maps_url', 500)->nullable();
            $t->boolean('is_enabled')->default(true);       // shown in the review list and synced
            $t->decimal('average_rating', 2, 1)->nullable();
            $t->unsignedInteger('total_review_count')->default(0);
            $t->timestamp('last_synced_at')->nullable();
            $t->string('sync_error', 500)->nullable();
            $t->timestamps();
            $t->unique(['google_account_id', 'location_name']);
            $t->index(['business_account_id', 'is_enabled']);
        });

        Schema::create('google_reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_account_id')->constrained()->cascadeOnDelete();
            $t->foreignId('google_location_id')->constrained()->cascadeOnDelete();
            $t->string('review_id', 191);
            $t->string('review_name', 300);                 // "accounts/1/locations/2/reviews/XYZ" — used for the reply call
            $t->string('reviewer_name')->nullable();
            $t->string('reviewer_photo_url', 500)->nullable();
            $t->boolean('is_anonymous')->default(false);
            $t->unsignedTinyInteger('star_rating')->nullable(); // 1–5
            $t->text('comment')->nullable();
            $t->timestamp('review_created_at')->nullable();
            $t->timestamp('review_updated_at')->nullable();
            $t->boolean('has_reply')->default(false);
            $t->text('reply_comment')->nullable();
            $t->timestamp('reply_updated_at')->nullable();
            $t->string('replied_via', 10)->nullable();      // google (replied outside this app), app
            $t->foreignId('replied_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('ai_reply_draft')->nullable();
            $t->timestamp('ai_draft_generated_at')->nullable();
            $t->unsignedInteger('ai_draft_count')->default(0);
            $t->timestamps();
            $t->unique(['google_location_id', 'review_id']);
            $t->index(['business_account_id', 'has_reply']);
            $t->index(['google_location_id', 'review_created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_reviews');
        Schema::dropIfExists('google_locations');
        Schema::dropIfExists('google_accounts');
        Schema::table('users', function (Blueprint $t) {
            if (Schema::hasColumn('users', 'google_id')) {
                $t->dropUnique(['google_id']);
                $t->dropColumn('google_id');
            }
            if (Schema::hasColumn('users', 'avatar_url')) {
                $t->dropColumn('avatar_url');
            }
        });
    }
};
