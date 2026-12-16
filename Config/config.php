<?php
return [
    'name' => 'Czech vocative',
    'description' => 'Modifier to convert a name or given gender-dependent alias to its vocative form, useful for email opening salutation.',
    'author' => 'Jaroslav Týc',
    'version' => '4.1.1',

    'services' => [
        'events' => [
            'plugin.vocative.emailNameToVocative.subscriber' => [
                'class' => \MauticPlugin\GranamCzechVocativeBundle\EventListener\EmailNameToVocativeSubscriber::class,
                'arguments' => ['plugin.vocative.name_converter']
            ],
            'plugin.vocative.dynamic.content.subscriber' => [
                'class' => \MauticPlugin\GranamCzechVocativeBundle\EventListener\DynamicContentSubscriber::class,
                'arguments' => ['plugin.vocative.name_converter']
            ],
        ],
        'other' => [
            'plugin.vocative.name_converter' => [
                'class' => \MauticPlugin\GranamCzechVocativeBundle\Service\NameToVocativeConverter::class,
                'arguments' => ['plugin.vocative.czech_name']
            ],
            'plugin.vocative.czech_name' => [
                'class' => \MauticPlugin\GranamCzechVocativeBundle\CzechVocative\CzechName::class,
                'factory' => [\MauticPlugin\GranamCzechVocativeBundle\Service\NameFactory::class, 'createCzechName']
            ]
        ]
    ],
];
