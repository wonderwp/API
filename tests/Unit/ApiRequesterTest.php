<?php

declare(strict_types=1);

namespace WonderWp\Component\API\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\API\Connection\ApiConnection;
use WonderWp\Component\API\Requesters\ApiRequester;
use WonderWp\Component\API\Response\ApiResponse;

final class ApiRequesterTest extends TestCase
{
    protected function setUp(): void
    {
        WpHookSpy::reset();
    }

    private function makeRequester(): ApiRequester
    {
        return new class (new ApiConnection('https://api.example', 'X-Api-Key', 'secret')) extends ApiRequester {
            public function fetchAll(): ApiResponse
            {
                return $this->fetchBy('GET', '/');
            }
        };
    }

    public function testClassLoads(): void
    {
        $this->assertInstanceOf(ApiRequester::class, $this->makeRequester());
    }

    public function testFetchBySendsAuthHeaderAndDisablesRedirects(): void
    {
        $requester = $this->makeRequester();
        $requester->fetchBy('GET', '/items', ['q' => 'a']);

        $requests = WpHookSpy::remoteRequests();
        $this->assertCount(1, $requests);
        $this->assertSame('https://api.example/items?q=a', $requests[0]['url']);
        $this->assertSame('secret', $requests[0]['args']['headers']['X-Api-Key']);
        $this->assertSame(0, $requests[0]['args']['redirection']);
    }

    public function testErrorResponseDoesNotLeakTheQueryStringInTheMessage(): void
    {
        WpHookSpy::setRemoteResponse([
            'response' => ['code' => 500, 'message' => 'Internal Server Error'],
            'body' => '',
            'headers' => [],
        ]);

        $requester = $this->makeRequester();
        $response = $requester->fetchBy('GET', '/items', ['q' => 'a']);

        $this->assertStringNotContainsString('q=a', $response->getData()['error']);
    }
}
