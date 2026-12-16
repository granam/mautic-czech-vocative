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
            self::assertTrue(\is_array($reaction));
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
        self::assertNotEmpty($lookedForEvents);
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
        self::assertTrue(\is_array($wrappedPriority));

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
        self::assertTrue(true);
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
        $email = [
            'subject' => 'Ahoj [{contactfield=firstname}|vocative]!',
            'content' => '<title>{subject}</title>Milý [{contactfield=firstname}|vocative], alias'
                . ' [{contactfield=firstname}|vocative(sirius,andromeda,Friend!)], pevné [Cassandra|vocative],'
                . ' běžné {contactfield=firstname}, {unsubscribe_url}',
            // as Mautic 4.4 generates it from a heading
            'plainText' => 'MILÝ [{CONTACTFIELD=FIRSTNAME}|VOCATIVE(,,FRIEND!)] [ {contactfield=firstname} | vocative ]',
        ];
        $templates = [];
        $tokensByRecipient = [];
        foreach (['Karel', 'Jana', ''] as $name) {
            $event = $this->createBatchEvent($email);
            $this->sendLikeMautic($subscriber, $event, $name);
            // the next recipient gets the email as it is after the previous one, see MailHelper::dispatchSendEvent()
            $email = [
                'subject' => $event->getSubject(),
                'content' => $event->getContent(),
                'plainText' => $event->getPlainText(),
            ];
            $templates[] = \array_values($email);
            $tokensByRecipient[] = $event->getTokens();
        }

        self::assertSame([$templates[0], $templates[0], $templates[0]], $templates, 'One email is sent to the whole batch');
        self::assertSame(
            [
                [
                    'Ahoj Karle!',
                    '<title>Ahoj Karle!</title>Milý Karle, alias Sirie, pevné Cassandro, běžné Karel, https://example.com/[x]',
                    'MILÝ Karle Karle',
                ],
                [
                    'Ahoj Jano!',
                    '<title>Ahoj Jano!</title>Milý Jano, alias Andromedo, pevné Cassandro, běžné Jana, https://example.com/[x]',
                    'MILÝ Jano Jano',
                ],
                [
                    'Ahoj !',
                    '<title>Ahoj !</title>Milý , alias Friend!, pevné Cassandro, běžné , https://example.com/[x]',
                    'MILÝ FRIEND! ',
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

    /**
     * @test
     */
    public function Batch_recipients_get_vocative_from_token_given_by_the_sender()
    {
        $subscriber = new EmailNameToVocativeSubscriber(new NameToVocativeConverter(NameFactory::createCzechName()));
        $sharedTokens = [
            '{greeting}' => '<b>Ahoj [{contactfield=firstname}|vocative]</b>, {contactfield=firstname}: {subject} {signature}',
            '{unused}' => 'x',
        ];
        $email = ['subject' => 'Novinky', 'content' => '<p>{greeting}</p>', 'plainText' => '{GREETING}'];
        $texts = [];
        foreach (['Karel', 'Jana'] as $name) {
            $event = $this->createBatchEvent($email, $sharedTokens);
            $this->sendLikeMautic($subscriber, $event, $name);
            $event->addTokens(['{signature}' => 'Majitel']); // Mautic changes the signature as the last step
            $email = [
                'subject' => $event->getSubject(),
                'content' => $event->getContent(),
                'plainText' => $event->getPlainText(),
            ];
            $tokens = $event->getTokens();
            $texts[] = \str_ireplace(\array_keys($tokens), $tokens, [$event->getContent(), $event->getPlainText()]);
        }

        self::assertSame(
            [
                ['<p><b>Ahoj Karle</b>, Karel: Novinky Majitel</p>', 'Ahoj Karle, Karel: Novinky Majitel'],
                ['<p><b>Ahoj Jano</b>, Jana: Novinky Majitel</p>', 'Ahoj Jano, Jana: Novinky Majitel'],
            ],
            $texts
        );
    }

    /**
     * Calls the listeners in the order of their priorities, with the tokens Mautic itself adds between them.
     */
    private function sendLikeMautic(EmailNameToVocativeSubscriber $subscriber, EmailSendEvent $event, string $name)
    {
        $listeners = EmailNameToVocativeSubscriber::getSubscribedEvents()[EmailEvents::EMAIL_ON_SEND];
        if (!\is_array($listeners[0])) {
            $listeners = [$listeners];
        }
        foreach ($listeners as list($method, $priority)) {
            if ($priority < 0) {
                // Mautic looks for contact fields only in the email itself, not in the tokens
                $event->addTokens(TokenHelper::findLeadTokens(
                    $event->getSubject() . $event->getContent() . $event->getPlainText(),
                    ['firstname' => $name]
                ));
                $event->addTokens([
                    '{subject}' => $event->getSubject(),
                    '{unsubscribe_url}' => 'https://example.com/[x]',
                    '{signature}' => 'default one',
                ]);
            }
            $subscriber->$method($event);
        }
    }

    private function createBatchEvent(array $arguments, array $sharedTokens = []): EmailSendEvent
    {
        $event = new class(null, $arguments) extends EmailSendEvent {
            public $sharedTokens = [];

            public function inTokenizationMode()
            {
                return true;
            }

            public function getTokens($includeGlobal = true)
            {
                return \array_merge($includeGlobal ? $this->sharedTokens : [], parent::getTokens($includeGlobal));
            }
        };
        $event->sharedTokens = $sharedTokens;

        return $event;
    }

    /**
     * @test
     */
    public function Alias_keeps_its_letter_case_even_if_generated_plain_text_has_it_in_upper_case()
    {
        $subscriber = new EmailNameToVocativeSubscriber(new NameToVocativeConverter(NameFactory::createCzechName()));
        $event = new EmailSendEvent(null, [
            'content' => '<h1>Ahoj [{contactfield=firstname}|vocative(,,friend!)]</h1>',
            'plainText' => 'AHOJ [{CONTACTFIELD=FIRSTNAME}|VOCATIVE(,,FRIEND!)]',
            'tokens' => ['{contactfield=firstname}' => ''],
        ]);

        $subscriber->onEmailGenerate($event);

        $tokens = $event->getTokens();
        self::assertSame(
            ['<h1>Ahoj friend!</h1>', 'AHOJ friend!'],
            \str_ireplace(\array_keys($tokens), $tokens, [$event->getContent(), $event->getPlainText()])
        );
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
