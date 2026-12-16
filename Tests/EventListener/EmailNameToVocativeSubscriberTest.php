<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Tests\EventListener;

use Mautic\EmailBundle\EmailEvents;
use Mautic\EmailBundle\Event\EmailSendEvent;
use Mautic\LeadBundle\EventListener\EmailSubscriber;
use Mautic\LeadBundle\Helper\TokenHelper;
use MauticPlugin\GranamCzechVocativeBundle\EventListener\EmailNameToVocativeSubscriber;
use MauticPlugin\GranamCzechVocativeBundle\Service\NameFactory;
use MauticPlugin\GranamCzechVocativeBundle\Service\NameToVocativeConverter;
use MauticPlugin\GranamCzechVocativeBundle\Tests\GranamTestWithMockery;
use Mockery\MockInterface;

class EmailNameToVocativeSubscriberTest extends GranamTestWithMockery
{

    /**
     * @test
     */
    public function Conversion_reacts_both_on_send_and_view_of_email()
    {
        self::assertEquals(
            array_keys(EmailNameToVocativeSubscriber::getSubscribedEvents()),
            [EmailEvents::EMAIL_ON_SEND, EmailEvents::EMAIL_ON_DISPLAY]
        );
    }

    /**
     * @test
     */
    public function Conversion_has_lower_priority_than_lead_events()
    {
        $leadEmailEventPriorities = $this->getLeadEmailEventsPriorities();
        foreach (EmailNameToVocativeSubscriber::getSubscribedEvents() as $eventName => $reaction) {
            $lastListener = \end($reaction);
            $priority = $this->filterPriorityValue(\is_array($lastListener) ? $lastListener : $reaction);
            self::assertArrayHasKey($eventName, $leadEmailEventPriorities);
            self::assertLessThan($leadEmailEventPriorities[$eventName], $priority);
        }
    }

    /**
     * By event name indexed priorities
     * @return array|int[]
     */
    private function getLeadEmailEventsPriorities(): array
    {
        $subscribedEvents = EmailSubscriber::getSubscribedEvents();
        $lookedForEvents = [EmailEvents::EMAIL_ON_SEND, EmailEvents::EMAIL_ON_DISPLAY];
        $watchedEvents = \array_filter(
            $subscribedEvents,
            function ($value) use ($subscribedEvents, $lookedForEvents) {
                $eventName = \array_search($value, $subscribedEvents, true);

                return \in_array($eventName, $lookedForEvents, true);
            }
        );
        $priorities = [];
        foreach ($watchedEvents as $eventName => $reaction) {
            $priority = $this->filterPriorityValue($reaction);
            $priorities[$eventName] = $priority;
        }
        self::assertCount(\count($lookedForEvents), $priorities);

        return $priorities;
    }

    private function filterPriorityValue(array $reaction)
    {
        $wrappedPriority = \array_filter($reaction, function ($value) {
            return \is_numeric($value);
        });

        return current($wrappedPriority);
    }

    /**
     * @test
     */
    public function I_got_names_converted_in_email()
    {
        $subscriber = new EmailNameToVocativeSubscriber($this->createNameToVocativeConverter($toVocalize = 'foo [bar|vocative] baz', ['bar' => 'qux']));
        $emailSendEvent = $this->createEmailSentEvent($toVocalize, ['bar' => 'qux']);
        $subscriber->onEmailGenerate($emailSendEvent);
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
    }

    /**
     * @test
     */
    public function Name_is_converted_even_if_only_the_subject_or_the_plain_text_has_the_shortcode()
    {
        $shortcode = 'Ahoj [{contactfield=firstname}|vocative]!';
        foreach (['subject', 'plainText'] as $onlyPlace) {
            $event = new EmailSendEvent(null, [
                'content' => 'no name here',
                $onlyPlace => $shortcode,
                'tokens' => ['{contactfield=firstname}' => 'Karel'],
            ]);
            $subscriber = new EmailNameToVocativeSubscriber(new NameToVocativeConverter(NameFactory::createCzechName()));
            $subscriber->onEmailGenerate($event);
            $tokens = $event->getTokens();
            // the same replacement as in MailHelper::searchReplaceTokens()
            self::assertSame('Ahoj Karle!', \str_ireplace(\array_keys($tokens), $tokens, $shortcode), $onlyPlace);
        }
    }

