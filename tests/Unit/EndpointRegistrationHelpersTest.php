<?php

declare(strict_types=1);

namespace WonderWp\Component\API\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\API\AbstractApiService;
use WonderWp\Component\API\Annotation\WPApiEndpoint;
use WonderWp\Component\API\Annotation\WPApiNamespace;
use WonderWp\Component\API\Tests\Fixtures\AjaxApiService;
use WonderWp\Component\API\Tests\Fixtures\AttributeApiService;

/**
 * Targeted tests for the private helpers that registerEndpoints() and registerWPApiEndpoint()
 * were broken down into, each exercised directly via reflection rather than only through the
 * full dispatch (code review on wonderwp/api#7).
 */
final class EndpointRegistrationHelpersTest extends TestCase
{
    protected function setUp(): void
    {
        WpHookSpy::reset();
    }

    public function testRegisterEndpointMethodRegistersRestAttributeAndReturnsTrue(): void
    {
        $service = new AttributeApiService();
        $reflection = new \ReflectionClass($service);

        $registered = $this->invokeRegisterEndpointMethod($service, $reflection, null, 'ping');

        $this->assertTrue($registered);
        $this->assertSame([], WpHookSpy::doingItWrong());
    }

    public function testRegisterEndpointMethodWarnsAndReturnsFalseForLegacyDocblock(): void
    {
        $service = new AttributeApiService();
        $reflection = new \ReflectionClass($service);

        $registered = $this->invokeRegisterEndpointMethod($service, $reflection, null, 'docblockOnly');

        $this->assertFalse($registered);
        $this->assertNotEmpty(WpHookSpy::doingItWrong());
    }

    public function testRegisterEndpointMethodRegistersAjaxAttributeAndReturnsTrue(): void
    {
        $service = new AjaxApiService();
        $reflection = new \ReflectionClass($service);

        $registered = $this->invokeRegisterEndpointMethod($service, $reflection, null, 'save');

        $this->assertTrue($registered);
        $this->assertTrue(WpHookSpy::hasAction('wp_ajax_AjaxApiService.save'));
    }

    public function testRegisterEndpointMethodReturnsFalseForAnUnattributedMethod(): void
    {
        $service = new AjaxApiService();
        $reflection = new \ReflectionClass($service);

        $registered = $this->invokeRegisterEndpointMethod($service, $reflection, null, 'notAnEndpoint');

        $this->assertFalse($registered);
        $this->assertFalse(WpHookSpy::hasAction('wp_ajax_AjaxApiService.notAnEndpoint'));
    }

    public function testWarnLegacyEndpointDocblockLogsADoingItWrongNamingTheMethod(): void
    {
        $service = new AttributeApiService();
        $method = new \ReflectionMethod($service, 'warnLegacyEndpointDocblock');

        $method->invoke($service, 'docblockOnly');

        $warnings = WpHookSpy::doingItWrong();
        $this->assertCount(1, $warnings);
        $this->assertStringContainsString('docblockOnly', $warnings[0]['function']);
        $this->assertStringContainsString('@WPApiEndpoint', $warnings[0]['message']);
    }

    public function testResolveApiNamespacePrefersTheMethodsOwnNamespace(): void
    {
        $service = new AttributeApiService();
        $method = new \ReflectionMethod($service, 'resolveApiNamespace');

        $namespace = $method->invoke(
            $service,
            new WPApiNamespace(namespace: 'wwp-class'),
            new WPApiEndpoint(url: '/x', namespace: 'wwp-method'),
            'x'
        );

        $this->assertSame('wwp-method', $namespace);
        $this->assertSame([], WpHookSpy::doingItWrong());
    }

    public function testResolveApiNamespaceFallsBackToTheClassNamespace(): void
    {
        $service = new AttributeApiService();
        $method = new \ReflectionMethod($service, 'resolveApiNamespace');

        $namespace = $method->invoke(
            $service,
            new WPApiNamespace(namespace: 'wwp-class'),
            new WPApiEndpoint(url: '/x'),
            'x'
        );

        $this->assertSame('wwp-class', $namespace);
    }

    public function testResolveApiNamespaceWarnsAndReturnsNullWhenNeitherIsSet(): void
    {
        $service = new AttributeApiService();
        $method = new \ReflectionMethod($service, 'resolveApiNamespace');

        $namespace = $method->invoke($service, null, new WPApiEndpoint(url: '/x'), 'x');

        $this->assertNull($namespace);
        $this->assertNotEmpty(WpHookSpy::doingItWrong());
    }

    public function testValidateSingleEndpointArgsAcceptsAnAssociativeArray(): void
    {
        $service = new AttributeApiService();
        $method = new \ReflectionMethod($service, 'validateSingleEndpointArgs');

        $valid = $method->invoke($service, ['methods' => 'GET', 'permission_callback' => '__return_true'], 'x');

        $this->assertTrue($valid);
        $this->assertSame([], WpHookSpy::doingItWrong());
    }

    public function testValidateSingleEndpointArgsRejectsAListOfEndpointsAndWarns(): void
    {
        $service = new AttributeApiService();
        $method = new \ReflectionMethod($service, 'validateSingleEndpointArgs');

        $valid = $method->invoke($service, [['methods' => 'GET']], 'x');

        $this->assertFalse($valid);
        $this->assertNotEmpty(WpHookSpy::doingItWrong());
    }

    private function invokeRegisterEndpointMethod(
        AbstractApiService $service,
        \ReflectionClass $reflection,
        ?WPApiNamespace $apiNamespaceAttribute,
        string $method
    ): bool {
        $reflectionMethod = new \ReflectionMethod($service, 'registerEndpointMethod');

        return $reflectionMethod->invoke($service, $reflection, $apiNamespaceAttribute, $reflection->getShortName(), $method);
    }
}
