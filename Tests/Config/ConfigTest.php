<?php
namespace MauticPlugin\GranamCzechVocativeBundle\Tests\Config;

use PHPUnit\Framework\TestCase;

class ConfigTest extends TestCase
{
    /**
     * @test
     */
    public function Classes_listed_in_config_exists()
    {
        self::assertFileExists($file = __DIR__ . '/../../Config/config.php');
        $config = include __DIR__ . '/../../Config/config.php';
        self::assertTrue(\is_array($config));
        $this->checkClassesExistence($config);
    }

    /**
     * @test
     */
    public function Every_service_gets_as_many_arguments_as_its_constructor_or_factory_takes()
    {
        $config = include __DIR__ . '/../../Config/config.php';
        foreach ($config['services'] as $services) {
            foreach ($services as $serviceId => $service) {
                $creator = isset($service['factory'])
                    ? new \ReflectionMethod($service['factory'][0], $service['factory'][1])
                    : (new \ReflectionClass($service['class']))->getConstructor();
                $argumentCount = \count($service['arguments'] ?? []);
                self::assertGreaterThanOrEqual(
                    $creator === null ? 0 : $creator->getNumberOfRequiredParameters(),
                    $argumentCount,
                    "Service {$serviceId} misses required arguments"
                );
                self::assertLessThanOrEqual(
                    $creator === null ? 0 : $creator->getNumberOfParameters(),
                    $argumentCount,
                    "Service {$serviceId} has more arguments than it takes"
                );
            }
        }
    }

    private function checkClassesExistence(array $config)
    {
        foreach ($config as $key => $value) {
            if ($key === 'class') {
                self::assertTrue(\class_exists($value), "Can not find class {$value}");
            } else if ($key === 'factory') {
                self::assertTrue(\class_exists($value[0]), "Can not find class {$value[0]}");
                self::assertTrue(\is_callable($value[0] . '::' . $value[1]), "Can not call {$value[0]} . '::' . {$value[1]}");
            } else if (\is_array($value)) {
                $this->checkClassesExistence($value);
            }
        }
    }
}
