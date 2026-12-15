<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Tests;

use MauticPlugin\GranamCzechVocativeBundle\CzechVocative\CzechName;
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
     */
    public function Bundled_library_cannot_clash_with_another_copy_of_it()
    {
        $source = \file_get_contents(__DIR__ . '/../CzechVocative/CzechName.php');
        self::assertStringContainsString('namespace MauticPlugin\GranamCzechVocativeBundle\CzechVocative;', $source);
        self::assertStringNotContainsString('Granam\CzechVocative', $source);
    }
}
