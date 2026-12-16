<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Core\EventListener;

use MauticPlugin\GranamCzechVocativeBundle\Core\Form\MainLanguageType;
use MauticPlugin\GranamCzechVocativeBundle\Core\Language\LanguageResolver;
use Mautic\ConfigBundle\ConfigEvents;
use Mautic\ConfigBundle\Event\ConfigBuilderEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class ConfigSubscriber implements EventSubscriberInterface
{
    /** The same in every vocative plugin, so all of them together have a single tab. */
    public const FORM_ALIAS = 'vocativeconfig';

    public function __construct(private readonly LanguageResolver $languageResolver)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ConfigEvents::CONFIG_ON_GENERATE => 'onConfigGenerate',
        ];
    }

    public function onConfigGenerate(ConfigBuilderEvent $event): void
    {
        if (\count($this->languageResolver->getInstalledLanguages()) < 2) {
            return;
        }
        $event->addForm([
            'bundle' => 'VocativeBundle',
            'formAlias' => self::FORM_ALIAS,
            'formType' => MainLanguageType::class,
            'parameters' => [LanguageResolver::MAIN_LANGUAGE_SETTING => null],
        ]);
    }
}
