<?php
// Shared by the scripts sending emails. They run inside the Mautic container: Mautic answers on localhost,
// Mailpit on its service name.

function request(string $method, string $url, ?array $data = null, bool $withAuth = true)
{
    $curl = curl_init($url);
    curl_setopt_array($curl, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    ]);
    if ($withAuth) {
        curl_setopt($curl, CURLOPT_USERPWD, 'admin:Maut1cR0cks!');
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
