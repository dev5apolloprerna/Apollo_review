<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 1. users: when, from which IP and with which browser the customer accepted the Terms & Conditions.
 * 2. policy_acceptances: browser (user agent) next to the IP + date/time already stored per policy.
 * 3. feedback_sessions: owner_notified_at, so the "new review received" email is sent exactly once.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'terms_accepted_at')) {
                $table->timestamp('terms_accepted_at')->nullable();
            }
            if (! Schema::hasColumn('users', 'terms_accepted_ip')) {
                $table->string('terms_accepted_ip', 45)->nullable();
            }
            if (! Schema::hasColumn('users', 'terms_accepted_user_agent')) {
                $table->string('terms_accepted_user_agent', 500)->nullable();
            }
        });

        if (Schema::hasTable('policy_acceptances') && ! Schema::hasColumn('policy_acceptances', 'user_agent')) {
            Schema::table('policy_acceptances', function (Blueprint $table) {
                $table->string('user_agent', 500)->nullable();
            });
        }

        if (! Schema::hasColumn('feedback_sessions', 'owner_notified_at')) {
            Schema::table('feedback_sessions', function (Blueprint $table) {
                $table->timestamp('owner_notified_at')->nullable()->index();
            });
        }

        // Existing customers who already accepted the policies at signup keep that record (earliest acceptance).
        if (Schema::hasTable('policy_acceptances')) {
            $rows = DB::table('policy_acceptances')
                ->where('user_type', 'customer')
                ->orderBy('accepted_at')
                ->get(['user_id', 'ip', 'accepted_at'])
                ->unique('user_id');
            foreach ($rows as $row) {
                DB::table('users')->where('id', $row->user_id)->whereNull('terms_accepted_at')
                    ->update(['terms_accepted_at' => $row->accepted_at, 'terms_accepted_ip' => $row->ip]);
            }
        }

        // Old feedback must not trigger a flood of "new review" emails after deploying.
        DB::table('feedback_sessions')->whereNull('owner_notified_at')->whereNotNull('completed_at')
            ->update(['owner_notified_at' => DB::raw('completed_at')]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['terms_accepted_at', 'terms_accepted_ip', 'terms_accepted_user_agent']);
        });
        if (Schema::hasColumn('policy_acceptances', 'user_agent')) {
            Schema::table('policy_acceptances', fn (Blueprint $table) => $table->dropColumn('user_agent'));
        }
        Schema::table('feedback_sessions', function (Blueprint $table) {
            $table->dropIndex(['owner_notified_at']);
            $table->dropColumn('owner_notified_at');
        });
    }
};
