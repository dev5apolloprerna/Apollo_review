<?php

namespace App\Services\Whatsapp;

class WhatsappException extends \RuntimeException
{
    /** $uncertain: Meta may have accepted the message although no answer arrived (e.g. a time-out). */
    public function __construct(string $message, public readonly ?string $errorCode = null, public readonly bool $uncertain = false)
    {
        parent::__construct($message);
    }
}
