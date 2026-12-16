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
        // Mautic replaces tokens by names only in the content, not in the subject and the plain text. The plain text is
        // last, because Mautic generates its headings in upper case and the first of two same shortcodes wins.
        $content = \str_ireplace(\array_keys($tokens), $tokens, (string)$event->getSubject())
            . $event->getContent(true /* with tokens replaced (to get names) */)
            . \str_ireplace(\array_keys($tokens), $tokens, (string)$event->getPlainText());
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
        $newNames = [];
        $newTokens = [];
        foreach ($this->getVocatives($subject . $content . $plainText, $tokens) as $shortcode => $vocative) {
            $newNames[$shortcode] = '{vocative=' . \md5($shortcode) . '}';
            $newTokens[$newNames[$shortcode]] = $vocative;
        }
        // {subject} holds the original subject, for example. Only tokens set for this very recipient may change: Mautic
        // keeps the global ones for the next recipient, who would get the name of this one.
        foreach ($event->getTokens(false) as $tokenName => $value) {
            $vocatives = $this->getVocatives((string)$value, $tokens);
            if (\count($vocatives) > 0) {
                $newTokens[$tokenName] = \strtr($value, $vocatives);
            }
        }
        $event->addTokens($newTokens);
        if (\count($newNames) === 0) {
            return;
        }
        $event->setSubject(\str_ireplace(\array_keys($newNames), $newNames, $subject));
        $event->setContent(\str_ireplace(\array_keys($newNames), $newNames, $content));
        if ($plainText !== '') { // otherwise Mautic has just generated it from the content
            $event->setPlainText(\str_ireplace(\array_keys($newNames), $newNames, $plainText));
        }
    }

    /**
     * @param array<string, mixed> $tokens
     * @return array<string, string> vocatives by their shortcodes, which are kept as they are in the text
     */
    private function getVocatives(string $text, array $tokens): array
    {
        $vocatives = [];
        foreach (\array_keys($this->nameToVocativeConverter->findAndReplace($text)) as $shortcode) {
            $withName = \str_ireplace(\array_keys($tokens), $tokens, $shortcode);
            $vocatives[$shortcode] = \strtr($withName, $this->nameToVocativeConverter->findAndReplace($withName));
        }

        return $vocatives;
    }
}
