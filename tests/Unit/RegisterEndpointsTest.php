<?php

declare(strict_types=1);

namespace WonderWp\Component\API\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\API\Tests\Fixtures\AttributeApiService;
use WonderWp\Component\API\Tests\Fixtures\DefaultPermissionApiService;
use WonderWp\Component\API\Tests\Fixtures\DeniedPermissionApiService;
use WonderWp\Component\API\Tests\Fixtures\EmptyPermissionApiService;
use WonderWp\Component\API\Tests\Fixtures\ListOfEndpointsApiService;
use WonderWp\Component\API\Tests\Fixtures\MissingNamespaceApiService;

final class RegisterEndpointsTest extends TestCase
{
    protected function setUp(): void
    {
        WpHookSpy::reset();
    }

    public function testAttributeEndpointRegistersRestRouteUnderClassNamespace(): void
    {
        $service = new AttributeApiService();
        $service->registerEndpoints();
        WpHookSpy::fire('rest_api_init');

        $ping = $this->findRoute('wwp-test/v1', '/ping');
        $this->assertNotNull($ping, 'Expected REST route wwp-test/v1 /ping');
        $this->assertSame('GET', $ping['args']['methods']);
        $this->assertSame([$service, 'ping'], $ping['args']['callback']);
        $this->assertSame([$service, 'isRequestAuthorized'], $ping['args']['permission_callback']);
    }

    public function testEndpointNamespaceOverridesClassNamespace(): void
    {
        $service = new AttributeApiService();
        $service->registerEndpoints();
        WpHookSpy::fire('rest_api_init');

        $route = $this->findRoute('wwp-override/v2', '/override');
        $this->assertNotNull($route);
        $this->assertSame([$service, 'overriddenNamespace'], $route['args']['callback']);
    }

    public function testMissingPermissionCallbackDeniesAndWarns(): void
    {
        $service = new DefaultPermissionApiService();
        $service->registerEndpoints();
        WpHookSpy::fire('rest_api_init');

        $route = $this->findRoute('wwp-perm/v1', '/open');
        $this->assertNotNull($route);
        $this->assertSame('__return_false', $route['args']['permission_callback']);
        $this->assertNotEmpty(WpHookSpy::doingItWrong());
    }

    public function testEmptyPermissionCallbackDenies(): void
    {
        $service = new EmptyPermissionApiService();
        $service->registerEndpoints();
        WpHookSpy::fire('rest_api_init');

        $route = $this->findRoute('wwp-empty-perm/v1', '/open');
        $this->assertNotNull($route);
        $this->assertSame('__return_false', $route['args']['permission_callback']);
        $this->assertNotEmpty(WpHookSpy::doingItWrong());
    }

    public function testListOfEndpointsIsNotRegistered(): void
    {
        $service = new ListOfEndpointsApiService();
        $service->registerEndpoints();
        WpHookSpy::fire('rest_api_init');

        $this->assertNull($this->findRoute('wwp-list/v1', '/secret'));
        $this->assertNotEmpty(WpHookSpy::doingItWrong());
    }

    public function testPermissionCallbackCanDenyRequest(): void
    {
        $service = new DeniedPermissionApiService();
        $service->registerEndpoints();
        WpHookSpy::fire('rest_api_init');

        $route = $this->findRoute('wwp-deny/v1', '/secret');
        $this->assertNotNull($route);
        $this->assertSame([$service, 'isRequestAuthorized'], $route['args']['permission_callback']);
        $this->assertFalse(call_user_func($route['args']['permission_callback']));
    }

    public function testMissingNamespaceIsNotRegisteredAndWarns(): void
    {
        $service = new MissingNamespaceApiService();
        $service->registerEndpoints();
        WpHookSpy::fire('rest_api_init');

        $this->assertNull($this->findRouteByUrl('/no-ns'));
        $this->assertNotEmpty(WpHookSpy::doingItWrong());
    }

    public function testMethodWithoutAnyAttributeIsNotExposed(): void
    {
        $service = new AttributeApiService();
        $service->registerEndpoints();

        $this->assertFalse(WpHookSpy::hasAction('wp_ajax_AttributeApiService.adminOnly'));
        $this->assertFalse(WpHookSpy::hasAction('wp_ajax_nopriv_AttributeApiService.adminOnly'));
        $this->assertNull($this->findRouteByUrl('/from-docblock'));
    }

    public function testDocblockAnnotationIsIgnoredAndNotExposedAsAjax(): void
    {
        $service = new AttributeApiService();
        $service->registerEndpoints();
        WpHookSpy::fire('rest_api_init');

        $this->assertNull($this->findRouteByUrl('/from-docblock'));
        $this->assertFalse(WpHookSpy::hasAction('wp_ajax_AttributeApiService.docblockOnly'));
        $this->assertFalse(WpHookSpy::hasAction('wp_ajax_nopriv_AttributeApiService.docblockOnly'));
        $this->assertNotEmpty(WpHookSpy::doingItWrong());
    }

    public function testRegisterEndpointsReturnsOnlyRegisteredEndpoints(): void
    {
        $service = new AttributeApiService();
        $methods = $service->registerEndpoints();

        $this->assertContains('ping', $methods);
        $this->assertNotContains('adminOnly', $methods);
        $this->assertNotContains('docblockOnly', $methods);
        $this->assertNotContains('registerEndpoints', $methods);
    }

    /** @return array{namespace: string, route: string, args: array}|null */
    private function findRoute(string $namespace, string $route): ?array
    {
        foreach (WpHookSpy::restRoutes() as $registered) {
            if ($registered['namespace'] === $namespace && $registered['route'] === $route) {
                return $registered;
            }
        }

        return null;
    }

    /** @return array{namespace: string, route: string, args: array}|null */
    private function findRouteByUrl(string $route): ?array
    {
        foreach (WpHookSpy::restRoutes() as $registered) {
            if ($registered['route'] === $route) {
                return $registered;
            }
        }

        return null;
    }
}
