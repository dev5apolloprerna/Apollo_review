<?php

use App\Models\BusinessProfile;
use App\Models\ReviewCampaign;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Pretty QR links: https://<domain>/<business-profile-slug>/<GUID>
 * - business_profiles.slug   e.g. "smile-dental-clinic"
 * - review_campaigns.qr_uuid  e.g. "3f2b8c1e-...", permanent (printed on QR codes)
 * The old /r/<public_id> links keep working and redirect to the new link.
 *
 * Also stores what the customer finally wrote: feedback_sessions.review_text (+ when it was saved / sent to Google).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $t) {
            $t->string('slug', 120)->nullable()->unique()->after('name');
        });
        Schema::table('review_campaigns', function (Blueprint $t) {
            $t->uuid('qr_uuid')->nullable()->unique()->after('public_id');
        });
        Schema::table('feedback_sessions', function (Blueprint $t) {
            $t->text('review_text')->nullable()->after('additional_comments');
            $t->timestamp('review_submitted_at')->nullable()->after('review_text');
            $t->timestamp('google_redirected_at')->nullable()->after('review_submitted_at');
        });

        foreach (DB::table('business_profiles')->whereNull('slug')->orderBy('id')->get(['id', 'name']) as $p) {
            DB::table('business_profiles')->where('id', $p->id)->update(['slug' => BusinessProfile::uniqueSlug($p->name, $p->id)]);
        }
        foreach (DB::table('review_campaigns')->whereNull('qr_uuid')->pluck('id') as $id) {
            DB::table('review_campaigns')->where('id', $id)->update(['qr_uuid' => (string) Str::uuid()]);
        }
    }

    public function down(): void
    {
        Schema::table('feedback_sessions', fn (Blueprint $t) => $t->dropColumn(['review_text', 'review_submitted_at', 'google_redirected_at']));
        Schema::table('review_campaigns', function (Blueprint $t) {
            $t->dropUnique(['qr_uuid']);
            $t->dropColumn('qr_uuid');
        });
        Schema::table('business_profiles', function (Blueprint $t) {
            $t->dropUnique(['slug']);
            $t->dropColumn('slug');
        });
    }
};
