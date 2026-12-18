<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional City, State, Country and GST number asked on the signup (free trial) page. Saved on the business account;
 * used to fill new business profiles and the billing details. Safe to run again, and safe after
 * database/sql/upgrade_2026_12_18b_signup_fields.sql.
 */
return new class extends Migration
{
    private const COLUMNS = ['city' => 100, 'state' => 100, 'country' => 80, 'gstin' => 15];

    public function up(): void
    {
        foreach (self::COLUMNS as $name => $length) {
            if (! Schema::hasColumn('business_accounts', $name)) {
                Schema::table('business_accounts', fn (Blueprint $t) => $t->string($name, $length)->nullable());
            }
        }
    }

    public function down(): void
    {
        Schema::table('business_accounts', fn (Blueprint $t) => $t->dropColumn(array_keys(self::COLUMNS)));
    }
};
