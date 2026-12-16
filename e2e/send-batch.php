<?php
// Sends one segment email to several contacts through the batch transport of BatchMailBundle and checks that each of
// them got their own name.

require __DIR__ . '/functions.php';

$expectedGreetings = ['Karel' => 'Karle', 'Jana' => 'Jano'];
$segment = request('POST', "$mautic/api/segments/new", ['name' => 'Vocative batch', 'isPublished' => true])['list'];
$recipients = [];
$contact = [];
foreach ($expectedGreetings as $name => $vocative) {
    $recipients[$name] = strtolower($name) . '.batch.' . time() . '@example.com';
    $contact = request('POST', "$mautic/api/contacts/new", ['firstname' => $name, 'email' => $recipients[$name]])['contact'];
    request('POST', "$mautic/api/segments/{$segment['id']}/contact/{$contact['id']}/add");
}
$shortcode = '[{leadfield=firstname}|vocative]';
$email = request('POST', "$mautic/api/emails/new", [
    'name' => 'Vocative batch',
    'subject' => "Ahoj $shortcode!",
    'customHtml' => "<html><body><p>Milý $shortcode, běžné {leadfield=firstname}, pevné [Cassandra|vocative].</p><p>Předmět: {subject}</p></body></html>",
    'plainText' => "Text pro $shortcode.",
    'emailType' => 'list',
    'lists' => [$segment['id']],
    'isPublished' => true,
])['email'];
$result = request('POST', "$mautic/api/emails/{$email['id']}/send");
check('segment email', 'sent to ' . ($result['sentCount'] ?? '?'), 'sent to 2');

foreach ($expectedGreetings as $name => $vocative) {
    $found = request('GET', "$mailpit/api/v1/search?query=" . urlencode("to:{$recipients[$name]}"), null, false)['messages'];
    if (count($found) !== 1) {
        $failed = true;
        fwrite(STDERR, "FAIL batch, $name got " . count($found) . " emails instead of 1\n");
        continue;
    }
    $message = request('GET', "$mailpit/api/v1/message/{$found[0]['ID']}", null, false);
    $headers = request('GET', "$mailpit/api/v1/message/{$found[0]['ID']}/headers", null, false);
    check("batch for $name, batch size", implode($headers['X-Batch-Size'] ?? ['not sent by the batch transport']), '2');
    check("batch for $name, subject", $message['Subject'], "Ahoj $vocative!");
    $html = html_entity_decode($message['HTML'], ENT_QUOTES, 'UTF-8');
    check("batch for $name, body", $html, "Milý $vocative, běžné $name, pevné Cassandro.");
    check("batch for $name, subject repeated in the body", $html, "Předmět: Ahoj $vocative!");
    check("batch for $name, plain text", $message['Text'], "Text pro $vocative.");
}

// Mautic 2.7 does not tell plugins which tokens were given by the sender.
require '/var/www/html/app/autoload.php';
if (!method_exists(\Mautic\EmailBundle\Helper\MailHelper::class, 'getGlobalTokens')) {
    echo "skip sender token\n";
    exit($failed ? 1 : 0);
}

// A token given by the sender: the contact's name is used only inside the token, not in the email itself.
$email = request('POST', "$mautic/api/emails/new", [
    'name' => 'Vocative sender token',
    'subject' => 'Token od odesílatele',
    'customHtml' => '<html><body><p>{pozdrav}</p></body></html>',
    'emailType' => 'template',
    'isPublished' => true,
])['email'];
request('POST', "$mautic/api/emails/{$email['id']}/contact/{$contact['id']}/send", [
    'tokens' => ['{pozdrav}' => 'Ahoj [{leadfield=firstname}|vocative], {leadfield=firstname}: {subject}'],
]);
$found = request('GET', "$mailpit/api/v1/search?query=" . urlencode("to:{$contact['fields']['all']['email']} subject:odesílatele"), null, false);
$html = count($found['messages']) === 1
    ? request('GET', "$mailpit/api/v1/message/{$found['messages'][0]['ID']}", null, false)['HTML']
    : 'the email did not arrive';
check('sender token', html_entity_decode($html, ENT_QUOTES, 'UTF-8'), 'Ahoj Jano, Jana: Token od odesílatele');

exit($failed ? 1 : 0);
