<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Country code for mobile numbers (signup, account settings, reseller "Add customer", WhatsApp share).
 * - users.country_code (default 91): existing users stay India.
 * - whatsapp_clients.country_code (default 91); mobile widened from 10 to 15 digits for other countries;
 *   the unique key becomes (business, country code, mobile).
 * Nothing is deleted. Safe to run again, and safe after database/sql/upgrade_2026_12_21_country_codes.sql.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'country_code')) {
            Schema::table('users', fn (Blueprint $t) => $t->string('country_code', 4)->default('91')->after('mobile'));
        }
        if (! Schema::hasColumn('whatsapp_clients', 'country_code')) {
            Schema::table('whatsapp_clients', fn (Blueprint $t) => $t->string('country_code', 4)->default('91')->after('name'));
        }
        Schema::table('whatsapp_clients', fn (Blueprint $t) => $t->string('mobile', 15)->change());
        if (! $this->hasIndex('whatsapp_clients', 'wa_clients_account_cc_mobile_unique')) {
            Schema::table('whatsapp_clients', fn (Blueprint $t) => $t->unique(['business_account_id', 'country_code', 'mobile'], 'wa_clients_account_cc_mobile_unique'));
        }
        // The old (business, mobile) key has one of two names depending on how the table was created.
        foreach (['wa_clients_account_mobile_unique', 'whatsapp_clients_business_account_id_mobile_unique'] as $old) {
            if ($this->hasIndex('whatsapp_clients', $old)) {
                Schema::table('whatsapp_clients', fn (Blueprint $t) => $t->dropUnique($old));
            }
        }
    }

    public function down(): void
    {
        // Only possible while every client is an Indian (10-digit) number.
        if ($this->hasIndex('whatsapp_clients', 'wa_clients_account_cc_mobile_unique')) {
            Schema::table('whatsapp_clients', fn (Blueprint $t) => $t->dropUnique('wa_clients_account_cc_mobile_unique'));
        }
        if (! $this->hasIndex('whatsapp_clients', 'wa_clients_account_mobile_unique')) {
            Schema::table('whatsapp_clients', fn (Blueprint $t) => $t->unique(['business_account_id', 'mobile'], 'wa_clients_account_mobile_unique'));
        }
        Schema::table('whatsapp_clients', fn (Blueprint $t) => $t->dropColumn('country_code'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('country_code'));
    }

    private function hasIndex(string $table, string $name): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn ($i) => $i['name'] === $name);
    }
};
