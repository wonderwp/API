<?php

namespace WonderWp\Component\API;

use WonderWp\Component\API\Annotation\WPAjaxEndpoint;
use WonderWp\Component\API\Annotation\WPApiEndpoint;
use WonderWp\Component\API\Annotation\WPApiNamespace;
use WonderWp\Component\HttpFoundation\Request;
use WonderWp\Component\HttpFoundation\Result;
use WonderWp\Component\Service\AbstractService;

abstract class AbstractApiService extends AbstractService implements ApiServiceInterface
{
    /** @var Request */
    protected $request;

    protected function enableErrors()
    {
        error_reporting(E_ALL);
        ini_set('display_errors', 'on');
    }

    /** @inheritdoc */
    public function registerEndpoints()
    {
        $reflection = new \ReflectionClass($this);
        $className = $reflection->getShortName();

        $apiNamespaceAttribute = $this->readAttribute($reflection, WPApiNamespace::class);

        $registered = [];
        foreach ($this->listEndPoints() as $method) {
            if ($this->registerEndpointMethod($reflection, $apiNamespaceAttribute, $className, $method)) {
                $registered[] = $method;
            }
        }

        return $registered;
    }

    /**
     * Reads one method's attributes and registers it as a REST route or an admin-ajax action accordingly.
     *
     * @return bool Whether the method was registered somewhere.
     */
    private function registerEndpointMethod(\ReflectionClass $reflection, ?WPApiNamespace $apiNamespaceAttribute, string $className, string $method): bool
    {
        $reflectionMethod = $reflection->getMethod($method);
        $restAttribute    = $this->readAttribute($reflectionMethod, WPApiEndpoint::class);
        $ajaxAttribute    = $this->readAttribute($reflectionMethod, WPAjaxEndpoint::class);

        if ($restAttribute !== null) {
            $this->registerWPApiEndpoint($apiNamespaceAttribute, $restAttribute, $method);

            return true;
        }

        if ($this->hasLegacyEndpointDocblock($reflectionMethod)) {
            // Never expose a former REST handler as an admin-ajax action: it would lose its permission_callback.
            $this->warnLegacyEndpointDocblock($method);

            return false;
        }

        if ($ajaxAttribute !== null && $reflectionMethod->isPublic() && !$reflectionMethod->isStatic()) {
            $this->registerAdminEndpoint($className, $method, $ajaxAttribute);

            return true;
        }

        // Any other method (no attribute, protected/private, static, a REST permission/validation
        // callback, or a method inherited from the framework) is not exposed anywhere.
        return false;
    }

    private function warnLegacyEndpointDocblock(string $method): void
    {
        _doing_it_wrong(
            static::class . '::' . $method,
            'The @WPApiEndpoint docblock annotation is no longer read: use the #[WPApiEndpoint] attribute. This method is not exposed.',
            '2.0.0'
        );
    }

    /**
     * @template T of object
     * @param \ReflectionClass<object>|\ReflectionMethod $reflector
     * @param class-string<T> $attributeClass
     * @return T|null
     */
    private function readAttribute(\ReflectionClass|\ReflectionMethod $reflector, string $attributeClass): ?object
    {
        $attributes = $reflector->getAttributes($attributeClass);
        if ($attributes === []) {
            return null;
        }

        return $attributes[0]->newInstance();
    }

    private function hasLegacyEndpointDocblock(\ReflectionMethod $method): bool
    {
        $doc = $method->getDocComment();

        return is_string($doc) && preg_match('/@WPApiEndpoint\b/', $doc) === 1;
    }

    protected function executeEndPoint($method)
    {
        $this->setRequest(Request::getInstance());
        call_user_func([$this, $method]);
        wp_die();
    }

    /**
     * Nonce, then capability, before any service code runs. Ends the request with a 403 on failure.
     */
    protected function authorizeAjaxEndpoint(string $action, WPAjaxEndpoint $config): bool
    {
        if ($config->nonce !== false) {
            $nonceAction = is_string($config->nonce) ? $config->nonce : $action;
            if (false === check_ajax_referer($nonceAction, false, false)) {
                wp_die(-1, 403);

                return false;
            }
        }
        if ($config->capability !== null && !current_user_can($config->capability)) {
            wp_die(-1, 403);

            return false;
        }

        return true;
    }

    /**
     * @return array
     */
    protected function listEndPoints()
    {
        $exclude = ['__construct', 'registerEndpoints', 'listEndPoints'];
        $methods = array_diff(get_class_methods($this), $exclude);
        return $methods;
    }

    /**
     * @codeCoverageIgnore
     * @param mixed $request
     */
    public function setRequest($request)
    {
        $this->request = $request;
    }

