<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Tests\DependencyInjection;

use Mautic\CoreBundle\Event\TokenReplacementEvent;
use Mautic\CoreBundle\Helper\CoreParametersHelper;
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
     * @dataProvider provideShortcode
     */
    public function Bundle_converts_names_in_mautic_events(string $shortcode, string $expected): void
    {
        $dispatcher = $this->createContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcher::class, $dispatcher);

        $dynamicContent = new TokenReplacementEvent("Ahoj $shortcode!");
        $dispatcher->dispatch($dynamicContent, DynamicContentEvents::TOKEN_REPLACEMENT);
        self::assertSame("Ahoj $expected!", $dynamicContent->getContent());

        $email = new EmailSendEvent(null, ['content' => "Ahoj $shortcode!"]);
        $dispatcher->dispatch($email, EmailEvents::EMAIL_ON_SEND);
        self::assertSame("Ahoj $expected!", $email->getContent(true));
    }

    /** @return array<array{string, string}> */
    public static function provideShortcode(): array
    {
        return [
            ['[Karel|vocative]', 'Karle'],
            ['[Karel|vocative_cs]', 'Karle'],
            ['[Karel|vocative(lang=cs_CZ)]', 'Karle'],
            ['[Karel|vocative_pl]', 'Karel'],
            ['[android|vocative]', 'Androide'],
            ['[Ond&rcaron;ej|vocative]', 'Ondřeji'],
            ['[Roman|vocative(sirius,andromeda,fill your name please!)]', 'Sirie'],
            ['[Gloria|vocative(sirius,andromeda,fill your name please!)]', 'Andromedo'],
            ['[|vocative(sirius,andromeda,fill your name please!)]', 'fill your name please!'],
            ['[richard|vocative(,For gentlemen only!)]', 'Richarde'],
            ['[monika|vocative(,For gentlemen only!)]', 'For gentlemen only!'],
            ['[  |vocative(Karel,Monika)]', ''],
            ['[  |vocative(Karel,Monika,Batman)]', 'Batmane'],
            ['[Ljubov|vocative(pane,paní)]', 'Paní'],
        ];
    }

    private function createContainer(): ContainerBuilder
    {
        $extension = (new GranamCzechVocativeBundle())->getContainerExtension();
        self::assertNotNull($extension, 'Mautic would not find the services');
        $container = new ContainerBuilder();
        $container->register('event_dispatcher', EventDispatcher::class)->setPublic(true);
        $container->register('mautic.helper.core_parameters', CoreParametersHelper::class)->setSynthetic(true);
        $container->addCompilerPass(new RegisterListenersPass());
        $container->registerExtension($extension);
        $container->loadFromExtension($extension->getAlias());
        $container->compile();
        $container->set('mautic.helper.core_parameters', $this->createMock(CoreParametersHelper::class));

        return $container;
    }
}
