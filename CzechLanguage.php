<?php
namespace MauticPlugin\GranamCzechVocativeBundle;

use MauticPlugin\GranamCzechVocativeBundle\Core\Language\Gender;
use MauticPlugin\GranamCzechVocativeBundle\Core\Language\Language;
use MauticPlugin\GranamCzechVocativeBundle\Library\CzechName;

class CzechLanguage implements Language
{
    private const NON_LATIN_LETTER = '~[^\P{L}\p{Latin}\x{02B0}-\x{02FF}]~u';

    private readonly CzechName $czechName;

    public function __construct()
    {
        $this->czechName = new CzechName();
    }

    public function toVocative(string $name): string
    {
        return $this->czechName->vocative($name);
    }

    /** The library takes every name in another script for male, so a woman would get the alias for men */
    public function getGender(string $name): ?Gender
    {
        if (\preg_match(self::NON_LATIN_LETTER, $name) === 1) {
            return null;
        }
        return $this->czechName->isMale($name) ? Gender::Male : Gender::Female;
    }
}
