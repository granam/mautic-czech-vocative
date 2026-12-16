<?php
namespace MauticPlugin\BatchMailBundle;

use Mautic\EmailBundle\Helper\MailHelper;
use Mautic\EmailBundle\Mailer\Message\MauticMessage;
use Mautic\EmailBundle\Mailer\Transport\TokenTransportInterface;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\RawMessage;

/**
 * Works like the SparkPost plugin: one template for the whole batch, with variables named by the tokens of the first
 * recipient. The result goes to the recipients one by one over SMTP.
 */
class BatchTransport implements TransportInterface, TokenTransportInterface
{
    private TransportInterface $smtp;

    public function __construct(TransportInterface $smtp)
    {
        $this->smtp = $smtp;
    }

    public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
    {
        if (!$message instanceof MauticMessage || $message->getMetadata() === []) {
            return $this->smtp->send($message, $envelope);
        }
        $batch = $message->getMetadata();
        $toVariable = function (string $token): string {
            return '{{{ ' . strtoupper(preg_replace('/[^a-z0-9]+/i', '', $token)) . ' }}}';
        };
        $template = clone $message;
        $templateTokens = array_keys(reset($batch)['tokens']);
        MailHelper::searchReplaceTokens($templateTokens, array_map($toVariable, $templateTokens), $template);
        $sent = null;
        foreach ($batch as $address => $recipient) {
            $single = clone $template;
            $single->to(new Address($address));
            $single->getHeaders()->addTextHeader('X-Batch-Size', (string)count($batch));
            $variables = array_map($toVariable, array_keys($recipient['tokens']));
            MailHelper::searchReplaceTokens($variables, $recipient['tokens'], $single);
            $sent = $this->smtp->send($single);
        }

        return $sent;
    }

    public function getMaxBatchLimit(): int
    {
        return 100;
    }

    public function getBatchRecipientCount(Email $message, int $toBeAdded = 1, string $type = 'to'): int
    {
        return count($message->getTo()) + count($message->getCc()) + count($message->getBcc()) + $toBeAdded;
    }

    public function __toString(): string
    {
        return 'batch';
    }
}
