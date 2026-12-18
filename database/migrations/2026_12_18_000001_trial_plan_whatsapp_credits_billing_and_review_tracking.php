<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * 18 Dec 2026 updates. Safe to run again, and safe after database/sql/upgrade_2026_12_18_trial_plans_tracking.sql.
 *
 * 1. subscription_plans.whatsapp_messages: WhatsApp messages included in a plan (Admin → Plans).
 * 2. whatsapp_package_purchases: also holds free balances (source = trial / plan). grant_key is unique, so a
 *    payment callback or trial activation that runs twice never adds credits twice. Package / order columns become
 *    optional because a free trial balance has no order.
 * 3. billing_profiles.contact_name: contact person on the billing details and invoices.
 * 4. WhatsApp review tracking: a unique GUID per WhatsApp message (review_guid), its review status, and the
 *    feedback session that completed it (feedback_sessions.whatsapp_message_id links back).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->columns('subscription_plans', [
            'whatsapp_messages' => fn (Blueprint $t) => $t->unsignedInteger('whatsapp_messages')->default(0),
        ]);

        $this->columns('whatsapp_package_purchases', [
            'source' => fn (Blueprint $t) => $t->string('source', 10)->default('package'), // package, trial, plan
            'grant_key' => fn (Blueprint $t) => $t->string('grant_key', 60)->nullable(), // trial:<account>, plan:<order item>
            'subscription_id' => fn (Blueprint $t) => $t->unsignedBigInteger('subscription_id')->nullable(),
        ]);
        if (! $this->hasIndex('whatsapp_package_purchases', 'wa_purchases_grant_key_unique')) {
            Schema::table('whatsapp_package_purchases', fn (Blueprint $t) => $t->unique('grant_key', 'wa_purchases_grant_key_unique'));
        }
        Schema::table('whatsapp_package_purchases', function (Blueprint $t) {
            $t->unsignedBigInteger('whatsapp_package_id')->nullable()->change();
            $t->unsignedBigInteger('order_id')->nullable()->change();
            $t->unsignedBigInteger('order_item_id')->nullable()->change();
        });

        $this->columns('billing_profiles', [
            'contact_name' => fn (Blueprint $t) => $t->string('contact_name', 120)->nullable(),
        ]);

        $this->columns('whatsapp_messages', [
            'review_guid' => fn (Blueprint $t) => $t->char('review_guid', 36)->nullable(),
            'review_status' => fn (Blueprint $t) => $t->string('review_status', 10)->nullable(), // pending, completed; empty = not tracked (direct Google)
            'review_opened_at' => fn (Blueprint $t) => $t->timestamp('review_opened_at')->nullable(),
            'review_submitted_at' => fn (Blueprint $t) => $t->timestamp('review_submitted_at')->nullable(),
            'feedback_session_id' => fn (Blueprint $t) => $t->unsignedBigInteger('feedback_session_id')->nullable(),
        ]);
        // Messages sent before this update get their own GUID too; AI review links start as "pending".
        DB::table('whatsapp_messages')->whereNull('review_guid')->orderBy('id')->select('id', 'review_type')->chunkById(500, function ($rows) {
            foreach ($rows as $r) {
                DB::table('whatsapp_messages')->where('id', $r->id)->update(['review_guid' => (string) Str::uuid(), 'review_status' => $r->review_type === 'ai' ? 'pending' : null]);
            }
        });
        if (! $this->hasIndex('whatsapp_messages', 'wa_messages_review_guid_unique')) {
            Schema::table('whatsapp_messages', fn (Blueprint $t) => $t->unique('review_guid', 'wa_messages_review_guid_unique'));
        }
        if (! $this->hasIndex('whatsapp_messages', 'wa_messages_feedback_session_index')) {
            Schema::table('whatsapp_messages', fn (Blueprint $t) => $t->index('feedback_session_id', 'wa_messages_feedback_session_index'));
        }

        $this->columns('feedback_sessions', [
            'whatsapp_message_id' => fn (Blueprint $t) => $t->unsignedBigInteger('whatsapp_message_id')->nullable(),
        ]);
        if (! $this->hasIndex('feedback_sessions', 'feedback_sessions_wa_message_index')) {
            Schema::table('feedback_sessions', fn (Blueprint $t) => $t->index('whatsapp_message_id', 'feedback_sessions_wa_message_index'));
        }

    }

    private function columns(string $table, array $columns): void
    {
        foreach ($columns as $name => $add) {
            if (! Schema::hasColumn($table, $name)) {
                Schema::table($table, $add);
            }
        }
    }

    private function hasIndex(string $table, string $name): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn ($i) => strtolower($i['name']) === strtolower($name));
    }

    public function down(): void
    {
        Schema::table('feedback_sessions', function (Blueprint $t) {
            $t->dropIndex('feedback_sessions_wa_message_index');
            $t->dropColumn('whatsapp_message_id');
        });
        Schema::table('whatsapp_messages', function (Blueprint $t) {
            $t->dropUnique('wa_messages_review_guid_unique');
            $t->dropIndex('wa_messages_feedback_session_index');
            $t->dropColumn(['review_guid', 'review_status', 'review_opened_at', 'review_submitted_at', 'feedback_session_id']);
        });
        Schema::table('billing_profiles', fn (Blueprint $t) => $t->dropColumn('contact_name'));
        // Free balances have no order; they are removed so the old NOT NULL columns can come back.
        DB::table('whatsapp_credit_transactions')->whereIn('whatsapp_package_purchase_id', DB::table('whatsapp_package_purchases')->where('source', '!=', 'package')->select('id'))->delete();
        DB::table('whatsapp_package_purchases')->where('source', '!=', 'package')->delete();
        Schema::table('whatsapp_package_purchases', function (Blueprint $t) {
            $t->dropUnique('wa_purchases_grant_key_unique');
            $t->dropColumn(['source', 'grant_key', 'subscription_id']);
        });
        Schema::table('subscription_plans', fn (Blueprint $t) => $t->dropColumn('whatsapp_messages'));
    }
};
