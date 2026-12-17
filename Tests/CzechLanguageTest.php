<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Tests;

use MauticPlugin\GranamCzechVocativeBundle\Core\Language\Gender;
use MauticPlugin\GranamCzechVocativeBundle\CzechLanguage;
use PHPUnit\Framework\TestCase;

class CzechLanguageTest extends TestCase
{
    /**
     * @test
     * @dataProvider provideName
     */
    public function Name_is_converted(string $name, string $vocative, ?Gender $gender): void
    {
        $language = new CzechLanguage();
        self::assertSame($vocative, $language->toVocative($name));
        self::assertSame($gender, $language->getGender($name));
    }

    /** @return array<array{string, string, Gender|null}> */
    public static function provideName(): array
    {
        return [
            ['Karel', 'Karle', Gender::Male],
            ['Jana', 'Jano', Gender::Female],
            ['Cassandra', 'Cassandro', Gender::Female],
            ['Nováková ', 'Nováková', Gender::Female],
            ['Ljubov', 'Ljubov', Gender::Female],
            ['Světlana', 'Světlano', Gender::Female],
            ['Zelenskyj', 'Zelenskyj', Gender::Male],
            ['Оксана', 'Оксана', null],
            ['Сергей', 'Сергей', null],
            ['Karel Сергей', 'Karel Сергей', null],
            ['Haʻaheo', 'Haʻaheo', Gender::Male],
            ['𝐀𝐧𝐧𝐚', '𝐀𝐧𝐧𝐚', null],
        ];
    }
}
