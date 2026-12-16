<?php
namespace MauticPlugin\GranamCzechVocativeBundle;

use MauticPlugin\GranamCzechVocativeBundle\Core\Language\Gender;
use MauticPlugin\GranamCzechVocativeBundle\Core\Language\Language;
use MauticPlugin\GranamCzechVocativeBundle\Library\CzechName;

class CzechLanguage implements Language
{
    private readonly CzechName $czechName;

    public function __construct()
    {
        $this->czechName = new CzechName();
    }

    public function toVocative(string $name): string
    {
        return $this->czechName->vocative($name);
    }

    public function getGender(string $name): Gender
    {
        return $this->czechName->isMale($name) ? Gender::Male : Gender::Female;
    }
}
