<?php
namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use MauticPlugin\BatchMailBundle\BatchTransportFactory;

return static function (ContainerConfigurator $configurator): void {
    $configurator->services()->set(BatchTransportFactory::class)->tag('mailer.transport_factory');
};