    /**
     * @test
     * @dataProvider provideBatchReplacement
     */
    public function Every_recipient_of_a_batch_gets_own_name(callable $replaceLikeTransport)
    {
        $subscriber = new EmailNameToVocativeSubscriber(new NameToVocativeConverter(NameFactory::createCzechName()));
        $original = [
            'subject' => 'Ahoj [{contactfield=firstname}|vocative]!',
            'content' => '<p>Milý [{contactfield=firstname}|vocative], alias [{contactfield=firstname}|vocative(sirius,andromeda)],'
                . ' pevné [Cassandra|vocative], běžné {contactfield=firstname}</p>',
            'plainText' => 'Milý [ {contactfield=firstname} | vocative ]',
        ];
        $templates = [];
        $tokensByRecipient = [];
        foreach (['Karel', 'Jana', ''] as $name) {
            // Mautic gives every recipient the original email again, see MailHelper::dispatchSendEvent()
            $event = $this->createBatchEvent($original + ['tokens' => ['{contactfield=firstname}' => $name]]);
            $subscriber->onEmailGenerate($event);
            $templates[] = [$event->getSubject(), $event->getContent(), $event->getPlainText()];
            $tokensByRecipient[] = $event->getTokens();
        }

        self::assertSame([$templates[0], $templates[0], $templates[0]], $templates, 'One email is sent to the whole batch');
        self::assertSame(
            [
                [
                    'Ahoj Karle!',
                    '<p>Milý Karle, alias Sirie, pevné Cassandro, běžné Karel</p>',
                    'Milý Karle',
                ],
                [
                    'Ahoj Jano!',
                    '<p>Milý Jano, alias Andromedo, pevné Cassandro, běžné Jana</p>',
                    'Milý Jano',
                ],
                [
                    'Ahoj !',
                    '<p>Milý , alias , pevné Cassandro, běžné </p>',
                    'Milý ',
                ],
            ],
            \array_map(
                function (array $tokens) use ($replaceLikeTransport, $templates, $tokensByRecipient): array {
                    return $replaceLikeTransport($templates[0], $tokens, $tokensByRecipient[0]);
                },
                $tokensByRecipient
            )
        );
    }

    /**
     * @test
     */
    public function Alias_keeps_its_letter_case_even_if_generated_plain_text_has_it_in_upper_case()
    {
        $subscriber = new EmailNameToVocativeSubscriber(new NameToVocativeConverter(NameFactory::createCzechName()));
        $event = new EmailSendEvent(null, ['tokens' => ['{contactfield=firstname}' => '']]);
        $event->setContent('<h1>Ahoj [{contactfield=firstname}|vocative(,,friend!)]</h1>');
        self::assertStringContainsString('FRIEND!', $event->getPlainText());

        $subscriber->onEmailGenerate($event);

        $tokens = $event->getTokens();
        self::assertSame('<h1>Ahoj friend!</h1>', \str_ireplace(\array_keys($tokens), $tokens, $event->getContent()));
    }

    /**
     * @test
     */
    public function Batch_recipient_gets_vocative_even_in_generated_plain_text()
    {
        $subscriber = new EmailNameToVocativeSubscriber(new NameToVocativeConverter(NameFactory::createCzechName()));
        $event = $this->createBatchEvent(['tokens' => ['{contactfield=firstname}' => 'Karel']]);
        // another subscriber setting the content first makes Mautic generate the plain text, with headings in upper case
        $event->setContent('<h1>Ahoj [{contactfield=firstname}|vocative]</h1>');
        self::assertStringContainsString('|VOCATIVE]', $event->getPlainText());

        $subscriber->onEmailGenerate($event);

        $tokens = $event->getTokens();
        self::assertSame('AHOJ Karle', \trim(\str_ireplace(\array_keys($tokens), $tokens, $event->getPlainText())));
    }

    /**
     * @test
     */
    public function Batch_recipient_gets_every_alias_in_its_own_letter_case()
    {
        $subscriber = new EmailNameToVocativeSubscriber(new NameToVocativeConverter(NameFactory::createCzechName()));
        $event = $this->createBatchEvent([
            'subject' => '[{contactfield=firstname}|vocative(,,FRIEND!)]',
            'content' => '[{contactfield=firstname}|vocative(,,friend!)]',
            'tokens' => ['{contactfield=firstname}' => ''],
        ]);

        $subscriber->onEmailGenerate($event);

        $tokens = $event->getTokens();
        self::assertSame(
            ['FRIEND!', 'friend!'],
            \str_ireplace(\array_keys($tokens), $tokens, [$event->getSubject(), $event->getContent()])
        );
    }

    /**
     * @test
     */
    public function Batch_recipient_gets_vocative_even_from_value_of_another_token()
    {
        $subscriber = new EmailNameToVocativeSubscriber(new NameToVocativeConverter(NameFactory::createCzechName()));
        $event = $this->createBatchEvent([
            'content' => '<title>{subject}</title>',
            'plainText' => 'HEADING {SUBJECT}', // as Mautic generates it
            'tokens' => [
                '{subject}' => 'Ahoj [{contactfield=firstname}|vocative]!',
                '{contactfield=firstname}' => 'Karel',
                '{unsubscribe_url}' => 'https://example.com/[x]',
            ],
        ]);

        $subscriber->onEmailGenerate($event);

        $tokens = $event->getTokens();
        self::assertSame(
            ['<title>Ahoj Karle!</title>', 'HEADING Ahoj Karle!'],
            \str_ireplace(\array_keys($tokens), $tokens, [$event->getContent(), $event->getPlainText()])
        );
        self::assertSame('https://example.com/[x]', $tokens['{unsubscribe_url}']);
    }

