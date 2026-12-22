<?php

use App\Models\PolicyPage;
use App\Services\PolicyService;
use App\Support\PolicyDrafts;
use Illuminate\Database\Migrations\Migration;

/**
 * Revised refund policy (21 Dec 2026): no refund, because every new business gets a free trial.
 * Published as a NEW version; older versions are kept as the record of what was shown before.
 * Nobody is asked to accept it again. Same as database/sql/upgrade_2026_12_21b_refund_policy.sql (use one of the two).
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = PolicyPage::where('slug', 'refund-and-cancellation-policy')->first();
        if (! $page || str_contains((string) $page->currentVersion?->content, 'Because of this free trial')) {
            return; // new installation (seeded later) or already published by the SQL file
        }
        app(PolicyService::class)->publishVersion($page, PolicyDrafts::renderForPublishing('refund-and-cancellation-policy'), now()->toDateString(), false);
        $page->update(['is_published' => true, 'show_in_footer' => true]);
    }

    public function down(): void
    {
        // Published versions are permanent records. Publish another version in Admin instead.
    }
};
