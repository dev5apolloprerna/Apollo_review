<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Automatic review-template selection.
 *
 * question_templates
 *   is_default  – Admin marks a template as THE default for its scope; it is applied automatically to new questionnaires.
 *   category    – optional: only for businesses whose category (profile category, industry category or industry name) matches.
 *   services    – optional: only for businesses offering at least one of these services / products (JSON list of names).
 *
 * questionnaire_versions
 *   question_template_id – the template the draft was built from (null = AI / manual).
 *   template_mode        – null: untouched, 'auto': default applied automatically and not edited since,
 *                          'manual': chosen or edited by the user (never replaced automatically again).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('question_templates', function (Blueprint $t) {
            $t->boolean('is_default')->default(false)->after('is_active');
            $t->string('category', 100)->nullable()->after('industry_id');
            $t->json('services')->nullable()->after('category');
            $t->index(['is_default', 'is_active', 'industry_id'], 'question_templates_default_lookup');
        });

        Schema::table('questionnaire_versions', function (Blueprint $t) {
            // Plain indexed column (no FK): templates are deletable in Admin and old versions must keep working.
            $t->unsignedBigInteger('question_template_id')->nullable()->after('status')->index();
            $t->string('template_mode', 10)->nullable()->after('question_template_id');
        });
    }

    public function down(): void
    {
        Schema::table('questionnaire_versions', function (Blueprint $t) {
            $t->dropIndex(['question_template_id']);
            $t->dropColumn(['question_template_id', 'template_mode']);
        });

        Schema::table('question_templates', function (Blueprint $t) {
            $t->dropIndex('question_templates_default_lookup');
            $t->dropColumn(['is_default', 'category', 'services']);
        });
    }
};
