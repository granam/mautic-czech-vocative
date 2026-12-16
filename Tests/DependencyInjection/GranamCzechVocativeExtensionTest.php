<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Tests\DependencyInjection;

use Mautic\CoreBundle\Event\TokenReplacementEvent;
use Mautic\DynamicContentBundle\DynamicContentEvents;
use Mautic\EmailBundle\EmailEvents;
use Mautic\EmailBundle\Event\EmailSendEvent;
use MauticPlugin\GranamCzechVocativeBundle\GranamCzechVocativeBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\EventDispatcher\DependencyInjection\RegisterListenersPass;
use Symfony\Component\EventDispatcher\EventDispatcher;

class GranamCzechVocativeExtensionTest extends TestCase
{
    /**
     * @test
     */
    public function Bundle_registers_its_services_and_listens_to_mautic_events()
    {
        $container = $this->createContainer();
        $serviceIds = \array_values(\array_filter($container->getServiceIds(), static function (string $serviceId): bool {
            return \strpos($serviceId, 'plugin.vocative.') === 0;
        }));
        \sort($serviceIds);
        self::assertSame(
            [
                'plugin.vocative.czech_name',
                'plugin.vocative.dynamic.content.subscriber',
                'plugin.vocative.emailNameToVocative.subscriber',
                'plugin.vocative.name_converter',
            ],
            $serviceIds
        );

        $dispatcher = $container->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcher::class, $dispatcher);
        $listenerCounts = [
            EmailEvents::EMAIL_ON_SEND => 2,
            EmailEvents::EMAIL_ON_DISPLAY => 1,
            DynamicContentEvents::TOKEN_REPLACEMENT => 1,
        ];
        foreach ($listenerCounts as $eventName => $listenerCount) {
            self::assertCount($listenerCount, $dispatcher->getListeners($eventName), $eventName);
        }

        $dynamicContent = new TokenReplacementEvent('Ahoj [Karel|vocative]!');
        $dispatcher->dispatch($dynamicContent, DynamicContentEvents::TOKEN_REPLACEMENT);
        self::assertSame('Ahoj Karle!', $dynamicContent->getContent());

        $email = new EmailSendEvent(null, ['content' => 'Ahoj [Karel|vocative]!']);
        $dispatcher->dispatch($email, EmailEvents::EMAIL_ON_SEND);
        self::assertSame('Ahoj Karle!', $email->getContent(true));
    }

    private function createContainer(): ContainerBuilder
    {
        $extension = (new GranamCzechVocativeBundle())->getContainerExtension();
        self::assertNotNull($extension, 'Mautic would not find the services');
        $container = new ContainerBuilder();
        $container->register('event_dispatcher', EventDispatcher::class)->setPublic(true);
        $container->addCompilerPass(new RegisterListenersPass());
        $container->registerExtension($extension);
        $container->loadFromExtension($extension->getAlias());
        $container->compile();

        return $container;
    }
}
