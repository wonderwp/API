<?php

declare(strict_types=1);

namespace WonderWp\Component\API\Tests\Unit;

use PHPUnit\Framework\TestCase;
use WonderWp\Component\API\Tests\Fixtures\AjaxApiService;

/**
 * API-001: an admin-ajax action is now opt-in (#[WPAjaxEndpoint]) and closed by default
 * (logged-in users only, nonce required). A method without the attribute is not exposed
 * anywhere, not even to logged-in users.
 */
final class AjaxEndpointAccessTest extends TestCase
{
    protected function setUp(): void
    {
        WpHookSpy::reset();
    }

    public function testAttributeDefaultsAreClosedToAnonymousVisitors(): void
    {
        $service = new AjaxApiService();
        $service->registerEndpoints();

        $this->assertTrue(WpHookSpy::hasAction('wp_ajax_AjaxApiService.save'));
        $this->assertFalse(WpHookSpy::hasAction('wp_ajax_nopriv_AjaxApiService.save'));
    }

    public function testPublicAttributeOpensBothHooks(): void
    {
        $service = new AjaxApiService();
        $service->registerEndpoints();

        $this->assertTrue(WpHookSpy::hasAction('wp_ajax_AjaxApiService.search'));
        $this->assertTrue(WpHookSpy::hasAction('wp_ajax_nopriv_AjaxApiService.search'));
    }

    public function testMethodWithoutAttributeIsNotExposedAtAll(): void
    {
        $service = new AjaxApiService();
        $service->registerEndpoints();

        $this->assertFalse(WpHookSpy::hasAction('wp_ajax_AjaxApiService.notAnEndpoint'));
        $this->assertFalse(WpHookSpy::hasAction('wp_ajax_nopriv_AjaxApiService.notAnEndpoint'));
    }

    public function testInvalidNonceBlocksTheCallAndDies403(): void
    {
        $service = new AjaxApiService();
        $service->registerEndpoints();
        WpHookSpy::setNonceOk(false);

        WpHookSpy::fire('wp_ajax_AjaxApiService.save');

        $this->assertSame([], $service->called);
        $this->assertContains([-1, 403], WpHookSpy::wpDieCalls());
        $this->assertContains('AjaxApiService.save', WpHookSpy::nonceActions());
    }

    public function testMissingCapabilityBlocksTheCallAndDies403(): void
    {
        $service = new AjaxApiService();
        $service->registerEndpoints();
        WpHookSpy::setNonceOk(true);
        WpHookSpy::setCaps([]);

        WpHookSpy::fire('wp_ajax_AjaxApiService.purge');

        $this->assertSame([], $service->called);
        $this->assertContains([-1, 403], WpHookSpy::wpDieCalls());
    }

    public function testValidNonceAndCapabilityLetsTheMethodRun(): void
    {
        $service = new AjaxApiService();
        $service->registerEndpoints();
        WpHookSpy::setNonceOk(true);
        WpHookSpy::setCaps(['manage_options']);

        WpHookSpy::fire('wp_ajax_AjaxApiService.purge');

        $this->assertSame(['purge'], $service->called);
    }
}
