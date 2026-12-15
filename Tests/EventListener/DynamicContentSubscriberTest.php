<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Tests\EventListener;

use Mautic\CoreBundle\Event\TokenReplacementEvent;
use Mautic\DynamicContentBundle\DynamicContentEvents;
use MauticPlugin\GranamCzechVocativeBundle\EventListener\DynamicContentSubscriber;
use MauticPlugin\GranamCzechVocativeBundle\Service\NameFactory;
use MauticPlugin\GranamCzechVocativeBundle\Service\NameToVocativeConverter;
use MauticPlugin\GranamCzechVocativeBundle\Tests\GranamTestWithMockery;
use Mockery\MockInterface;

class DynamicContentSubscriberTest extends GranamTestWithMockery
{
    /**
     * @test
     */
    public static function I_can_get_subscribed_events()
    {
        self::assertSame(
            [DynamicContentEvents::TOKEN_REPLACEMENT => ['onTokenReplacement', -10]],
            DynamicContentSubscriber::getSubscribedEvents()
        );
        $reflectionClass = new \ReflectionClass(DynamicContentSubscriber::class);
        self::assertTrue(
            $reflectionClass->hasMethod('onTokenReplacement'),
            'Used callback method does not exists: ' . DynamicContentSubscriber::class . '::onTokenReplacement'
        );
        $onTokenReplacement = $reflectionClass->getMethod('onTokenReplacement');
        self::assertTrue(
            $onTokenReplacement->isPublic(),
            'Used callback method is not public: ' . DynamicContentSubscriber::class . '::onTokenReplacement'
        );
    }

    /**
     * @test
     */
    public function I_can_use_callback()
    {
        $tokenToReplace = 'bar';
        $initialContent = "foo $tokenToReplace baz";
        $replacedToken = 'qux';
        $replacedContent = "foo $replacedToken baz";
        $converter = $this->createConverter($initialContent, [$tokenToReplace => $replacedToken]);
        $dynamicContentSubscriber = new DynamicContentSubscriber($converter);
        $tokenReplacementEvent = $this->mockery(TokenReplacementEvent::class);
        $tokenReplacementEvent->shouldReceive('getContent')
            ->once()
            ->withNoArgs()
            ->andReturn($initialContent);
        $tokenReplacementEvent->shouldReceive('setContent')
            ->once()
            ->andReturnUsing(function (string $contentToSet) use ($replacedContent) {
                self::assertSame($replacedContent, $contentToSet, 'Expected different replaced content');
                // this does not return anything, its just tests set value
            });
        /** @var TokenReplacementEvent $tokenReplacementEvent */
        $dynamicContentSubscriber->onTokenReplacement($tokenReplacementEvent);
    }

    /**
     * @test
     */
    public function Empty_dynamic_content_is_left_as_it_is()
    {
        $subscriber = new DynamicContentSubscriber(new NameToVocativeConverter(NameFactory::createCzechName()));
        foreach ([null, ''] as $emptyContent) {
            $event = new TokenReplacementEvent($emptyContent);
            $subscriber->onTokenReplacement($event);
            self::assertSame($emptyContent, $event->getContent());
        }
    }

    /**
     * @param string $initialContent
     * @param array $tokensToReplace
     * @return NameToVocativeConverter&MockInterface
     */
    private function createConverter(string $initialContent, array $tokensToReplace): NameToVocativeConverter
    {
        $converter = $this->mockery(NameToVocativeConverter::class);
        $converter->shouldReceive('findAndReplace')
            ->once()
            ->with($initialContent)
            ->andReturn($tokensToReplace);

        return $converter;
    }
}
