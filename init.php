<?php

defined('ABSPATH') || exit;

use WonderWp\Component\Service\ServiceInterface;
use WonderWp\Component\PluginSkeleton\ManagerInterface;
use WonderWp\Component\DependencyInjection\Container;
use WonderWp\Component\API\ApiServiceInterface;

add_action('wwp.abstract_manager.run', 'wwp_register_api_service_towards_manager', 10, 2);

function wwp_register_api_service_towards_manager(ManagerInterface $manager, Container $container)
{
    // Apis
    if (!$manager->hasService(ServiceInterface::API_SERVICE_NAME)) {
        return;
    }

    $apiService = $manager->getService(ServiceInterface::API_SERVICE_NAME);
    if ($apiService instanceof ApiServiceInterface) {
        $apiService->registerEndpoints();
    }
}
