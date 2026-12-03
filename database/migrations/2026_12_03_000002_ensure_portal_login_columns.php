<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repair migration: makes sure every login column the code uses exists, so "Add customer" from the reseller
 * portal works even on databases where an earlier migration was never run.
 * Safe to run on any database: each column is only added when it is missing (nothing is changed or dropped).
 *
 * Fixes: SQLSTATE[42S22] Unknown column 'must_change_password' in 'field list' (insert into `users`).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->addMissing('users', [
            // Reseller-created customers get an auto-generated password and must change it on first login.
            'must_change_password' => fn (Blueprint $t) => $t->boolean('must_change_password')->default(false),
            'credentials_sent_at' => fn (Blueprint $t) => $t->timestamp('credentials_sent_at')->nullable(),
            // Old-style reseller invitation links.
            'activation_token' => fn (Blueprint $t) => $t->string('activation_token', 64)->nullable()->index(),
            'activation_expires_at' => fn (Blueprint $t) => $t->timestamp('activation_expires_at')->nullable(),
            'mobile_verified_at' => fn (Blueprint $t) => $t->timestamp('mobile_verified_at')->nullable(),
        ]);

        $this->addMissing('reseller_users', [
            'must_change_password' => fn (Blueprint $t) => $t->boolean('must_change_password')->default(false),
            'credentials_sent_at' => fn (Blueprint $t) => $t->timestamp('credentials_sent_at')->nullable(),
        ]);

        $this->addMissing('business_accounts', [
            // The customer can switch off their reseller's access to their setup (Settings → Partner access).
            'reseller_access_allowed' => fn (Blueprint $t) => $t->boolean('reseller_access_allowed')->default(true),
        ]);
    }

    public function down(): void
    {
        // Intentionally empty: these columns belong to the original schema; rolling back this repair must not drop them.
    }

    /** @param array<string,callable(Blueprint):mixed> $columns */
    private function addMissing(string $table, array $columns): void
    {
        if (! Schema::hasTable($table)) {
            return;
        }
        foreach ($columns as $name => $define) {
            if (! Schema::hasColumn($table, $name)) {
                Schema::table($table, fn (Blueprint $t) => $define($t));
            }
        }
    }
};
