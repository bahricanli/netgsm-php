<?php

namespace BahriCanli\Netgsm\Http\Clients;

use Exception;

/**
 * The access token could not be obtained.
 */
class NetgsmV3AuthException extends Exception
{
    private $payload;

    public function __construct($message, array $payload = [])
    {
        parent::__construct($message);
        $this->payload = $payload;
    }

    public function payload()
    {
        return $this->payload;
    }
}
