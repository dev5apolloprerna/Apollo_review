<?php

namespace App\Models\Concerns;

use App\Mail\TermsAcceptedMail;
use App\Models\PolicyPage;
use App\Models\ResellerUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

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

        // Confirmation email to the customer / reseller, with a copy (CC) to config('apollo.terms_acceptance_cc').
        // Sent after the database change is saved; a mail problem never stops the signup or login.
        DB::afterCommit(fn () => $this->sendTermsAcceptedMail());
    }

    public function hasAcceptedTerms(): bool
    {
        return $this->terms_accepted_at !== null;
    }

    public function sendTermsAcceptedMail(): void
    {
        if (! $this->email) {
            return;
        }
        try {
            $reseller = $this instanceof ResellerUser;
            $policies = PolicyPage::requiredFor($reseller ? 'reseller_signup' : 'signup')->load('currentVersion')
                ->map(fn ($p) => ['title' => $p->title, 'version' => $p->currentVersion?->version ? (string) $p->currentVersion->version : null, 'url' => route('policy', $p->slug)])
                ->values()->all();
            $cc = array_values(array_filter(array_map('trim', explode(',', (string) config('apollo.terms_acceptance_cc'))),
                fn ($a) => filter_var($a, FILTER_VALIDATE_EMAIL) && strcasecmp($a, $this->email) !== 0));

            $mail = Mail::to($this->email, $this->name);
            if ($cc) {
                $mail->cc($cc);
            }
            $mail->send(new TermsAcceptedMail(
                name: (string) $this->name,
                portal: $reseller ? 'Reseller' : 'Business',
                company: $reseller ? $this->reseller?->company_name : $this->businessAccount?->name,
                email: $this->email,
                acceptedAt: ($this->terms_accepted_at ?? now())->timezone(config('app.timezone'))->format('d M Y, h:i A T'),
                ip: $this->terms_accepted_ip,
                policies: $policies,
            ));
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
