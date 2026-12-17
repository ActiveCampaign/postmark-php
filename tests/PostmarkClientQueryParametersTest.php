<?php

namespace Postmark\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Postmark\PostmarkClient;

require_once __DIR__ . '/PostmarkClientBaseTest.php';

/**
 * @internal
 *
 * @coversNothing
 */
class PostmarkClientQueryParametersTest extends PostmarkClientBaseTest
{
    public function testBooleanQueryParametersAreSentAsTrueOrFalse()
    {
        $history = [];
        $postmarkClient = $this->clientWithMockedResponses($history, 2);

        $postmarkClient->getBounces(10, 0, null, true);
        $postmarkClient->getBounces(10, 0, null, false);

        $this->assertSame('true', $this->queryParameters($history[0])['inactive']);
        $this->assertSame('false', $this->queryParameters($history[1])['inactive']);
    }

    public function testNullQueryParametersAreOmitted()
    {
        $history = [];
        $postmarkClient = $this->clientWithMockedResponses($history, 1);

        $postmarkClient->getBounces(10, 0);

        $this->assertArrayNotHasKey('inactive', $this->queryParameters($history[0]));
    }

    private function clientWithMockedResponses(array &$history, int $count): PostmarkClient
    {
        $responses = array_fill(0, $count, new Response(200, [], json_encode(['TotalCount' => 0, 'Bounces' => []])));
        $handlerStack = HandlerStack::create(new MockHandler($responses));
        $handlerStack->push(Middleware::history($history), 'history');

        $postmarkClient = new PostmarkClient('not-applicable');
        $postmarkClient->setClient(new Client(['handler' => $handlerStack]));

        return $postmarkClient;
    }

    private function queryParameters(array $transaction): array
    {
        parse_str($transaction['request']->getUri()->getQuery(), $query);

        return $query;
    }
}
