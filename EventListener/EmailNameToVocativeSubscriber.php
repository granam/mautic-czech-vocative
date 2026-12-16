<?php
namespace MauticPlugin\GranamCzechVocativeBundle\EventListener;

use Mautic\EmailBundle\EmailEvents;
use Mautic\EmailBundle\Event\EmailSendEvent;
use MauticPlugin\GranamCzechVocativeBundle\Service\NameToVocativeConverter;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class EmailNameToVocativeSubscriber implements EventSubscriberInterface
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
            EmailEvents::EMAIL_ON_SEND => ['onEmailGenerate', -999 /* lowest priority */],
            EmailEvents::EMAIL_ON_DISPLAY => ['onEmailGenerate', -999 /* lowest priority */],
        ];
    }

    /**
     * @param EmailSendEvent $event
     */
    public function onEmailGenerate(EmailSendEvent $event)
    {
        if ($event->inTokenizationMode()) {
            $this->replaceShortcodesByTokens($event);

            return;
        }
        $tokens = $event->getTokens();
        // Mautic replaces tokens by names only in the content, not in the subject and the plain text
        $content = \str_ireplace(\array_keys($tokens), $tokens, $event->getSubject() . $event->getPlainText())
            . $event->getContent(true /* with tokens replaced (to get names) */);
        $tokenList = $this->nameToVocativeConverter->findAndReplace($content);
        if (\count($tokenList) > 0) {
            $event->addTokens($tokenList);
            unset($tokenList);
        }
    }

    /**
     * A transport sending a whole batch at once (Amazon SES, SparkPost…) takes one email for all its recipients and
     * replaces the tokens in any order, so no token name may contain a contact's name or another token.
     */
    private function replaceShortcodesByTokens(EmailSendEvent $event): void
    {
        $subject = (string)$event->getSubject();
        $content = (string)$event->getContent();
        $plainText = (string)$event->getPlainText();
        $tokens = $event->getTokens();
        $tokenNames = [];
        $vocatives = [];
        foreach (\array_keys($this->nameToVocativeConverter->findAndReplace($subject . $plainText . $content)) as $shortcode) {
            $withName = \str_ireplace(\array_keys($tokens), $tokens, $shortcode);
            $tokenName = '{vocative=' . \md5($shortcode) . '}';
            $tokenNames[$shortcode] = $tokenName;
            $vocatives[$tokenName] = \strtr($withName, $this->nameToVocativeConverter->findAndReplace($withName));
        }
        if (\count($tokenNames) === 0) {
            return;
        }
        $event->setSubject(\strtr($subject, $tokenNames));
        $event->setContent(\strtr($content, $tokenNames));
        if ($plainText !== '') { // otherwise Mautic has just generated it from the content
            $event->setPlainText(\strtr($plainText, $tokenNames));
        }
        $event->addTokens($vocatives);
    }
}
