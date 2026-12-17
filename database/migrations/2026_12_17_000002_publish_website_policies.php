<?php

use App\Models\PolicyPage;
use App\Services\PolicyService;
use App\Support\PolicyDrafts;
use Illuminate\Database\Migrations\Migration;

/** Puts the approved Terms, Privacy Policy and no-refund policy on the website as new versions. Older versions are kept. */
return new class extends Migration
{
    public function up(): void
    {
        // Resellers are asked to accept the new Terms and Privacy Policy again; the refund policy is not part of their acceptance.
        foreach (['terms-and-conditions' => true, 'privacy-policy' => true, 'refund-and-cancellation-policy' => false] as $slug => $askAgain) {
            // A new installation has no policy pages yet at this point; they are created by the seeder.
            if ($page = PolicyPage::where('slug', $slug)->first()) {
                app(PolicyService::class)->publishVersion($page, PolicyDrafts::renderForPublishing($slug), now()->toDateString(), $askAgain);
                $page->update(['is_published' => true, 'show_in_footer' => true]);
            }
        }
    }

    public function down(): void
    {
        // Published versions are permanent records of what users accepted. Publish another version in Admin instead.
    }
};
