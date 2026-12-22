<?php

declare(strict_types=1);

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->autoconfigure();

    $services
        ->load('Ecourty\\MarkdownNegotiationBundle\\Tests\\App\\Controller\\', __DIR__ . '/../Controller/')
        ->tag('controller.service_arguments');
};
