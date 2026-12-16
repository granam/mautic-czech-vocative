<?php
namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use MauticPlugin\GranamCzechVocativeBundle\CzechVocative\CzechName;
use MauticPlugin\GranamCzechVocativeBundle\EventListener\DynamicContentSubscriber;
use MauticPlugin\GranamCzechVocativeBundle\EventListener\EmailNameToVocativeSubscriber;
use MauticPlugin\GranamCzechVocativeBundle\Service\NameFactory;
use MauticPlugin\GranamCzechVocativeBundle\Service\NameToVocativeConverter;

// Without this file Mautic makes a service of every class of the plugin, even of those that are none, and fails.
return static function (ContainerConfigurator $configurator): void {
    $services = $configurator->services()->defaults()->public();

    $services->set('plugin.vocative.czech_name', CzechName::class)
        ->factory([NameFactory::class, 'createCzechName']);

    $services->set('plugin.vocative.name_converter', NameToVocativeConverter::class)
        ->args([service('plugin.vocative.czech_name')]);

    $services->set('plugin.vocative.emailNameToVocative.subscriber', EmailNameToVocativeSubscriber::class)
        ->args([service('plugin.vocative.name_converter')])
        ->tag('kernel.event_subscriber');

    $services->set('plugin.vocative.dynamic.content.subscriber', DynamicContentSubscriber::class)
        ->args([service('plugin.vocative.name_converter')])
        ->tag('kernel.event_subscriber');
};
