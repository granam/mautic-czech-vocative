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
            EmailEvents::EMAIL_ON_SEND => [
                ['insertSharedTokens', 999],
                // again, Mautic adds the preheader text at 200 and then looks for contact fields in the email at 0
                ['insertSharedTokens', 100],
                ['onEmailGenerate', -999 /* lowest priority */],
            ],
            EmailEvents::EMAIL_ON_DISPLAY => ['onEmailGenerate', -999 /* lowest priority */],
        ];
    }

    /**
     * Tokens given by the sender, by Mautic's API for example, are the same for a whole batch. Those with a shortcode
     * become a part of the email, so the shortcode gets the name of each recipient as any other.
     */
    public function insertSharedTokens(EmailSendEvent $event): void
    {
        if (!$event->inTokenizationMode()) {
            return;
        }
        $sharedTokens = \array_filter(
            \array_diff_key($event->getTokens(), $event->getTokens(false)),
            function ($value): bool {
                return \count($this->nameToVocativeConverter->findAndReplace((string)$value)) > 0;
            }
        );
        if (\count($sharedTokens) > 0) {
            $this->changeTexts($event, function (string $text, bool $isPlainText = false) use ($sharedTokens): string {
                // a tag in the plain text would make Mautic look for links only in <a>, so it would not track the others
                $values = $isPlainText ? \array_map('strip_tags', $sharedTokens) : $sharedTokens;

                return \str_ireplace(\array_keys($sharedTokens), $values, $text);
            });
        }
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
        $tokens = $event->getTokens();
        $newTokens = [];
        foreach ($event->getTokens(false) as $tokenName => $value) { // {subject} holds the original subject, for example
            $vocatives = $this->getVocatives((string)$value, $tokens);
            if (\count($vocatives) > 0) {
                $newTokens[$tokenName] = \strtr($value, $vocatives);
            }
        }
        $shortcodeTokens = [];
        $email = $event->getSubject() . $event->getContent() . $event->getPlainText();
        foreach ($this->getVocatives($email, $tokens) as $shortcode => $vocative) {
            $shortcodeTokens[$shortcode] = '{vocative=' . \md5($shortcode) . '}';
            $newTokens[$shortcodeTokens[$shortcode]] = $vocative;
        }
        if (\count($shortcodeTokens) > 0) {
            $this->changeTexts($event, function (string $text) use ($shortcodeTokens): string {
                return \strtr($text, $shortcodeTokens);
            });
        }
        $event->addTokens($newTokens);
    }

    private function changeTexts(EmailSendEvent $event, callable $change): void
    {
        $plainText = (string)$event->getPlainText();
        $event->setSubject($change((string)$event->getSubject()));
        $event->setContent($change((string)$event->getContent()));
        if ($plainText !== '') { // otherwise Mautic has just generated it from the content
            $event->setPlainText($change($plainText, true /* is plain text */));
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
