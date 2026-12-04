<?php

declare(strict_types=1);

namespace Tests\Unit\Integration;

use PHPUnit\Framework\TestCase;
use App\Domain\Integration\ValueObjects\PayloadHash;
use PHPUnit\Framework\Attributes\DataProvider;

class PayloadHashTest extends TestCase
{
    #[DataProvider('payloadProvider')]
    public function test_it_generates_deterministic_hashes(
        array $first,
        array $second,
        bool $expected
    ): void {
        $this->assertSame(
            $expected,
            PayloadHash::generate($first)
                === PayloadHash::generate($second)
        );
    }

    public static function payloadProvider(): array
    {
        return [
            'same payload' => [
                ['name' => 'John'],
                ['name' => 'John'],
                true,
            ],

            'different key order' => [
                ['name' => 'John', 'amount' => 1000],
                ['amount' => 1000, 'name' => 'John'],
                true,
            ],

            'different amount' => [
                ['amount' => 1000],
                ['amount' => 2000],
                false,
            ],

            'different nested key order' => [
                ['customer' => ['name' => 'John', 'id' => 1]],
                ['customer' => ['id' => 1, 'name' => 'John']],
                true,
            ],

            'different list order' => [
                ['items' => [1, 2, 3]],
                ['items' => [3, 2, 1]],
                false,
            ],

            'different value types' => [
                ['amount' => 1000],
                ['amount' => '1000'],
                false,
            ],
        ];
    }
}
