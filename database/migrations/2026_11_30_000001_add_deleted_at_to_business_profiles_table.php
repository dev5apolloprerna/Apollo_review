<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Business profiles can be deleted (soft delete): history, invoices and feedback stay; the profile disappears from every list. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('business_profiles', 'deleted_at')) {
            Schema::table('business_profiles', function (Blueprint $table) {
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('business_profiles', 'deleted_at')) {
            Schema::table('business_profiles', function (Blueprint $table) {
                $table->dropSoftDeletes();
            });
        }
    }
};
