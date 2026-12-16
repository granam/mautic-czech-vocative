<?php
// Sends a real email through the installed Mautic to a contact and checks in Mailpit that the plugin vocalized it.

require __DIR__ . '/functions.php';

$recipient = 'karel.' . time() . '@example.com';

$contact = request('POST', "$mautic/api/contacts/new", ['firstname' => 'Karel', 'email' => $recipient])['contact'];

/** @return array the message as Mailpit got it */
function sendEmail(array $contact, string $recipient, string $subject, string $html): array
{
    global $mautic, $mailpit;
    $email = request('POST', "$mautic/api/emails/new", [
        'name' => 'Vocative E2E',
        'subject' => $subject,
        'customHtml' => "<html><body><p>$html</p></body></html>",
        'emailType' => 'template',
        'isPublished' => true,
    ])['email'];
    $alreadyReceived = request('GET', "$mailpit/api/v1/messages", null, false)['total'];
    request('POST', "$mautic/api/emails/{$email['id']}/contact/{$contact['id']}/send");

    for ($attempt = 0; $attempt < 20; $attempt++) {
        $mailbox = request('GET', "$mailpit/api/v1/messages", null, false);
        if ($mailbox['total'] > $alreadyReceived) {
            return request('GET', "$mailpit/api/v1/message/{$mailbox['messages'][0]['ID']}", null, false);
        }
        sleep(1);
    }
    fwrite(STDERR, "FAIL no email for $recipient arrived in Mailpit\n");
    exit(1);
}

// Any vocalized name in the body would fix the same name in the subject too, so the subject is tried alone.
$message = sendEmail($contact, $recipient, 'Ahoj [{contactfield=firstname}|vocative]!', 'Beze jména.');
check('subject without any name in the body', $message['Subject'], 'Ahoj Karle!');

$message = sendEmail(
    $contact,
    $recipient,
    'Ahoj [{contactfield=firstname}|vocative]!',
    'Milý [{leadfield=firstname}|vocative],'
    . ' alias [{contactfield=firstname}|vocative(sirius,andromeda,Batman)],'
    . ' pevné [Cassandra|vocative].'
);
check('subject', $message['Subject'], 'Ahoj Karle!');
$html = html_entity_decode($message['HTML'], ENT_QUOTES, 'UTF-8');
check('body, contactfield token', $html, 'Milý Karle,');
check('body, male alias', $html, 'alias Sirie,');
check('body, fixed name', $html, 'pevné Cassandro.');
check('body has no unprocessed shortcode', strpos($html, '|vocative') === false ? 'clean' : $html, 'clean');

exit($failed ? 1 : 0);
