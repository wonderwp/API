<?php

declare(strict_types=1);

namespace WonderWp\Component\API\Tests\Fixtures;

use WonderWp\Component\API\AbstractApiService;
use WonderWp\Component\API\Annotation\WPApiEndpoint;
use WonderWp\Component\API\Annotation\WPApiNamespace;

/**
 * args written in WordPress's "list of endpoints" shape (a list of arg-arrays). The package
 * must reject this instead of silently registering the route with 'permission_callback' => '__return_true'.
 */
#[WPApiNamespace(namespace: 'wwp-list')]
class ListOfEndpointsApiService extends AbstractApiService
{
    public function isRequestAuthorized(): bool
    {
        return true;
    }

    #[WPApiEndpoint(
        url: '/secret',
        args: [
            ['methods' => 'GET', 'permission_callback' => 'isRequestAuthorized'],
        ]
    )]
    public function secret(): array
    {
        return ['secret' => 'leaked'];
    }
}
