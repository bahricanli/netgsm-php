<?php

namespace BahriCanli\Netgsm\Http\Tokens;

/**
 * Token store for a single process (scripts, tests).
 */
class InMemoryTokenStore implements TokenStoreInterface
{
    private $token;
    private $expiresAt = 0;

    public function get()
    {
        return $this->token !== null && $this->expiresAt > time() ? $this->token : null;
    }

    public function put($token, $seconds)
    {
        $this->token = $token;
        $this->expiresAt = time() + (int) $seconds;
    }

    public function synchronized($callback)
    {
        return call_user_func($callback);
    }
}
