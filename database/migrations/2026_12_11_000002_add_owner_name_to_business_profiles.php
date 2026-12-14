<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * business_profiles.owner_name — the owner / main person of the business (e.g. "Dr. Prerna Parekh").
 * AI reviews mention it naturally ("thanks to Dr. Prerna and the team"). Existing profiles get the name of
 * their account's owner login, so nothing has to be typed again.
 * An active "review_generation" prompt that still asks for a name sign-off or the question order is replaced by a new
 * version with the current default (the old one stays in Admin → AI Management history).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('business_profiles', 'owner_name')) {
            Schema::table('business_profiles', function (Blueprint $t) {
                $t->string('owner_name', 120)->nullable()->after('name');
            });
        }
        foreach (DB::table('business_profiles')->whereNull('owner_name')->get(['id', 'business_account_id']) as $p) {
            $owner = DB::table('users')->where('business_account_id', $p->business_account_id)->orderByRaw("role = 'owner' desc")->orderBy('id')->value('name');
            if ($owner) {
                DB::table('business_profiles')->where('id', $p->id)->update(['owner_name' => mb_substr($owner, 0, 120)]);
            }
        }
        if (Schema::hasTable('ai_prompt_versions')) {
            $active = DB::table('ai_prompt_versions')->where('purpose', 'review_generation')->where('is_active', true)->orderByDesc('version')->first();
            if ($active && preg_match('/sign off on the last line|sequence|same order|order as the questions/i', (string) $active->system_prompt)) {
                DB::table('ai_prompt_versions')->where('purpose', 'review_generation')->update(['is_active' => false]);
                DB::table('ai_prompt_versions')->insert([
                    'purpose' => 'review_generation',
                    'version' => (int) DB::table('ai_prompt_versions')->where('purpose', 'review_generation')->max('version') + 1,
                    'system_prompt' => \App\Services\Ai\Prompts::REVIEW_GENERATION,
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('business_profiles', 'owner_name')) {
            Schema::table('business_profiles', function (Blueprint $t) {
                $t->dropColumn('owner_name');
            });
        }
    }
};
