<?php
namespace MauticPlugin\BatchMailBundle;

use Mautic\EmailBundle\Swiftmailer\Transport\SparkpostTransport;

/**
 * Mautic's own SparkPost transport builds the message for the whole batch. What SparkPost does with it is done here:
 * every recipient gets the same template with own variables, over SMTP.
 */
class BatchTransport extends SparkpostTransport
{
    public function __construct()
    {
        // no API key and no client of the real service
    }

    public function start()
    {
        $this->started = true;
    }

    public function send(\Swift_Mime_SimpleMessage $message, &$failedRecipients = null)
    {
        $batch = $this->getSparkPostMessage($message);
        $smtp = new \Swift_Mailer(new \Swift_SmtpTransport('mailpit', 1025));
        $sentCount = 0;
        foreach ($batch['recipients'] as $recipient) {
            $variables = [];
            foreach ((array)$recipient['substitution_data'] as $name => $value) {
                $variables['{{{ ' . $name . ' }}}'] = $value;
            }
            $single = new \Swift_Message(strtr($batch['content']['subject'], $variables));
            $single->setFrom($message->getFrom());
            $single->setTo($recipient['address']['email']);
            $single->setBody(strtr($batch['content']['html'], $variables), 'text/html');
            $single->addPart(strtr($batch['content']['text'] ?? '', $variables), 'text/plain');
            $single->getHeaders()->addTextHeader('X-Batch-Size', (string)count($batch['recipients']));
            $sentCount += $smtp->send($single, $failedRecipients);
        }

        return $sentCount;
    }
}
