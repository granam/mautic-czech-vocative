<?php

/*
 * @copyright   2014 Mautic Contributors. All rights reserved
 * @author      Mautic
 *
 * @link        http://mautic.org
 *
 * @license     GNU/GPLv3 http://www.gnu.org/licenses/gpl-3.0.html
 */

namespace MauticPlugin\GranamCzechVocativeBundle\EventListener;

use Mautic\CoreBundle\Event as MauticEvents;
use Mautic\DynamicContentBundle\DynamicContentEvents;
use MauticPlugin\GranamCzechVocativeBundle\Service\NameToVocativeConverter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Class DynamicContentSubscriber.
 */
class DynamicContentSubscriber implements EventSubscriberInterface
{

    /**
     * @var NameToVocativeConverter
     */
    private $nameToVocativeConverter;

    public function __construct(NameToVocativeConverter $nameToVocativeConverter)
    {
        $this->nameToVocativeConverter = $nameToVocativeConverter;
    }

    /**
     * @return array
     */
    public static function getSubscribedEvents(): array
    {
        return [
            DynamicContentEvents::TOKEN_REPLACEMENT => ['onTokenReplacement', -10],
        ];
    }

    /**
     * @param MauticEvents\TokenReplacementEvent $event
     */
    public function onTokenReplacement(MauticEvents\TokenReplacementEvent $event)
    {
        $content = $event->getContent();
        if ((string)$content === '') { // null in a dynamic content without any text
            return;
        }
        $tokenList = $this->nameToVocativeConverter->findAndReplace($content);
        if (\count($tokenList) > 0) {
            $content = \str_replace(\array_keys($tokenList), \array_values($tokenList), $content);
        }
        $event->setContent($content);
    }
}