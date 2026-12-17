<?php

declare(strict_types=1);

namespace WonderWp\Component\API\Tests\Fixtures;

use WonderWp\Component\API\AbstractApiService;
use WonderWp\Component\API\Annotation\WPAjaxEndpoint;

class AjaxApiService extends AbstractApiService
{
    /** @var list<string> */
    public array $called = [];

    #[WPAjaxEndpoint]
    public function save(): void
    {
        $this->called[] = __FUNCTION__;
    }

    #[WPAjaxEndpoint(public: true, nonce: false)]
    public function search(): void
    {
        $this->called[] = __FUNCTION__;
    }

    #[WPAjaxEndpoint(capability: 'manage_options')]
    public function purge(): void
    {
        $this->called[] = __FUNCTION__;
    }

    public function notAnEndpoint(): void
    {
        $this->called[] = __FUNCTION__;
    }
}
