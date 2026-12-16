<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Core\EventListener;

use MauticPlugin\GranamCzechVocativeBundle\Core\Shortcode\ShortcodeConverter;
use Mautic\CoreBundle\Event\TokenReplacementEvent;
use Mautic\DynamicContentBundle\DynamicContentEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class DynamicContentSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly ShortcodeConverter $shortcodeConverter)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            DynamicContentEvents::TOKEN_REPLACEMENT => ['onTokenReplacement', -10], // after contact fields
        ];
    }

    public function onTokenReplacement(TokenReplacementEvent $event): void
    {
        $content = (string)$event->getContent(); // null in a dynamic content without any text
        $vocatives = $this->shortcodeConverter->findAndReplace($content);
        if (\count($vocatives) > 0) {
            $event->setContent(\strtr($content, $vocatives));
        }
    }
}
