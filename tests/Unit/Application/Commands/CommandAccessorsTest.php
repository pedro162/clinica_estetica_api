<?php

namespace Tests\Unit\Application\Commands;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;

/**
 * Todo setter fluente de um Command (ex.: name(string): self) deve guardar o valor
 * devolvido pelo getter correspondente (getName()), sem conversões inesperadas.
 */
class CommandAccessorsTest extends TestCase
{
    public static function commands(): array
    {
        $base = dirname(__DIR__, 4) . '/app/Application/Commands';
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base));
        $commands = [];

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $class = 'App\\Application\\Commands\\' . str_replace(['/', '.php'], ['\\', ''], substr($file->getPathname(), strlen($base) + 1));
            if (!class_exists($class) || (new ReflectionClass($class))->isAbstract() || self::accessorPairs($class) === []) {
                continue;
            }

            $commands[substr($class, strlen('App\\Application\\Commands\\'))] = [$class];
        }

        ksort($commands);

        return $commands;
    }

    #[DataProvider('commands')]
    public function testSettersAreFluentAndGettersReturnTheValue(string $class): void
    {
        $command = new $class();

        foreach (self::accessorPairs($class) as [$setter, $getter, $type]) {
            $value = self::sample($type, $setter->getName());

            $result = $setter->invoke($command, $value);
            if ($result !== null) {
                $this->assertSame($command, $result, "{$class}::{$setter->getName()} deve retornar a própria instância");
            }

            $this->assertSame($value, $getter->invoke($command), "{$class}::{$getter->getName()}");
        }
    }

    /** @return array<int, array{ReflectionMethod, ReflectionMethod, string}> */
    private static function accessorPairs(string $class): array
    {
        $reflection = new ReflectionClass($class);
        $pairs = [];

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->isStatic() || $method->getNumberOfParameters() !== 1 || str_starts_with($method->getName(), 'get') || str_starts_with($method->getName(), 'set')) {
                continue;
            }

            $type = $method->getParameters()[0]->getType();
            if (!$type instanceof ReflectionNamedType || !in_array($type->getName(), ['string', 'int', 'float', 'bool', 'array'], true)) {
                continue;
            }

            $getterName = 'get' . ucfirst($method->getName());
            if (!$reflection->hasMethod($getterName) || $reflection->getMethod($getterName)->getNumberOfRequiredParameters() > 0) {
                continue;
            }

            $pairs[] = [$method, $reflection->getMethod($getterName), $type->getName()];
        }

        return $pairs;
    }

    private static function sample(string $type, string $name): mixed
    {
        return match ($type) {
            'int' => 42,
            'float' => 12.5,
            'bool' => true,
            'array' => ['chave' => 'valor'],
            default => 'valor-' . $name,
        };
    }
}
