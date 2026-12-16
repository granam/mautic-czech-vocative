<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Core\Shortcode;

class Shortcode
{
    public function __construct(
        public readonly string $text,
        public readonly string $name,
        public readonly string $language,
        public readonly ?string $maleAlias,
        public readonly ?string $femaleAlias,
        public readonly ?string $emptyNameAlias,
    ) {
    }
}
