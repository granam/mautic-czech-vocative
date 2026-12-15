<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Tests;

use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;

class GranamTestWithMockery extends TestCase
{
    protected function tearDown()
    {
        \Mockery::close();
    }

    protected function mockery($className): MockInterface
    {
        return \Mockery::mock($className);
    }
}