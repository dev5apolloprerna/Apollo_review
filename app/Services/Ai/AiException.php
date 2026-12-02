<?php

namespace App\Services\Ai;

/**
 * $message is safe to show to end customers; $detail (optional) is the technical reason
 * (e.g. the provider's error text) shown only to Admin on the AI Management "Test connection" screen.
 */
class AiException extends \RuntimeException
{
    public function __construct(public readonly string $codeName, string $message, public readonly string $detail = '')
    {
        parent::__construct($message);
    }
}
