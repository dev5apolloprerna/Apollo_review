<?php

use App\Models\PolicyPage;
use App\Services\PolicyService;
use App\Support\PolicyDrafts;
use Illuminate\Database\Migrations\Migration;

/**
 * Publishes every legal page of the footer with full content and dynamic details (21 Dec 2026).
 * The texts are in resources/policies/<slug>.html; {{placeholders}} (company, address, email, trial days, hold period …)
 * are filled in on the website from the current settings (App\Support\PolicyContent).
 * Each page gets a NEW version (older versions stay as records). Only the reseller agreement and reseller terms ask
 * resellers to accept again, because their content is new. Safe to run again: a page already showing this text is skipped.
 * Same as database/sql/upgrade_2026_12_21c_legal_pages.sql (use one of the two).
 */
return new class extends Migration
{
    public const REACCEPT = ['reseller-agreement', 'reseller-terms-and-conditions'];

    public function up(): void
    {
        foreach (PolicyPage::with('currentVersion')->get() as $page) {
            if (! PolicyDrafts::exists($page->slug)) {
                continue;
            }
            $content = clean(PolicyDrafts::template($page->slug));
            if (trim((string) $page->currentVersion?->content) === trim($content)) {
                continue;
            }
            app(PolicyService::class)->publishVersion($page, $content, now()->toDateString(), in_array($page->slug, self::REACCEPT, true));
            $page->update(['is_published' => true, 'show_in_footer' => true]);
        }
    }

    public function down(): void
    {
        // Published versions are permanent records. Publish another version in Admin instead.
    }
};
