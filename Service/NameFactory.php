<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Service;

use MauticPlugin\GranamCzechVocativeBundle\CzechVocative\CzechName;

class NameFactory
{
    /**
     * @return CzechName
     */
    public static function createCzechName()
    {
        return new CzechName();
    }
}
