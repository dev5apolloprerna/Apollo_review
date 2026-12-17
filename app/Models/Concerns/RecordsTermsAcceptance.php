<?php

namespace App\Models\Concerns;

use Illuminate\Http\Request;

/** Terms & Conditions proof on a login (users and reseller_users): date/time, IP address and browser. */
trait RecordsTermsAcceptance
{
    public function recordTermsAcceptance(Request $request): void
    {
        $this->forceFill([
            'terms_accepted_at' => now(),
            'terms_accepted_ip' => $request->ip(),
            'terms_accepted_user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ])->save();
    }

    public function hasAcceptedTerms(): bool
    {
        return $this->terms_accepted_at !== null;
    }
}
