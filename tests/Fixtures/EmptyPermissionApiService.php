<?php

declare(strict_types=1);

namespace WonderWp\Component\API\Tests\Fixtures;

use WonderWp\Component\API\AbstractApiService;
use WonderWp\Component\API\Annotation\WPApiEndpoint;
use WonderWp\Component\API\Annotation\WPApiNamespace;

#[WPApiNamespace(namespace: 'wwp-empty-perm')]
class EmptyPermissionApiService extends AbstractApiService
{
    #[WPApiEndpoint(url: '/open', args: ['methods' => 'GET', 'permission_callback' => ''])]
    public function open(): void
    {
    }
}
