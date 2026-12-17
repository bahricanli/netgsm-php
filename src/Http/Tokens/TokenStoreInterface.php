<?php

namespace BahriCanli\Netgsm\Http\Tokens;

/**
 * Keeps the Netgsm v3 access token between requests.
 *
 * Every token request invalidates the previous token, so the token must be
 * shared by all processes and renewed in one place.
 */
interface TokenStoreInterface
{
    /**
     * Get the stored access token, or null.
     *
     * @return string|null
     */
    public function get();

    /**
     * Store the access token for the given number of seconds.
     *
     * @param string $token
     * @param int    $seconds
     */
    public function put($token, $seconds);

    /**
     * Run the callback while no other process renews the token.
     *
     * @param  callable $callback
     *
     * @return mixed
     */
    public function synchronized($callback);
}
