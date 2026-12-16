<?php

declare(strict_types=1);

namespace WonderWp\Component\API\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\API\Tests\Fixtures\AttributeApiService;
use WonderWp\Component\HttpFoundation\Request;
use WonderWp\Component\HttpFoundation\Result;

final class RespondAndRequestTest extends TestCase
{
    private AttributeApiService $apiService;

    protected function setUp(): void
    {
        WpHookSpy::reset();
        $request = Request::getInstance();
        $request->request->replace([
            'key1' => 'value1',
            'key2' => 'value2',
        ]);
        $this->apiService = new AttributeApiService();
        $this->apiService->setRequest($request);
    }

    public function testRequestParameterWithAllKeyShouldReturnAll(): void
    {
        $this->assertSame(
            ['key1' => 'value1', 'key2' => 'value2'],
            $this->apiService->requestParameter('all')
        );
    }

    public function testRequestParameterWithSpecificKeyShouldReturnIt(): void
    {
        $this->assertSame('value1', $this->apiService->requestParameter('key1'));
    }

    public function testRespondShouldReturnResultInstance(): void
    {
        $result = new Result(200);
        ob_start();
        $returned = $this->apiService->respond($result, '');
        ob_end_clean();
        $this->assertSame($result, $returned);
    }

    public function testRespondSendsTheRealHttpStatus(): void
    {
        $result = new Result(403);
        ob_start();
        $this->apiService->respond($result, 'json');
        ob_get_clean();

        $this->assertSame(403, WpHookSpy::statusHeader());
    }

    public function testRespondJsonEchoesResult(): void
    {
        $result = new Result(200, ['msg' => 'ok']);
        ob_start();
        $this->apiService->respond($result, 'json');
        $output = ob_get_clean();

        $this->assertSame($result->jsonSerialize(), json_decode($output, true));
    }

    public function testRespondEscapesHtmlInJson(): void
    {
        $result = new Result(200, ['msg' => '<img src=x onerror=alert(1)>']);
        ob_start();
        $this->apiService->respond($result, 'json');
        $output = ob_get_clean();

        $this->assertStringNotContainsString('<img', $output);
        $this->assertStringNotContainsString('>', $output);
        $decoded = json_decode($output, true);
        $this->assertSame('<img src=x onerror=alert(1)>', $decoded['data']['msg']);
    }

    public function testRespondSurvivesInvalidUtf8(): void
    {
        $result = new Result(200, ['msg' => "invalid utf8: \xB1\x31"]);
        ob_start();
        $this->apiService->respond($result, 'json');
        $output = ob_get_clean();

        $this->assertNotSame('', $output);
        $this->assertNotNull(json_decode($output, true));
    }
}
