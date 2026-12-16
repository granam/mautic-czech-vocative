<?php
return [
    'name' => 'Batch mail',
    'description' => 'Stand-in for a batch mail service, only for the end-to-end test of Czech vocative.',
    'author' => 'Jaroslav Týc',
    'version' => '1.0.0',
    'services' => [
        'other' => [
            'mautic.transport.batch' => [
                'class' => \MauticPlugin\BatchMailBundle\BatchTransport::class,
                'serviceAlias' => 'swiftmailer.mailer.transport.%s',
            ],
        ],
    ],
];
