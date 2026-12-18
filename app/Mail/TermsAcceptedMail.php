<?php

namespace App\Mail;

use App\Support\Brand;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Confirmation sent to a customer or reseller when they accept the Terms & Conditions (signup, first login,
 * "accept the terms" page). A copy goes to the CC address(es) set in config/apollo.php → terms_acceptance_cc.
 */
class TermsAcceptedMail extends Mailable
{
    /** @param array<int,array{title:string,version:?string,url:string}> $policies */
    public function __construct(
        public string $name,
        public string $portal,          // 'Business' or 'Reseller'
        public ?string $company,
        public string $email,
        public string $acceptedAt,
        public ?string $ip,
        public array $policies,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(config('mail.from.address'), Brand::NAME),
            subject: 'Terms & Conditions accepted — '.Brand::NAME,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.terms-accepted', text: 'emails.terms-accepted-text');
    }
}
