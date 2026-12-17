<?php

namespace WonderWp\Component\API\Annotation;

/**
 * Marks a public method of an API service as the admin-ajax action "<ShortClassName>.<method>".
 * Methods carrying neither this attribute nor #[WPApiEndpoint] are not exposed.
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
class WPAjaxEndpoint
{
    /**
     * @param bool        $public     Also reachable by logged-out visitors (wp_ajax_nopriv_*). Default: logged-in users only.
     * @param string|null $capability Checked with current_user_can() before the call. Null: no capability check.
     * @param bool|string $nonce      true: nonce action "<ShortClassName>.<method>", read from _ajax_nonce or _wpnonce;
     *                                string: custom nonce action; false: no nonce (explicit opt-out, e.g. public pages behind a cache).
     */
    public function __construct(
        public bool $public = false,
        public ?string $capability = null,
        public bool|string $nonce = true,
    ) {
    }
}
