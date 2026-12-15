<?php
// Sends real emails through the installed Mautic to a contact and checks in Mailpit that the plugin vocalized them,
// then reads a dynamic web content the way a visited page does.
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

/** @return array the slot as the tracking script of a visited page gets it */
function visitPageWithSlot(string $slotName): array
{
    global $mautic;
    $curl = curl_init();
    $cookies = [];
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        // Mautic 4.4 sends only Secure cookies and curl itself would not return them over plain HTTP
        CURLOPT_HEADERFUNCTION => function ($curl, string $header) use (&$cookies): int {
            if (preg_match('~^Set-Cookie:\s*([^;]+)~i', $header, $matches)) {
                $cookies[] = $matches[1];
            }

            return strlen($header);
        },
        // Mautic does not track visitors from local and private addresses
        CURLOPT_HTTPHEADER => ['X-Forwarded-For: 203.0.113.7'],
    ]);
    // Only the page hit creates the visitor's contact, a slot alone is given to nobody.
    foreach (["$mautic/mtc/event?page_url=http%3A%2F%2Fexample.com%2F", "$mautic/dwc/$slotName"] as $url) {
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_COOKIE, implode('; ', $cookies));
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        if ($body === false || $status >= 400) {
            fwrite(STDERR, "FAIL GET $url: HTTP $status " . curl_error($curl) . ' ' . substr((string)$body, 0, 500) . "\n");
            exit(1);
        }
    }

    return json_decode($body, true) ?: ['content' => "(nothing, HTTP $status)"];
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

// An anonymous visitor has no first name, so the third alias is used.
request('POST', "$mautic/api/dynamiccontents/new", [
    'name' => 'Vocative E2E',
    'slotName' => 'vocative-e2e',
    'content' => 'Ahoj [{contactfield=firstname}|vocative(sirius,andromeda,Batman)] a [Cassandra|vocative]!',
    'isCampaignBased' => false,
    'isPublished' => true,
    'filters' => [[
        'glue' => 'and',
        'field' => 'firstname',
        'object' => 'lead',
        'type' => 'text',
        'operator' => 'empty',
        'filter' => null,
        'display' => null,
    ]],
]);
$dynamicContent = visitPageWithSlot('vocative-e2e');
check('dynamic web content for a visitor', $dynamicContent['content'], 'Ahoj Batmane a Cassandro!');

exit($failed ? 1 : 0);
