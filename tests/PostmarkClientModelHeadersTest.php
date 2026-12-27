<?php

namespace Postmark\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Postmark\Models\PostmarkMessage;
use Postmark\Models\TemplatedPostmarkMessage;
use Postmark\PostmarkClient;

require_once __DIR__ . '/PostmarkClientBaseTest.php';

/**
 * @internal
 *
 * @coversNothing
 */
class PostmarkClientModelHeadersTest extends PostmarkClientBaseTest
{
    public function testSendingAMessageModelTwiceSendsTheSameHeaders()
    {
        $message = new PostmarkMessage(['Headers' => ['X-Campaign' => 'spring']]);
        $history = [];
        $postmarkClient = $this->clientWithMockedResponses($history);

        $postmarkClient->sendEmailModel($message);
        $postmarkClient->sendEmailModel($message);

        $this->assertHeadersSentTwice($history);
        $this->assertSame(['X-Campaign' => 'spring'], $message->getHeaders());
    }

    public function testSendingATemplatedMessageModelTwiceSendsTheSameHeaders()
    {
        $message = new TemplatedPostmarkMessage(['Headers' => ['X-Campaign' => 'spring']]);
        $history = [];
        $postmarkClient = $this->clientWithMockedResponses($history);

        $postmarkClient->sendEmailWithTemplateModel($message);
        $postmarkClient->sendEmailWithTemplateModel($message);

        $this->assertHeadersSentTwice($history);
        $this->assertSame(['X-Campaign' => 'spring'], $message->getHeaders());
    }

    private function clientWithMockedResponses(array &$history): PostmarkClient
    {
        $handlerStack = HandlerStack::create(new MockHandler([new Response(200, [], '{}'), new Response(200, [], '{}')]));
        $handlerStack->push(Middleware::history($history), 'history');

        $postmarkClient = new PostmarkClient('not-applicable');
        $postmarkClient->setClient(new Client(['handler' => $handlerStack]));

        return $postmarkClient;
    }

    private function assertHeadersSentTwice(array $history): void
    {
        foreach ($history as $transaction) {
            $body = json_decode((string) $transaction['request']->getBody(), true);

            $this->assertSame([['Name' => 'X-Campaign', 'Value' => 'spring']], $body['Headers']);
        }
        $this->assertCount(2, $history);
    }
}
