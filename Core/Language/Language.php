<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Core\Language;

interface Language
{
    /** @return string empty if the text has no name in it */
    public function toVocative(string $name): string;

    /** @return Gender|null null if people of both genders have that name */
    public function getGender(string $name): ?Gender;
}
