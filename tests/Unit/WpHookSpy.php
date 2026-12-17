<?php

declare(strict_types=1);

namespace WonderWp\Component\API\Tests\Unit;

final class WpHookSpy
{
    public static function reset(): void
    {
        $GLOBALS['wwp_test_actions'] = [];
        $GLOBALS['wwp_test_rest_routes'] = [];
        $GLOBALS['wwp_test_wp_die'] = [];
        $GLOBALS['wwp_test_wp_die_calls'] = [];
        $GLOBALS['wwp_test_doing_it_wrong'] = [];
        $GLOBALS['wwp_test_nonce_actions'] = [];
        $GLOBALS['wwp_test_nonce_ok'] = false;
        $GLOBALS['wwp_test_caps'] = [];
        $GLOBALS['wwp_test_status_header'] = null;
        $GLOBALS['wwp_test_remote_requests'] = [];
        $GLOBALS['wwp_test_remote_response'] = null;
    }

    public static function fire(string $hook): void
    {
        foreach ($GLOBALS['wwp_test_actions'][$hook] ?? [] as $callback) {
            $callback();
        }
    }

    /** @return list<callable> */
    public static function actions(string $hook): array
    {
        return $GLOBALS['wwp_test_actions'][$hook] ?? [];
    }

    public static function hasAction(string $hook): bool
    {
        return self::actions($hook) !== [];
    }

    /** @return list<array{namespace: string, route: string, args: array}> */
    public static function restRoutes(): array
    {
        return $GLOBALS['wwp_test_rest_routes'] ?? [];
    }

    /** @return list<array{function: string, message: string, version: string}> */
    public static function doingItWrong(): array
    {
        return $GLOBALS['wwp_test_doing_it_wrong'] ?? [];
    }

    /** @return list<array> */
    public static function wpDieCalls(): array
    {
        return $GLOBALS['wwp_test_wp_die_calls'] ?? [];
    }

    /** @return list<mixed> */
    public static function nonceActions(): array
    {
        return $GLOBALS['wwp_test_nonce_actions'] ?? [];
    }

    public static function setNonceOk(bool $ok): void
    {
        $GLOBALS['wwp_test_nonce_ok'] = $ok;
    }

    /** @param list<string> $caps */
    public static function setCaps(array $caps): void
    {
        $GLOBALS['wwp_test_caps'] = $caps;
    }

    public static function statusHeader(): ?int
    {
        return $GLOBALS['wwp_test_status_header'] ?? null;
    }

    /** @return list<array{url: string, args: array}> */
    public static function remoteRequests(): array
    {
        return $GLOBALS['wwp_test_remote_requests'] ?? [];
    }

    public static function setRemoteResponse(array $response): void
    {
        $GLOBALS['wwp_test_remote_response'] = $response;
    }
}
