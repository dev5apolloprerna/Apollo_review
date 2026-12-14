<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. feedback_sessions.customer_name — the end customer's (optional) name, typed on the QR page before the review
 *    options. The AI review is written in their voice and signed with their first name.
 * 3. An active custom "review_generation" prompt that still tells the AI to follow the question order is replaced
 *    by a new version with the new, human-style default (the old version stays in AI Management history).
 * 2. Deleting a business profile now removes all of its data (QR campaigns, questions, feedback, answers, reviews,
 *    events). Print orders and their approved designs are financial records and are kept, so their link to the
 *    deleted QR campaign must be able to become empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('feedback_sessions', 'customer_name')) {
            Schema::table('feedback_sessions', function (Blueprint $t) {
                $t->string('customer_name', 80)->nullable()->after('language');
            });
        }
        foreach (['approved_print_designs', 'physical_orders'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'review_campaign_id')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->unsignedBigInteger('review_campaign_id')->nullable()->change();
                });
            }
        }
        if (Schema::hasTable('ai_prompt_versions')) {
            $active = DB::table('ai_prompt_versions')->where('purpose', 'review_generation')->where('is_active', true)->orderByDesc('version')->first();
            if ($active && preg_match('/sequence|same order|order as the questions/i', (string) $active->system_prompt)) {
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
        if (Schema::hasColumn('feedback_sessions', 'customer_name')) {
            Schema::table('feedback_sessions', function (Blueprint $t) {
                $t->dropColumn('customer_name');
            });
        }
    }
};
