<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Tests;

use MauticPlugin\GranamCzechVocativeBundle\CzechVocative\CzechName;
use MauticPlugin\GranamCzechVocativeBundle\Service\NameFactory;
use MauticPlugin\GranamCzechVocativeBundle\Service\NameToVocativeConverter;
use PHPUnit\Framework\TestCase;

class GranamCzechVocativeBundleTest extends TestCase
{
    /**
     * @test
     */
    public function Bundled_library_is_autoloaded_from_the_plugin_namespace_and_reads_its_data()
    {
        $czechName = new CzechName();
        self::assertSame('Karle', $czechName->vocative('Karel'));
        self::assertSame('Jano', $czechName->vocative('Jana'));
        self::assertTrue($czechName->isMale('Karel'));
        self::assertFalse($czechName->isMale('Jana'));
    }

    /**
     * @test
     * @testWith ["[Ljubov|vocative]", "Ljubov"]
     *           ["[Světlana|vocative]", "Světlano"]
     *           ["[Оксана|vocative]", "Оксана"]
     *           ["[Zelenskyj|vocative]", "Zelenskyj"]
     *           ["[Ljubov|vocative(pane,paní)]", "Paní"]
     */
    public function Ukrainian_names_are_converted(string $shortcode, string $expected)
    {
        $converter = new NameToVocativeConverter(NameFactory::createCzechName());
        self::assertSame([$shortcode => $expected], $converter->findAndReplace($shortcode));
    }

    /**
     * @test
     */
    public function Bundled_library_cannot_clash_with_another_copy_of_it()
    {
        $source = \file_get_contents(__DIR__ . '/../CzechVocative/CzechName.php');
        self::assertStringContainsString('namespace MauticPlugin\GranamCzechVocativeBundle\CzechVocative;', $source);
        self::assertStringNotContainsString('Granam\CzechVocative', $source);
    }
}
