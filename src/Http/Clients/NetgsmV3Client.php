<?php

namespace BahriCanli\Netgsm\Http\Clients;

use Exception;
use GuzzleHttp\Client;
use BahriCanli\Netgsm\ShortMessage;
use BahriCanli\Netgsm\ShortMessageCollection;
use BahriCanli\Netgsm\Http\Tokens\TokenStoreInterface;
use BahriCanli\Netgsm\Http\Tokens\InMemoryTokenStore;
use BahriCanli\Netgsm\Http\Responses\NetgsmV3Response;
use BahriCanli\Netgsm\Http\Responses\NetgsmResponseInterface;

/**
 * Netgsm SMS API v3 (https://api-docs.netgsm.com.tr): HTTPS only, Bearer token.
 *
 * The access token is obtained with the API key (Abonelik Islemleri > Alt
 * Kullanici Hesaplari > API Anahtari), kept in the token store and renewed
 * before it expires or once after a 401.
 */
class NetgsmV3Client implements NetgsmClientInterface
{
    const DEFAULT_BASE_URL = 'https://ext-api.netgsm.com.tr';

    private $http;
    private $baseUrl;
    private $authUrl;
    private $apiKey;
    private $sender;
    private $encoding;
    private $tokens;

    /**
     * @param Client                  $http     Guzzle client (set the timeout on it).
     * @param string                  $apiKey   The API key of the API sub-user.
     * @param string                  $sender   The registered sender (msgheader), case sensitive.
     * @param string|null             $baseUrl  SMS API base url.
     * @param string|null             $authUrl  Authorization API base url.
     * @param TokenStoreInterface|null $tokens
     * @param string                  $encoding DEFAULT, TURKISH or UNICODE.
     */
    public function __construct(
        Client $http,
        $apiKey,
        $sender,
        $baseUrl = null,
        $authUrl = null,
        ?TokenStoreInterface $tokens = null,
        $encoding = 'DEFAULT'
    ) {
        $this->http = $http;
        $this->apiKey = (string) $apiKey;
        $this->sender = (string) $sender;
        $this->baseUrl = rtrim($baseUrl ?: self::DEFAULT_BASE_URL, '/');
        $this->authUrl = rtrim($authUrl ?: $this->baseUrl, '/');
        $this->tokens = $tokens ?: new InMemoryTokenStore();
        $this->encoding = $encoding;
    }

    /**
     * @param  ShortMessage $shortMessage
     *
     * @return NetgsmResponseInterface
     */
    public function sendShortMessage(ShortMessage $shortMessage)
    {
        return $this->send([$shortMessage]);
    }

    /**
     * @param  ShortMessageCollection $shortMessageCollection
     *
     * @return NetgsmResponseInterface
     */
    public function sendShortMessages(ShortMessageCollection $shortMessageCollection)
    {
        return $this->send($shortMessageCollection->items());
    }

    private function send(array $shortMessages)
    {
        $messages = [];

        foreach ($shortMessages as $shortMessage) {
            foreach ($shortMessage->receivers() as $receiver) {
                $messages[] = ['text' => $shortMessage->body(), 'recipient' => self::normalizeRecipient($receiver)];
            }
        }

        $body = ['sender' => $this->sender, 'messages' => $messages, 'encoding' => $this->encoding];

        try {
            $token = $this->token();
            $result = $this->post('/sms/v3/send', $body, $token);

            // Expired or replaced token: renew once and retry.
            if ($result['status'] === 401) {
                $result = $this->post('/sms/v3/send', $body, $this->token(true));
            }
        } catch (NetgsmV3AuthException $e) {
            return new NetgsmV3Response(null, $e->payload(), $e->getMessage());
        } catch (Exception $e) {
            return new NetgsmV3Response(null, [], $e->getMessage(), 'connection_error');
        }

        return new NetgsmV3Response($result['status'], $result['json']);
    }

    /**
     * Bring a phone number into the shape the v3 API accepts: 905XXXXXXXXX
     * for Turkish numbers, +<country code><number> for the rest.
     *
     * @param  string $number
     *
     * @return string
     */
    public static function normalizeRecipient($number)
    {
        $number = preg_replace('/[\s().\-]/', '', trim((string) $number));
        $plus = strpos($number, '+') === 0;
        $digits = preg_replace('/\D/', '', $number);

        if (! $plus && strpos($digits, '00') === 0) {
            $plus = true;
            $digits = substr($digits, 2);
        }

        if ($plus) {
            return '+'.$digits;
        }

        if (strlen($digits) === 11 && $digits[0] === '0') {
            return '90'.substr($digits, 1);
        }

        if (strlen($digits) === 10 && $digits[0] === '5') {
            return '90'.$digits;
        }

        return $digits;
    }

    private function token($renew = false)
    {
        if (! $renew && ($token = $this->tokens->get())) {
            return $token;
        }

        return $this->tokens->synchronized(function () use ($renew) {
            // Another process may have renewed it while we waited.
            if (! $renew && ($token = $this->tokens->get())) {
                return $token;
            }

            if ($this->apiKey === '') {
                throw new NetgsmV3AuthException('Netgsm API key is not configured.', ['code' => 'missing_api_key']);
            }

            $result = $this->post('/auth/v3/token/refresh', ['refresh_token' => $this->apiKey], null, $this->authUrl);

            if ($result['status'] !== 200 || empty($result['json']['access_token'])) {
                throw new NetgsmV3AuthException('Netgsm authorization failed.', $result['json'] + ['code' => 'auth_failed']);
            }

            $expires = isset($result['json']['expires_in']) ? (int) $result['json']['expires_in'] : 3600;
            $this->tokens->put($result['json']['access_token'], max(60, $expires - 300));

            return $result['json']['access_token'];
        });
    }

    private function post($path, array $body, $token = null, $baseUrl = null)
    {
        $options = ['json' => $body, 'http_errors' => false, 'headers' => ['Accept' => 'application/json']];

        if ($token !== null) {
            $options['headers']['Authorization'] = 'Bearer '.$token;
        }

        $response = $this->http->post(($baseUrl ?: $this->baseUrl).$path, $options);
        $json = json_decode((string) $response->getBody(), true);

        return ['status' => $response->getStatusCode(), 'json' => is_array($json) ? $json : []];
    }
}
