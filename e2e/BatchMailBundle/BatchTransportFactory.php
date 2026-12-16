<?php
namespace MauticPlugin\BatchMailBundle;

use Symfony\Component\Mailer\Transport\AbstractTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportInterface;

class BatchTransportFactory extends AbstractTransportFactory
{
    public function create(Dsn $dsn): TransportInterface
    {
        return new BatchTransport(new EsmtpTransport($dsn->getHost(), $dsn->getPort()));
    }

    protected function getSupportedSchemes(): array
    {
        return ['batch'];
    }
}
