<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Tests;

use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;

class GranamTestWithMockery extends TestCase
{
    protected function tearDown(): void
    {
        \Mockery::close();
    }

    /**
     * @template MockedClass of object
     * @param class-string<MockedClass> $className
     * @return MockedClass&MockInterface
     */
    protected function mockery(string $className)
    {
        return \Mockery::mock($className);
    }
}
