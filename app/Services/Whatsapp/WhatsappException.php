<?php

namespace App\Services\Whatsapp;

class WhatsappException extends \RuntimeException
{
    public function __construct(string $message, public readonly ?string $errorCode = null)
    {
        parent::__construct($message);
    }
}