    /**
     * @test
     */
    public function Batch_recipient_gets_vocative_from_token_given_by_the_sender()
    {
        $subscriber = new EmailNameToVocativeSubscriber(new NameToVocativeConverter(NameFactory::createCzechName()));
        $arguments = ['subject' => 'Novinky', 'content' => '<body><p>{greeting}</p></body>', 'plainText' => '{GREETING}'];
        $event = new class(null, $arguments) extends EmailSendEvent {
            public function inTokenizationMode(): bool
            {
                return true;
            }

            public function getTokens($includeGlobal = true): array
            {
                $greeting = '<b>Ahoj [{contactfield=firstname}|vocative]</b>, {contactfield=firstname}: {subject} {signature}';
                $sharedTokens = $includeGlobal ? ['{greeting}' => $greeting, '{unused}' => 'x'] : [];

                return \array_merge($sharedTokens, parent::getTokens($includeGlobal));
            }
        };

        $listeners = EmailNameToVocativeSubscriber::getSubscribedEvents()[EmailEvents::EMAIL_ON_SEND];
        foreach ($listeners as [$method, $priority]) {
            if ($priority === 100) { // Mautic has just added the preheader text, its priority is 200
                $event->setContent(\str_replace('<body>', '<body>{greeting}', $event->getContent()));
            }
            if ($priority > 0) {
                $subscriber->$method($event);
            }
        }
        // Mautic looks for contact fields only in the email itself, not in the tokens
        $event->addTokens(TokenHelper::findLeadTokens($event->getContent(), ['firstname' => 'Karel']));
        $event->addTokens(['{subject}' => $event->getSubject(), '{signature}' => 'default one']);
        $subscriber->onEmailGenerate($event);

        $tokens = ['{signature}' => 'Majitel'] + $event->getTokens(); // Mautic changes the signature as the last step
        self::assertSame(
            [
                '<body><b>Ahoj Karle</b>, Karel: Novinky Majitel<p><b>Ahoj Karle</b>, Karel: Novinky Majitel</p></body>',
                'Ahoj Karle, Karel: Novinky Majitel',
            ],
            \str_ireplace(\array_keys($tokens), $tokens, [$event->getContent(), $event->getPlainText()])
        );
    }

    public static function provideBatchReplacement(): array
    {
        return [
            'tokens in their order (Mautic itself)' => [
                function (array $template, array $tokens): array {
                    return \str_ireplace(\array_keys($tokens), $tokens, $template);
                },
            ],
            'sorted tokens (Amazon SES)' => [
                function (array $template, array $tokens): array {
                    \ksort($tokens);

                    return \str_ireplace(\array_keys($tokens), $tokens, $template);
                },
            ],
            'variables named by the tokens of the first recipient (SparkPost, Mailjet)' => [
                function (array $template, array $tokens, array $firstRecipientTokens): array {
                    $toVariable = function (string $token): string {
                        return '{{{ ' . \strtoupper(\preg_replace('/[^a-z0-9]+/i', '', $token)) . ' }}}';
                    };
                    $templateTokens = \array_keys($firstRecipientTokens);
                    $template = \str_ireplace($templateTokens, \array_map($toVariable, $templateTokens), $template);

                    return \str_replace(\array_map($toVariable, \array_keys($tokens)), $tokens, $template);
                },
            ],
        ];
    }

    private function createBatchEvent(array $arguments): EmailSendEvent
    {
        return new class(null, $arguments) extends EmailSendEvent {
            public function inTokenizationMode(): bool
            {
                return true;
            }
        };
    }

    /**
     * @param string $toVocalize
     * @param array $tokensToReplace
     * @return EmailSendEvent&MockInterface
     */
    private function createEmailSentEvent(string $toVocalize, array $tokensToReplace): EmailSendEvent
    {
        $emailSendEvent = $this->mockery(EmailSendEvent::class);
        $emailSendEvent->shouldReceive('getContent')
            ->once()
            ->with(true)// with tokens replaced
            ->andReturn($toVocalize);
        $emailSendEvent->shouldReceive('getSubject')
            ->once()
            ->andReturn('');
        $emailSendEvent->shouldReceive('getPlainText')
            ->once()
            ->andReturn('');
        $emailSendEvent->shouldReceive('inTokenizationMode')
            ->andReturn(false);
        $emailSendEvent->shouldReceive('getTokens')
            ->andReturn([]);
        $emailSendEvent->shouldReceive('addTokens')
            ->once()
            ->with($tokensToReplace)
            ->andReturn('');

        return $emailSendEvent;
    }

    /**
     * @param string $toVocative
     * @param array $previousToReplacedTokens
     * @return NameToVocativeConverter&MockInterface
     */
    private function createNameToVocativeConverter(string $toVocative, array $previousToReplacedTokens): NameToVocativeConverter
    {
        $nameConverter = $this->mockery(NameToVocativeConverter::class);
        $nameConverter->shouldReceive('findAndReplace')
            ->zeroOrMoreTimes()
            ->with($toVocative)
            ->andReturn($previousToReplacedTokens);

        return $nameConverter;
    }
}
