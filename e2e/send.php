<?php
// Sends a real email through the installed Mautic to a contact and checks in Mailpit that the plugin vocalized it.
// Runs inside the Mautic container: Mautic answers on localhost, Mailpit on its service name.

function request(string $method, string $url, array $data = null, bool $withAuth = true)
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    ]);
    if ($withAuth) {
        curl_setopt($curl, CURLOPT_USERPWD, 'admin:mautic');
    }
    if ($data !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
    }
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    if ($body === false || $status >= 400) {
        fwrite(STDERR, "FAIL $method $url: HTTP $status " . curl_error($curl) . ' ' . substr((string)$body, 0, 500) . "\n");
        exit(1);
    }

    return json_decode($body, true);
}

$failed = false;
function check(string $description, string $haystack, string $needle)
{
    global $failed;
    if (strpos($haystack, $needle) === false) {
        $failed = true;
        fwrite(STDERR, "FAIL $description: '$needle' not found in: " . substr($haystack, 0, 300) . "\n");

        return;
    }
    echo "ok   $description contains '$needle'\n";
}

$mautic = 'http://localhost';
$mailpit = 'http://mailpit:8025';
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
    'Milý [{contactfield=firstname}|vocative],'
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
