<?php

namespace BahriCanli\Netgsm\Test;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use BahriCanli\Netgsm\ShortMessage;
use BahriCanli\Netgsm\ShortMessageCollection;
use BahriCanli\Netgsm\Http\Clients\NetgsmV3Client;
use BahriCanli\Netgsm\Http\Tokens\InMemoryTokenStore;

class NetgsmV3ClientTest extends TestCase
{
    private $history = [];

    private function client(array $responses, $apiKey = 'key', $tokens = null)
    {
        $this->history = [];
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        return new NetgsmV3Client(new Client(['handler' => $stack]), $apiKey, 'LKD', null, null, $tokens);
    }

    private static function json($status, array $body)
    {
        return new Response($status, ['Content-Type' => 'application/json'], json_encode($body));
    }

    /** @test */
    public function it_sends_over_https_with_a_bearer_token_and_caches_the_token()
    {
        $client = $this->client([
            self::json(200, ['access_token' => 'tok', 'expires_in' => 86400]),
            self::json(202, ['jobId' => '77', 'accepted' => 1, 'rejected' => 0]),
            self::json(202, ['jobId' => '78', 'accepted' => 1, 'rejected' => 0]),
        ]);

        $first = $client->sendShortMessage(new ShortMessage('905551112233', 'merhaba'));
        $second = $client->sendShortMessage(new ShortMessage('905551112233', 'tekrar'));

        $this->assertTrue($first->isSuccessful());
        $this->assertSame('00', $first->statusCode());
        $this->assertSame('77', $first->groupId());
        $this->assertTrue($second->isSuccessful());
        $this->assertCount(3, $this->history); // one token request, two sends

        $auth = $this->history[0]['request'];
        $this->assertSame('https://ext-api.netgsm.com.tr/auth/v3/token/refresh', (string) $auth->getUri());
        $this->assertSame(['refresh_token' => 'key'], json_decode((string) $auth->getBody(), true));

        $send = $this->history[1]['request'];
        $this->assertSame('https://ext-api.netgsm.com.tr/sms/v3/send', (string) $send->getUri());
        $this->assertSame('Bearer tok', $send->getHeaderLine('Authorization'));
        $this->assertSame([
            'sender' => 'LKD',
            'messages' => [['text' => 'merhaba', 'recipient' => '905551112233']],
            'encoding' => 'DEFAULT',
        ], json_decode((string) $send->getBody(), true));
    }

    /** @test */
    public function it_renews_the_token_once_after_a_401()
    {
        $client = $this->client([
            self::json(200, ['access_token' => 'old', 'expires_in' => 86400]),
            self::json(401, ['code' => 'UNAUTHENTICATED', 'message' => 'invalid or expired token']),
            self::json(200, ['access_token' => 'new', 'expires_in' => 86400]),
            self::json(202, ['jobId' => '1', 'accepted' => 1, 'rejected' => 0]),
        ]);

        $response = $client->sendShortMessage(new ShortMessage('905551112233', 'merhaba'));

        $this->assertTrue($response->isSuccessful());
        $this->assertSame('Bearer new', $this->history[3]['request']->getHeaderLine('Authorization'));
    }

    /** @test */
    public function it_reports_api_errors_without_throwing()
    {
        $client = $this->client([
            self::json(200, ['access_token' => 't', 'expires_in' => 86400]),
            self::json(422, ['code' => 'REJECTED_HEADER', 'message' => 'NOT_REGISTERED']),
        ]);

        $response = $client->sendShortMessage(new ShortMessage('905551112233', 'merhaba'));

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('REJECTED_HEADER', $response->statusCode());
        $this->assertSame('NOT_REGISTERED', $response->message());
    }

    /** @test */
    public function it_reports_rejected_recipients()
    {
        $client = $this->client([
            self::json(200, ['access_token' => 't', 'expires_in' => 86400]),
            self::json(202, ['accepted' => 0, 'rejected' => 1, 'rejectedItems' => [['reason' => 'INVALID_RECIPIENT']]]),
        ]);

        $response = $client->sendShortMessage(new ShortMessage('123', 'merhaba'));

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('INVALID_RECIPIENT', $response->statusCode());
    }

    /** @test */
    public function it_reports_authorization_failures()
    {
        $client = $this->client([self::json(401, ['code' => 'invalid_refresh_token', 'detail' => 'revoked'])]);

        $response = $client->sendShortMessage(new ShortMessage('905551112233', 'merhaba'));

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('invalid_refresh_token', $response->statusCode());
        $this->assertCount(1, $this->history);
    }

    /** @test */
    public function it_does_not_call_the_api_without_an_api_key()
    {
        $client = $this->client([], '');

        $response = $client->sendShortMessage(new ShortMessage('905551112233', 'merhaba'));

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('missing_api_key', $response->statusCode());
        $this->assertCount(0, $this->history);
    }

    /** @test */
    public function it_sends_many_messages_in_one_request()
    {
        $client = $this->client([
            self::json(200, ['access_token' => 't', 'expires_in' => 86400]),
            self::json(202, ['jobId' => '9', 'accepted' => 2, 'rejected' => 0]),
        ]);

        $collection = (new ShortMessageCollection())
            ->push(new ShortMessage('905551112233', 'bir'))
            ->push(new ShortMessage('905554445566', 'iki'));

        $this->assertTrue($client->sendShortMessages($collection)->isSuccessful());

        $body = json_decode((string) $this->history[1]['request']->getBody(), true);
        $this->assertSame([
            ['text' => 'bir', 'recipient' => '905551112233'],
            ['text' => 'iki', 'recipient' => '905554445566'],
        ], $body['messages']);
    }

    /** @test */
    public function the_in_memory_store_expires_tokens()
    {
        $store = new InMemoryTokenStore();
        $this->assertNull($store->get());
        $store->put('x', 60);
        $this->assertSame('x', $store->get());
        $store->put('y', -1);
        $this->assertNull($store->get());
    }

    /** @test */
    public function it_normalizes_phone_numbers()
    {
        $cases = [
            '905551112233' => '905551112233',
            '05551112233' => '905551112233',
            '5551112233' => '905551112233',
            '0 (555) 111 22 33' => '905551112233',
            '+90 555 111 22 33' => '+905551112233',
            '00905551112233' => '+905551112233',
            '+49 1512 3456789' => '+4915123456789',
            '0049 1512 3456789' => '+4915123456789',
        ];

        foreach ($cases as $input => $expected) {
            $this->assertSame($expected, NetgsmV3Client::normalizeRecipient($input), $input);
        }
    }
}