    /**
     * @param Result $result
     * @param string $format
     *
     * @return Result
     */
    public function respond(Result $result, $format = 'json')
    {
        status_header($result->getCode());

        if ($format === 'json') {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=' . get_option('blog_charset'));
            }
            // HEX flags: "<", ">", "&", quotes are never emitted raw, even if the response ends up rendered as HTML.
            echo wp_json_encode($result->jsonSerialize(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        }

        return $result;
    }

    /**
     * Returns raw POST body values, exactly as sent by the client: nothing is sanitized, validated or unslashed.
     * Sanitize and validate every value (sanitize_text_field(), absint(), allowlists…) before using it.
     * Requesting a single key whose value is an array throws Symfony's BadRequestException.
     *
     * Only filled for an admin-ajax action, via executeEndPoint(): $this->request is null in a REST
     * handler (use the WP_REST_Request argument WordPress passes to the callback instead).
     *
     * @param string $paramName
     *
     * @return array|mixed
     */
    public function requestParameter($paramName = 'all')
    {
        if ($paramName == 'all') {
            return $this->request->request->all();
        } else {
            return $this->request->request->get($paramName);
        }
    }

    protected function registerWPApiEndpoint(?WPApiNamespace $apiNamespaceAttribute, WPApiEndpoint $apiEndpointAttribute, $method)
    {
        add_action('rest_api_init', function () use ($apiNamespaceAttribute, $apiEndpointAttribute, $method) {
            $namespace = $this->resolveApiNamespace($apiNamespaceAttribute, $apiEndpointAttribute, $method);
            if ($namespace === null) {
                return;
            }

            $namespaceAndVersion = $namespace . '/' . $apiEndpointAttribute->version;
            $handler = [$this, $method];

            $computedArgs = $this->recursiveBuildCallable($apiEndpointAttribute->args);

            if (!$this->validateSingleEndpointArgs($computedArgs, $method)) {
                return;
            }

            $computedArgs = $this->addRequiredArguments($computedArgs, $namespaceAndVersion . $apiEndpointAttribute->url);
            $computedArgs['callback'] = $handler;

            register_rest_route($namespaceAndVersion, $apiEndpointAttribute->url, $computedArgs);
        });
    }

    /**
     * The method's own namespace wins, then the class's #[WPApiNamespace]. Logs and returns null if neither is set.
     */
    private function resolveApiNamespace(?WPApiNamespace $apiNamespaceAttribute, WPApiEndpoint $apiEndpointAttribute, string $method): ?string
    {
        if ($apiEndpointAttribute->namespace) {
            return $apiEndpointAttribute->namespace;
        }

        if ($apiNamespaceAttribute && $apiNamespaceAttribute->namespace) {
            return $apiNamespaceAttribute->namespace;
        }

        _doing_it_wrong(
            static::class . '::' . $method,
            'WPApiEndpoint has no namespace (neither on the method nor on the class via #[WPApiNamespace]). The route is not registered.',
            '2.0.0'
        );

        return null;
    }

    /**
     * WPApiEndpoint args must describe a single endpoint (an associative array), not a list of endpoints.
     */
    private function validateSingleEndpointArgs(array $computedArgs, string $method): bool
    {
        if (array_filter(array_keys($computedArgs), 'is_int') !== []) {
            _doing_it_wrong(
                static::class . '::' . $method,
                'WPApiEndpoint args must describe a single endpoint, not a list of endpoints. The route is not registered.',
                '2.0.0'
            );

            return false;
        }

        return true;
    }

    /**
     * @param string $className
     * @param $method
     */
    protected function registerAdminEndpoint($className, $method, ?WPAjaxEndpoint $config = null)
    {
        $config  = $config ?? new WPAjaxEndpoint();
        $action  = $className . '.' . $method;
        $handler = function () use ($method, $action, $config) {
            if ($this->authorizeAjaxEndpoint($action, $config)) {
                $this->executeEndPoint($method);
            }
        };

        add_action('wp_ajax_' . $action, $handler);
        if ($config->public) {
            add_action('wp_ajax_nopriv_' . $action, $handler);
        }
    }

    private function recursiveBuildCallable($args = []) {
        foreach ($args as $param => $arg) {
            if (is_array($arg)) {
                $args[$param] = $this->recursiveBuildCallable($arg);
            }

            if (strpos($param, '_callback') !== false) {
                if (is_string($arg) && method_exists($this, $arg)) {
                    $args[$param] = [$this, $arg];
                }
            }
        }

        return $args;
    }

    /**
     * A route without an explicit permission_callback is denied to everyone (fail closed).
     * Public routes must say so: 'permission_callback' => '__return_true'.
     */
    private function addRequiredArguments(array $args, string $route): array
    {
        if (empty($args['permission_callback'])) {
            _doing_it_wrong(
                static::class . '::registerEndpoints',
                sprintf('The REST route %s has no permission_callback: it is denied to everyone. Use \'__return_true\' for a public route.', $route),
                '2.0.0'
            );
            $args['permission_callback'] = '__return_false';
        }

        return $args;
    }
}
