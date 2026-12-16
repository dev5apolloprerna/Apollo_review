<?php

namespace App\Services\Google;

/**
 * $message is safe to show to the customer. $codeName: reconnect (token revoked / expired), not_approved
 * (Business Profile API access not granted to the Cloud project), not_verified, http_<status>, timeout, not_configured.
 */
class GoogleApiException extends \RuntimeException
{
    public function __construct(public readonly string $codeName, string $message, public readonly string $detail = '')
    {
        parent::__construct($message);
    }
}
