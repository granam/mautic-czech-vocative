<?php
// Boots the real Mautic kernel, builds every plugin service and fires the dynamic content event through the real
// dispatcher: unit tests with mocks see neither the wiring nor Mautic's own event classes.
require '/var/www/html/docroot/autoload.php';

use Mautic\CoreBundle\Event\TokenReplacementEvent;
use Mautic\DynamicContentBundle\DynamicContentEvents;
use Mautic\LeadBundle\Entity\Lead;

$_SERVER['MAUTIC_TABLE_PREFIX'] = ''; // the web entry point of Mautic fills it, the kernel reads it
$kernel = new AppKernel('prod', false);
$kernel->boot();
$container = $kernel->getContainer();
$failed = false;
echo 'Mautic ' . $kernel->getVersion() . ' on PHP ' . PHP_VERSION . "\n";

$pluginBundle = getenv('PLUGIN_DIR');
if (!array_key_exists($pluginBundle, $kernel->getBundles())) {
    fwrite(STDERR, "FAIL bundle $pluginBundle is not registered by Mautic\n");
    exit(1);
}
echo "ok   bundle $pluginBundle registered\n";

$serviceIds = array_filter(
    $container->getServiceIds(),
    function (string $serviceId): bool {
        return strpos($serviceId, 'plugin.vocative.') === 0;
    }
);
if (count($serviceIds) === 0) {
    fwrite(STDERR, "FAIL no plugin.vocative.* service registered\n");
    exit(1);
}
foreach ($serviceIds as $serviceId) {
    try {
        $serviceClass = get_class($container->get($serviceId));
        echo "ok   service $serviceId => $serviceClass\n";
    } catch (\Throwable $throwable) {
        $failed = true;
        fwrite(STDERR, "FAIL service $serviceId: " . get_class($throwable) . ': ' . $throwable->getMessage() . "\n");
    }
}

try {
    $event = new TokenReplacementEvent('Ahoj [Karel|vocative]!', new Lead(), ['dynamic_content_id' => 0]);
    $container->get('event_dispatcher')->dispatch($event, DynamicContentEvents::TOKEN_REPLACEMENT);
    if ($event->getContent() === 'Ahoj Karle!') {
        echo "ok   dynamic content event vocalized 'Ahoj [Karel|vocative]!' to 'Ahoj Karle!'\n";
    } else {
        $failed = true;
        fwrite(STDERR, "FAIL dynamic content event gave '{$event->getContent()}', expected 'Ahoj Karle!'\n");
    }
} catch (\Throwable $throwable) {
    $failed = true;
    fwrite(STDERR, 'FAIL dynamic content event: ' . get_class($throwable) . ': ' . $throwable->getMessage() . "\n");
}

try {
    $event = new TokenReplacementEvent(null, new Lead(), ['dynamic_content_id' => 0]);
    $container->get('event_dispatcher')->dispatch($event, DynamicContentEvents::TOKEN_REPLACEMENT);
    echo "ok   empty dynamic content passed through\n";
} catch (\Throwable $throwable) {
    $failed = true;
    fwrite(STDERR, 'FAIL empty dynamic content: ' . get_class($throwable) . ': ' . $throwable->getMessage() . "\n");
}

exit($failed ? 1 : 0);
